<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Baut ein hochgeladenes Bild vollständig neu auf.
 *
 * Die Validierungsregeln 'image' und 'mimes' prüfen im Kern nur den
 * Dateikopf und die Endung. Eine Datei, die mit einem gültigen PNG-Header
 * beginnt und dahinter beliebige Daten trägt (ein „Polyglot"), besteht
 * beide Prüfungen und landet anschließend unter dem Document-Root.
 *
 * Deshalb wird hier nicht geprüft, sondern neu erzeugt: Das Bild wird
 * dekodiert, auf eine leere Leinwand kopiert und als PNG neu geschrieben.
 * Was übrig bleibt, sind ausschließlich Pixel – kein angehängter Code,
 * keine EXIF-Daten, keine Farbprofile.
 */
class ImageReencoder
{
    /** Längste Kante des gespeicherten Logos in Pixeln. */
    public const MAX_EDGE = 800;

    /**
     * Obergrenze für die Pixelzahl der Quelldatei.
     *
     * Schützt vor „Dekompressionsbomben": eine wenige Kilobyte große PNG-Datei
     * kann mehrere Gigabyte Bildspeicher anfordern. Die Prüfung greift, bevor
     * Speicher belegt wird.
     */
    protected const MAX_SOURCE_PIXELS = 40_000_000;

    /**
     * Liefert das neu erzeugte Bild als PNG-Binärdaten.
     *
     * @throws RuntimeException wenn die Datei kein verarbeitbares Bild ist
     */
    public static function toPng(UploadedFile $file, int $maxEdge = self::MAX_EDGE): string
    {
        $path = $file->getRealPath();

        if ($path === false || ! is_readable($path)) {
            throw new RuntimeException('Die hochgeladene Datei ist nicht lesbar.');
        }

        // Maße vorab aus dem Header lesen, ohne das Bild zu dekodieren.
        $info = @getimagesize($path);

        if ($info === false) {
            throw new RuntimeException('Die Datei ist kein lesbares Bild.');
        }

        [$srcW, $srcH] = $info;

        if ($srcW < 1 || $srcH < 1 || $srcW * $srcH > self::MAX_SOURCE_PIXELS) {
            throw new RuntimeException('Die Bildabmessungen liegen außerhalb des zulässigen Bereichs.');
        }

        $source = @imagecreatefromstring((string) file_get_contents($path));

        if (! $source instanceof GdImage) {
            throw new RuntimeException('Das Bildformat wird nicht unterstützt.');
        }

        try {
            return self::render($source, $srcW, $srcH, $maxEdge);
        } finally {
            imagedestroy($source);
        }
    }

    /** Zeichnet die Quelle auf eine frische, transparente Leinwand. */
    protected static function render(GdImage $source, int $srcW, int $srcH, int $maxEdge): string
    {
        // Nur verkleinern, nie hochrechnen.
        $scale = min(1.0, $maxEdge / max($srcW, $srcH));
        $dstW = max(1, (int) round($srcW * $scale));
        $dstH = max(1, (int) round($srcH * $scale));

        $canvas = imagecreatetruecolor($dstW, $dstH);

        if (! $canvas instanceof GdImage) {
            throw new RuntimeException('Das Bild konnte nicht neu erzeugt werden.');
        }

        try {
            // Transparenz erhalten (Logos liegen meist als PNG mit Alpha vor).
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagefilledrectangle($canvas, 0, 0, $dstW, $dstH, imagecolorallocatealpha($canvas, 0, 0, 0, 127));

            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);

            ob_start();
            $ok = imagepng($canvas, null, 6);
            $png = (string) ob_get_clean();

            if (! $ok || $png === '') {
                throw new RuntimeException('Das Bild konnte nicht geschrieben werden.');
            }

            return $png;
        } finally {
            imagedestroy($canvas);
        }
    }
}
