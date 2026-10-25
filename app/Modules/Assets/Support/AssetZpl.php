<?php

namespace App\Modules\Assets\Support;

use App\Models\Asset;
use Illuminate\Support\Collection;

/**
 * Erzeugt ZPL (Zebra Programming Language) für Inventaretiketten.
 *
 * Gegenüber dem Browser-Druck rastert hier der Etikettendrucker das Layout
 * selbst: keine Treiber-Skalierung, keine Seitenränder, punktgenaue Maße.
 * Der QR-Code wird nativ vom Drucker erzeugt (^BQ), es wird also keine
 * Grafik übertragen.
 *
 * Alle Positionen werden aus den mm-Maßen des Etikettenformats berechnet,
 * damit auch andere Formate als das Standardformat sauber herauskommen.
 */
class AssetZpl
{
    /** mm → Druckerpunkte (dots) bei gegebener Auflösung. */
    protected static function dots(float $mm, int $dpi): int
    {
        return (int) round($mm / 25.4 * $dpi);
    }

    /**
     * Zeilenhöhe einer ZPL-Schrift.
     * ^A0 rendert mit rund 20 % Zeilenabstand über der Zeichenhöhe.
     */
    protected static function lineHeight(int $fontHeight): int
    {
        return (int) round($fontHeight * 1.2);
    }

    /**
     * Geschätzte Zeilenzahl eines ^FB-Blocks (max. 2 – mehr lässt das Layout
     * nicht zu). ^A0 ist proportional; ~0,55 × Zeichenhöhe ist die mittlere
     * Zeichenbreite und für die Höhenberechnung genau genug.
     */
    protected static function lineCount(string $text, int $fontHeight, int $blockWidth): int
    {
        if ($blockWidth <= 0) {
            return 1;
        }

        return mb_strlen($text) * $fontHeight * 0.55 > $blockWidth ? 2 : 1;
    }

    /**
     * ZPL-Steuerzeichen aus Freitext entfernen.
     * ^ ~ und \ steuern den ZPL-Parser und würden das Etikett zerschießen.
     */
    protected static function clean(?string $text): string
    {
        $text = str_replace(['^', '~', '\\'], ' ', (string) $text);

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    /**
     * ZPL für mehrere Geräte (ein ^XA…^XZ-Block je Etikett).
     *
     * @param  Collection<int,Asset>  $assets
     * @param  array{w:float,h:float,qr:int}  $format
     */
    public static function sheet(Collection $assets, array $format, ?int $dpi = null): string
    {
        return $assets
            ->map(fn (Asset $asset) => self::label($asset, $format, $dpi))
            ->implode("\n");
    }

    /**
     * ZPL für ein einzelnes Etikett.
     *
     * @param  array{w:float,h:float,qr:int}  $format
     */
    public static function label(Asset $asset, array $format, ?int $dpi = null): string
    {
        // Auflösung: Vorgabe des Aufrufers → persönliche Einstellung → Config
        $dpi ??= auth()->user()?->labelDpi()
            ?? (int) config('assetmanagement.label_dpi', 203);

        $w = self::dots((float) $format['w'], $dpi);   // Etikettenbreite in dots
        $h = self::dots((float) $format['h'], $dpi);   // Etikettenhöhe in dots
        $line = max(2, (int) round($dpi / 68));        // Linienstärke (203dpi → 3)

        /*
         * Geometrie spiegelt 1:1 die Weboberfläche (public/css/app.css,
         * Abschnitt „Etiketten / Sticker"): identische Schriftgrößen und
         * Abstände in mm. Dadurch sieht der ZPL-Druck aus wie die Vorschau.
         */
        $padX = self::dots(1.8, $dpi);     // .owner / .ident: padding links/rechts
        $padY = self::dots(1.3, $dpi);     // .owner: padding oben/unten

        $fPre = self::dots(2.0, $dpi);     // .owner-pre
        $fName = self::dots(2.9, $dpi);    // .owner-name
        $fIdent = self::dots(2.4, $dpi);   // .ident-label
        $fTag = self::dots(5.13, $dpi);    // .ident .tag (5% kleiner, siehe CSS)
        $fAsset = self::dots(2.0, $dpi);   // .ident .asset-name

        $tenant = $asset->tenant;
        $ownerPre = self::clean($tenant?->ownershipPrefix() ?? 'Eigentum der');
        $ownerName = self::clean($tenant?->name ?: config('assetmanagement.company_name'));
        $tag = self::clean($asset->asset_tag);
        $assetName = self::clean($asset->name);
        $url = self::clean(AssetQr::url($asset));

        /*
         * QR-Code rechts.
         *
         * Die Trennlinie läuft 4 mm vor der Etikettenkante aus ($hInset).
         * Der QR-Code schließt rechts bündig mit ihr ab – dieselbe Kante wie
         * in der Weboberfläche (public/css/app.css, .sticker .qr mit
         * padding-right: 4mm).
         */
        $hInset = self::dots(4.0, $dpi);
        $qrDots = self::dots((float) $format['qr'], $dpi);

        /*
         * QR-Vergrößerung wählen. ~36 Module sind für eine Scan-URL mit UUID
         * ein realistischer Wert.
         *
         * Der Drucker kann den Code nur in ganzen Modulbreiten rastern, die
         * Größe ist also gestuft (bei 203 dpi: 13,5 / 18,0 / 22,5 mm …).
         * Gerundet statt abgeschnitten, damit die nächstgelegene Stufe
         * gewählt wird – sonst führt schon eine geringfügige Änderung der
         * Sollgröße zu einem Sprung um eine ganze Stufe nach unten.
         */
        $mag = max(2, min(10, (int) round($qrDots / 36)));
        $qrRendered = $mag * 36;

        $qrX = max(0, $w - $hInset - $qrRendered);

        // Linke Kante der QR-Zelle (inkl. 1 mm Innenabstand wie im CSS).
        $qrCellX = $qrX - self::dots(1.0, $dpi);

        // Textbreiten für ^FB (Umbruch bzw. Abschneiden wie im Browser)
        $topW = $w - 2 * $padX;
        $leftW = max(0, $qrCellX - 2 * $padX);

        /*
         * Oberer Block ist – wie im Browser (grid-template-rows: auto 1fr) –
         * inhaltsabhängig hoch: Die Trennlinie wandert, je nachdem ob der
         * Firmenname ein- oder zweizeilig umbricht.
         */
        $nameLines = self::lineCount($ownerName, $fName, $topW);

        $yPre = $padY;
        $yName = $yPre + self::lineHeight($fPre) + self::dots(0.3, $dpi);

        $divY = $yName + $nameLines * self::lineHeight($fName) + $padY;

        /*
         * Unterer Block: Inhalt vertikal zentriert (.ident hat
         * justify-content: center), genau wie in der Vorschau.
         */
        $identH = self::lineHeight($fIdent);
        $tagH = self::dots(0.6, $dpi) + self::lineHeight($fTag);
        $assetH = $assetName !== '' ? self::dots(0.7, $dpi) + self::lineHeight($fAsset) : 0;
        $bottomH = $identH + $tagH + $assetH;

        $yIdent = $divY + max(0, intdiv(($h - $divY) - $bottomH, 2));
        $yTag = $yIdent + $identH + self::dots(0.6, $dpi);
        $yAsset = $yTag + self::lineHeight($fTag) + self::dots(0.7, $dpi);

        /*
         * Senkrecht mittig im unteren Block, abzüglich eines halben
         * Millimeters – das setzt den Code einen Hauch höher, genau wie das
         * asymmetrische padding der Weboberfläche. Nie über die Trennlinie
         * hinaus.
         */
        $qrY = max(
            $divY,
            $divY + max(0, intdiv(($h - $divY) - $qrRendered, 2)) - self::dots(0.5, $dpi)
        );

        $z = [];
        $z[] = '^XA';
        $z[] = '^CI28';                    // UTF-8 (Umlaute: Müller, Straße …)
        $z[] = '^PW'.$w;                   // Druckbreite
        $z[] = '^LL'.$h;                   // Etikettenlänge
        $z[] = '^LH0,0';
        $z[] = '^LS0';

        /*
         * Bewusst KEIN Außenrahmen, und die Trennlinien laufen nicht bis an
         * die Kanten: Etikettendrucker sitzen selten exakt auf der Kante,
         * durchgezogene Striche wirken dann wie ein angeschnittener Rahmen.
         * Die Einrückungen entsprechen den ::after-Regeln im CSS.
         */
        $z[] = '^FO'.$hInset.','.$divY.'^GB'.($w - 2 * $hInset).','.$line.','.$line.'^FS';

        // Eigentümer-Block
        $z[] = '^FO'.$padX.','.$yPre.'^A0N,'.$fPre.','.$fPre.'^FB'.$topW.',1,0,L,0^FD'.$ownerPre.'^FS';
        $z[] = '^FO'.$padX.','.$yName.'^A0N,'.$fName.','.$fName.'^FB'.$topW.',2,0,L,0^FD'.$ownerName.'^FS';

        // Inventar-Block
        $z[] = '^FO'.$padX.','.$yIdent.'^A0N,'.$fIdent.','.$fIdent.'^FB'.$leftW.',1,0,L,0^FDINVENTAR-NR.:^FS';
        $z[] = '^FO'.$padX.','.$yTag.'^A0N,'.$fTag.','.$fTag.'^FB'.$leftW.',1,0,L,0^FD'.$tag.'^FS';

        if ($assetName !== '') {
            $z[] = '^FO'.$padX.','.$yAsset.'^A0N,'.$fAsset.','.$fAsset.'^FB'.$leftW.',1,0,L,0^FD'.$assetName.'^FS';
        }

        // QR-Code (Fehlerkorrektur M, automatische Eingabe) mit Link zur Weboberfläche
        $z[] = '^FO'.$qrX.','.$qrY.'^BQN,2,'.$mag.'^FDMA,'.$url.'^FS';

        $z[] = '^PQ1';
        $z[] = '^XZ';

        return implode("\n", $z);
    }
}
