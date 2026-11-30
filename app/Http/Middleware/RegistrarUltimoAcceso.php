<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Actualiza la marca de "último acceso" del administrador autenticado en
 * cada petición, sin bloquear la respuesta si falla.
 */
class RegistrarUltimoAcceso
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($usuario = $request->user()) {
            $usuario->forceFill(['ultimo_acceso_at' => now()])->saveQuietly();
        }

        return $next($request);
    }
}
