<?php

namespace App\Support;

class HtmlSanitizer
{
    /**
     * Strip dangerous scripts, inline event handlers, and unsafe URI schemes from rich HTML.
     */
    public static function sanitizeHtml(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        $clean = preg_replace('/<(script|style|object|embed|applet)\b[^>]*>.*?<\/\1>/is', '', $html) ?? $html;
        $clean = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
        $clean = preg_replace('/(href|src|xlink:href)\s*=\s*(["\'])\s*(?:javascript|vbscript|data:text\/html):[^"\']*\2/i', '$1=$2#$2', $clean) ?? $clean;

        return $clean;
    }

    /**
     * Strip executable scripts and event handlers from uploaded SVG markup.
     */
    public static function sanitizeSvg(string $svg): string
    {
        $clean = preg_replace('/<(script|foreignObject)\b[^>]*>.*?<\/\1>/is', '', $svg) ?? $svg;
        $clean = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
        $clean = preg_replace('/(href|xlink:href)\s*=\s*(["\'])\s*(?:javascript|vbscript|data:text\/html):[^"\']*\2/i', '$1=$2#$2', $clean) ?? $clean;

        return $clean;
    }
}
