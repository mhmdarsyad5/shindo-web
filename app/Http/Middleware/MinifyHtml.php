<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MinifyHtml
{
    /**
     * Minify public HTML responses while preserving scripts, styles, SVGs, textareas, and admin/upload routes.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            ! $request->isMethod('GET')
            || $request->ajax()
            || $request->hasHeader('X-Livewire')
            || $request->is('admin*', 'livewire*', 'filament*', 'sitemap.xml', 'robots.txt', 'leads')
            || $response->getStatusCode() !== 200
        ) {
            return $response;
        }

        $contentType = (string) $response->headers->get('Content-Type', '');
        if (! str_contains(strtolower($contentType), 'text/html')) {
            return $response;
        }

        $html = $response->getContent();
        if (! is_string($html) || $html === '') {
            return $response;
        }

        $response->setContent($this->minify($html));

        return $response;
    }

    /**
     * Strip HTML comments and excess whitespace without altering sensitive blocks or asset URLs.
     */
    protected function minify(string $html): string
    {
        $preserved = [];
        $index = 0;

        $html = preg_replace_callback(
            '/<(script|style|pre|textarea|svg)\b[^>]*>.*?<\/\1>/is',
            function (array $matches) use (&$preserved, &$index): string {
                $token = '___MINIFY_PRESERVE_'.$index.'___';
                $preserved[$token] = $matches[0];
                $index++;

                return $token;
            },
            $html
        ) ?? $html;

        $html = preg_replace('/<!--(?!\[if\b).*?-->/is', '', $html) ?? $html;
        $html = preg_replace('/>\s+</', '><', $html) ?? $html;
        $html = preg_replace('/\s{2,}/', ' ', $html) ?? $html;

        if (! empty($preserved)) {
            $html = strtr($html, $preserved);
        }

        return trim($html);
    }
}
