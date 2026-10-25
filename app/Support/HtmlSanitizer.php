<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/**
 * Reduziert vom Administrator eingegebenes HTML auf reine Textauszeichnung.
 *
 * Rechtstexte werden ungefiltert (per {!! !!}) ausgegeben. Ohne diesen Filter
 * wäre das gespeichertes XSS: ein eingebettetes <script> liefe im Browser
 * jedes Besuchers. Erlaubt sind daher ausschließlich Struktur- und
 * Textelemente – kein CSS, keine Skripte, keine PHP-Blöcke, keine
 * Ereignis-Attribute.
 *
 * Weißliste statt Schwarzliste: Unbekannte Elemente werden aufgelöst
 * (Inhalt bleibt), gefährliche Container komplett verworfen.
 */
class HtmlSanitizer
{
    /** Erlaubte Elemente. */
    protected const ALLOWED_TAGS = [
        'p', 'br', 'hr', 'div', 'span', 'address',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'ul', 'ol', 'li', 'dl', 'dt', 'dd',
        'strong', 'b', 'em', 'i', 'u', 'small', 'sup', 'sub',
        'a', 'blockquote', 'pre', 'code',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption',
    ];

    /** Elemente, die samt Inhalt entfernt werden. */
    protected const DROP_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'applet',
        'form', 'input', 'button', 'select', 'textarea', 'option',
        'link', 'meta', 'base', 'svg', 'math', 'template', 'noscript',
    ];

    /** Erlaubte Attribute je Element. Alles andere fliegt raus. */
    protected const ALLOWED_ATTRIBUTES = [
        'a' => ['href', 'title'],
        'th' => ['colspan', 'rowspan'],
        'td' => ['colspan', 'rowspan'],
    ];

    /** Zulässige Protokolle in Verweisen. */
    protected const ALLOWED_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        // PHP-Blöcke vor dem Parsen entfernen – sie würden sonst als
        // Processing Instruction erhalten bleiben.
        $html = preg_replace('/<\?(?:php|=)?.*?(?:\?>|$)/is', '', $html) ?? '';

        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        $doc->loadHTML(
            '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">'
            .'<div id="sanitizer-root">'.$html.'</div>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($doc);
        $root = $xpath->query('//div[@id="sanitizer-root"]')->item(0);

        if (! $root instanceof DOMElement) {
            return '';
        }

        self::cleanNode($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return trim($out);
    }

    /** Arbeitet den Baum von unten nach oben ab. */
    protected static function cleanNode(DOMNode $node): void
    {
        // Rückwärts, weil sich die Liste beim Entfernen verändert.
        for ($i = $node->childNodes->length - 1; $i >= 0; $i--) {
            $child = $node->childNodes->item($i);

            if ($child instanceof DOMElement) {
                self::cleanElement($child);

                continue;
            }

            // Kommentare und PHP-Reste verwerfen, Text bleibt.
            if ($child instanceof \DOMComment || $child instanceof \DOMProcessingInstruction) {
                $node->removeChild($child);
            }
        }
    }

    protected static function cleanElement(DOMElement $el): void
    {
        $tag = strtolower($el->nodeName);

        if (in_array($tag, self::DROP_TAGS, true)) {
            $el->parentNode?->removeChild($el);

            return;
        }

        // Kinder zuerst, damit auch beim Auflösen alles sauber ist.
        self::cleanNode($el);

        if (! in_array($tag, self::ALLOWED_TAGS, true)) {
            self::unwrap($el);

            return;
        }

        self::cleanAttributes($el, $tag);
    }

    /** Element durch seine Kinder ersetzen (Inhalt bleibt erhalten). */
    protected static function unwrap(DOMElement $el): void
    {
        $parent = $el->parentNode;

        if (! $parent) {
            return;
        }

        while ($el->firstChild) {
            $parent->insertBefore($el->firstChild, $el);
        }

        $parent->removeChild($el);
    }

    protected static function cleanAttributes(DOMElement $el, string $tag): void
    {
        $allowed = self::ALLOWED_ATTRIBUTES[$tag] ?? [];

        for ($i = $el->attributes->length - 1; $i >= 0; $i--) {
            $name = strtolower($el->attributes->item($i)->nodeName);

            // style/class (CSS) und on*-Ereignisse sind nie erlaubt.
            if (! in_array($name, $allowed, true)) {
                $el->removeAttribute($name);
            }
        }

        if ($tag === 'a' && $el->hasAttribute('href') && ! self::isSafeUrl($el->getAttribute('href'))) {
            $el->removeAttribute('href');
        }
    }

    /** Blockt javascript:, data: und andere ausführbare Protokolle. */
    protected static function isSafeUrl(string $url): bool
    {
        $url = trim($url);

        // Relative Verweise und Sprungmarken sind unbedenklich.
        if ($url === '' || str_starts_with($url, '/') || str_starts_with($url, '#')) {
            return true;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, self::ALLOWED_SCHEMES, true);
    }
}
