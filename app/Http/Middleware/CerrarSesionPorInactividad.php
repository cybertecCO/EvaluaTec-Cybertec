<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cierra la sesión automáticamente cuando pasan MINUTOS_MAXIMOS sin ninguna
 * petición al servidor (panel administrativo o portal del participante),
 * mostrando un mensaje explícito en vez de dejar que la sesión expire en
 * silencio. La marca de "última actividad" vive en la sesión misma (no en
 * BD): cada petición autenticada la renueva, así que solo cuenta como
 * inactividad real no hacer ninguna petición durante ese tiempo (incluye las
 * peticiones AJAX, como el progreso de video o las respuestas de un intento).
 */
class CerrarSesionPorInactividad
{
    private const MINUTOS_MAXIMOS = 10;

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user('web') && $this->inactivoPorDemasiadoTiempo($request, 'web')) {
            return $this->forzarSalida('web', $request, route('admin.login'));
        }

        if ($request->user('participante') && $this->inactivoPorDemasiadoTiempo($request, 'participante')) {
            return $this->forzarSalida('participante', $request, route('inicio'));
        }

        return $next($request);
    }

    private function inactivoPorDemasiadoTiempo(Request $request, string $guard): bool
    {
        $clave = "ultima_actividad_{$guard}";
        $ultimaActividad = $request->session()->get($clave);

        $request->session()->put($clave, now());

        // diffInMinutes() en Carbon 3 devuelve un valor con signo (negativo
        // si $ultimaActividad es anterior a ahora), ya no un valor absoluto
        // por defecto como en versiones previas: se fuerza absoluto aquí.
        return $ultimaActividad !== null
            && now()->diffInMinutes($ultimaActividad, absolute: true) >= self::MINUTOS_MAXIMOS;
    }

    private function forzarSalida(string $guard, Request $request, string $destino): Response
    {
        Auth::guard($guard)->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($destino)->with(
            'error',
            'Tu sesión se cerró automáticamente por exceder el tiempo máximo de inactividad (10 minutos). Inicia sesión nuevamente.'
        );
    }
}
