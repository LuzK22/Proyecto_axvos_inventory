<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $onlyOfficeUrl = (string) config('onlyoffice.document_server_url', '');
        $onlyOfficeOrigin = '';
        if ($onlyOfficeUrl !== '') {
            $parts = parse_url($onlyOfficeUrl);
            if (!empty($parts['scheme']) && !empty($parts['host'])) {
                $onlyOfficeOrigin = $parts['scheme'] . '://' . $parts['host'] . (!empty($parts['port']) ? ':' . $parts['port'] : '');
            }
        }

        $scriptSrc = "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://code.jquery.com https://cdnjs.cloudflare.com";
        $styleSrc = "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com";
        $fontSrc = "font-src 'self' data: https://fonts.gstatic.com https://cdnjs.cloudflare.com";
        $imgSrc = "img-src 'self' data: blob:";
        $connectSrc = "connect-src 'self'";
        $frameSrc = "frame-src 'self'";

        if ($onlyOfficeOrigin !== '') {
            $scriptSrc .= " {$onlyOfficeOrigin}";
            $styleSrc .= " {$onlyOfficeOrigin}";
            $fontSrc .= " {$onlyOfficeOrigin}";
            $imgSrc .= " {$onlyOfficeOrigin}";
            $connectSrc .= " {$onlyOfficeOrigin} ws: wss:";
            $frameSrc .= " {$onlyOfficeOrigin}";
        }

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set(
            'Content-Security-Policy',
            "default-src 'self'; " .
            "{$scriptSrc}; " .
            "{$styleSrc}; " .
            "{$fontSrc}; " .
            "{$imgSrc}; " .
            "{$connectSrc}; " .
            "{$frameSrc}; " .
            "frame-ancestors 'self';"
        );

        // HSTS — solo activar si APP_URL usa HTTPS en producción
        // Instrucción al navegador: forzar HTTPS por 1 año, incluir subdominios
        if (str_starts_with((string) config('app.url', ''), 'https://')) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains'
            );
        }

        // Remove potentially revealing headers
        $response->headers->remove('X-Powered-By');
        $response->headers->remove('Server');

        return $response;
    }
}
