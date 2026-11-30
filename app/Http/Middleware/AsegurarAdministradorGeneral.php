<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restringe una ruta al administrador general (rol 'general'). Un
 * administrador de empresa recibe 403 aunque intente acceder directamente
 * por URL.
 */
class AsegurarAdministradorGeneral
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->esGeneral()) {
            abort(403, 'Esta acción requiere permisos de administrador general.');
        }

        return $next($request);
    }
}
