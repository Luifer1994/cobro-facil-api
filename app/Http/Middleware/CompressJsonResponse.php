<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Comprime con gzip las respuestas JSON del API (la descarga del celular, los listados): en datos móviles el JSON baja
 * a una fracción de su peso. Solo si el cliente lo acepta (el navegador y el WebView lo descomprimen solos), solo JSON de
 * más de MIN_BYTES y nunca archivos, transmisiones ni respuestas que ya vengan comprimidas (si un nginx delante también
 * comprime, no lo vuelve a hacer porque ya trae Content-Encoding).
 */
class CompressJsonResponse
{
    public const MIN_BYTES = 1024;

    public const LEVEL = 6;

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->shouldCompress($request, $response)) {
            return $response;
        }

        $compressed = gzencode((string) $response->getContent(), self::LEVEL);
        if ($compressed === false) {
            return $response;
        }

        $response->setContent($compressed);
        $response->headers->set('Content-Encoding', 'gzip');
        $response->headers->set('Content-Length', (string) strlen($compressed));
        $response->setVary('Accept-Encoding', false);

        return $response;
    }

    private function shouldCompress(Request $request, Response $response): bool
    {
        if (! function_exists('gzencode')) {
            return false;
        }
        if ($response instanceof StreamedResponse || $response instanceof BinaryFileResponse) {
            return false;
        }
        if ($response->headers->has('Content-Encoding')) {
            return false;
        }
        if (! str_contains(strtolower((string) $request->headers->get('Accept-Encoding')), 'gzip')) {
            return false;
        }
        if (! str_contains(strtolower((string) $response->headers->get('Content-Type')), 'json')) {
            return false;
        }

        return strlen((string) $response->getContent()) >= self::MIN_BYTES;
    }
}
