<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad de defensa en profundidad, complementarias a CSRF,
 * al escape automático de Blade y a la política de contraseñas/roles. No
 * dependen de módulos de servidor que Plesk pudiera no tener habilitados
 * (se aplican a nivel de aplicación, no de Apache/Nginx).
 */
class AplicarCabecerasSeguridad
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Por defecto DENY (anti-clickjacking); un controlador puede fijar
        // su propio X-Frame-Options antes (p. ej. SAMEORIGIN para la
        // miniatura de diploma embebida en un iframe propio) y aquí se
        // respeta en vez de sobrescribirlo.
        if (! $response->headers->has('X-Frame-Options')) {
            $response->headers->set('X-Frame-Options', 'DENY');
        }

        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
