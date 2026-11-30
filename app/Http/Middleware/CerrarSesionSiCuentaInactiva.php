<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Un administrador o participante desactivado (o cuya empresa fue
 * archivada/desactivada, ver Empresa::ESTADO_INACTIVA) no debe poder seguir
 * usando una sesión ya abierta: los AuthController de admin y participante
 * solo validan el estado en el momento de iniciar sesión, así que esto cierra la ventana
 * de una cuenta desactivada mientras el usuario ya estaba adentro.
 */
class CerrarSesionSiCuentaInactiva
{
    public function handle(Request $request, Closure $next): Response
    {
        $administrador = $request->user('web');

        if ($administrador && ! $administrador->estaActivo()) {
            return $this->forzarSalida('web', $request, route('admin.login'), 'Esta cuenta de administrador fue desactivada.');
        }

        $participante = $request->user('participante');

        if ($participante && (! $participante->estaActivo() || $participante->empresa?->estado !== \App\Models\Empresa::ESTADO_ACTIVA)) {
            return $this->forzarSalida('participante', $request, route('inicio'), 'Tu acceso ya no está disponible. Contacta a tu administrador.');
        }

        return $next($request);
    }

    private function forzarSalida(string $guard, Request $request, string $destino, string $mensaje): Response
    {
        Auth::guard($guard)->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($destino)->with('error', $mensaje);
    }
}
