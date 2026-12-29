<?php

namespace App\Support;

use DOMDocument;

class NoteHtml
{
    private const TAGS = 'p|div|br|b|strong|i|em|u|s|strike|ul|ol|li';

    /** Returns safe HTML (allowed tags only, no attributes), or null when empty. */
    public static function clean(?string $html): ?string
    {
        $html = trim((string) $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5);

        if (preg_replace('/[\s\x{00A0}]+/u', '', $text) === '') {
            return null;
        }

        // old plain-text notes keep their line breaks
        if ($html === strip_tags($html)) {
            $html = nl2br($html, false);
        }

        $allowed = '<' . str_replace('|', '><', self::TAGS) . '>';
        $html = strip_tags($html, $allowed);
        $html = preg_replace('/<(\/?)(' . self::TAGS . ')\b[^>]*>/i', '<$1$2>', $html);

        // escape everything, then restore only bare allowed tags
        $safe = htmlspecialchars($html, ENT_QUOTES, 'UTF-8', false);
        $safe = preg_replace('/&lt;(\/?(?:' . self::TAGS . '))&gt;/i', '<$1>', $safe);

        // close any unclosed tags
        $doc = new DOMDocument();
        $doc->loadHTML('<?xml encoding="UTF-8"><body>' . $safe . '</body>', LIBXML_NOERROR | LIBXML_NOWARNING);
        $out = '';

        foreach ($doc->getElementsByTagName('body')->item(0)->childNodes as $node) {
            $out .= $doc->saveHTML($node);
        }

        return trim($out);
    }
}
