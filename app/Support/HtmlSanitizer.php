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

        // Auto-prefix bare external domains (e.g. href="herro.co.id") with https:// so browsers do not treat them as relative paths.
        $clean = preg_replace_callback(
            '/\bhref\s*=\s*(["\'])([^"\']+)\1/i',
            function (array $matches): string {
                $quote = $matches[1];
                $url = trim($matches[2]);

                if (
                    $url !== ''
                    && ! preg_match('/^(?:https?:\/\/|\/\/|\/|#|mailto:|tel:)/i', $url)
                    && preg_match('/^[a-z0-9.-]+\.[a-z]{2,}(?:[\/?#].*)?$/i', $url)
                ) {
                    return 'href='.$quote.'https://'.$url.$quote;
                }

                return $matches[0];
            },
            $clean
        ) ?? $clean;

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
