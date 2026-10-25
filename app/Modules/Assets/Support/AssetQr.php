<?php

namespace App\Modules\Assets\Support;

use App\Models\Asset;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Erzeugt den QR-Code eines Geräts als Inline-SVG.
 *
 * SVG benötigt KEINE PHP-Extension (gd/imagick) – ideal für schlanken
 * Bare-Metal-Betrieb. Der Code verweist auf die öffentliche Scan-URL.
 *
 * Angesprochen wird bewusst bacon/bacon-qr-code direkt statt über einen
 * Laravel-Wrapper: Die Bibliothek hat keinerlei Framework-Abhängigkeit und
 * kann deshalb bei einem künftigen Laravel-Upgrade nicht zum Hindernis
 * werden. Genau daran ist der zuvor genutzte Wrapper gescheitert.
 */
class AssetQr
{
    /** Absolute Ziel-URL, die im QR-Code steckt. */
    public static function url(Asset $asset): string
    {
        return route('assets.scan', $asset->public_id);
    }

    /** QR-Code als SVG-Markup (direkt in Blade einbettbar). */
    public static function svg(Asset $asset, int $size = 160): string
    {
        $renderer = new ImageRenderer(
            // Zweiter Wert ist der Rand in Modulen; das Etikettenlayout
            // bringt seinen eigenen Abstand mit.
            new RendererStyle($size, 0),
            new SvgImageBackEnd()
        );

        $svg = (new Writer($renderer))->writeString(
            self::url($asset),
            Encoder::DEFAULT_BYTE_MODE_ENCODING,
            // Stufe M verträgt rund 15 % Beschädigung – Etiketten kleben an
            // Geräten und bekommen Kratzer ab.
            ErrorCorrectionLevel::M()
        );

        /*
         * Die Bibliothek liefert ein eigenständiges SVG-Dokument samt
         * XML-Prolog. Inline in einer HTML-Seite hat der Prolog nichts zu
         * suchen – er wird deshalb entfernt.
         */
        return preg_replace('/^\s*<\?xml.*?\?>\s*/s', '', $svg) ?? $svg;
    }
}
