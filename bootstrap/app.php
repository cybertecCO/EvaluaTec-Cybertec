<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            \App\Http\Middleware\RegistrarUltimoAcceso::class,
            \App\Http\Middleware\CerrarSesionPorInactividad::class,
            \App\Http\Middleware\CerrarSesionSiCuentaInactiva::class,
            \App\Http\Middleware\AplicarCabecerasSeguridad::class,
        ]);

        $middleware->alias([
            'admin.general' => \App\Http\Middleware\AsegurarAdministradorGeneral::class,
        ]);

        // Dos guards, dos destinos: una petición no autenticada a una ruta
        // /admin/* va al login administrativo; cualquier otra (portal del
        // participante) va a la búsqueda pública en '/'.
        $middleware->redirectGuestsTo(fn ($request) => $request->is('admin/*') ? '/admin/login' : '/');
        $middleware->redirectUsersTo(fn ($request) => $request->is('admin/*') ? '/admin/dashboard' : '/panel');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // 419 "Page Expired": el token CSRF de la página ya no coincide con el de
        // la sesión. Pasa si la sesión expiró o se cerró (inactividad, cerrar el
        // navegador) o si en OTRA pestaña del mismo navegador alguien salió: el
        // panel y el portal comparten la misma sesión, y al salir se regenera el
        // token. En vez de la pantalla "Page Expired":
        //  - "Salir": se cierra la sesión igual (era lo que la persona quería);
        //  - peticiones AJAX: JSON con un mensaje que la página puede mostrar;
        //  - cualquier otro formulario: se vuelve a la página con lo escrito
        //    (menos contraseñas) y un aviso para intentarlo de nuevo.
        // La protección CSRF sigue activa: nada se procesa con un token inválido.
        // Portal del participante: algo que no le corresponde o ya no existe
        // (403/404: una capacitación de otra área, una evaluación aún no
        // habilitada, un material de otro curso…) no muestra la pantalla de
        // error en crudo: vuelve a donde estaba (o a su panel) con un aviso.
        // Las peticiones AJAX (progreso de videos) siguen recibiendo el código.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, \Illuminate\Http\Request $request) {
            if (! in_array($e->getStatusCode(), [403, 404], true)
                || ! $request->is('panel', 'panel/*')
                || $request->expectsJson()
                || ! \Illuminate\Support\Facades\Auth::guard('participante')->check()) {
                return null;
            }

            // 404: el mensaje interno es técnico ("No query results for model…").
            $mensaje = $e->getStatusCode() === 404
                ? 'Lo que buscabas ya no existe o no está disponible.'
                : ($e->getMessage() !== '' ? $e->getMessage() : 'No tienes acceso a esa página.');

            $anterior = url()->previous();
            $destino = $anterior && $anterior !== $request->fullUrl() && str_starts_with($anterior, url('/panel'))
                ? $anterior
                : route('participante.panel');

            return redirect($destino)->with('error', $mensaje);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            if ($request->is('salir') || $request->is('admin/logout')) {
                $esAdmin = $request->is('admin/*');
                \Illuminate\Support\Facades\Auth::guard($esAdmin ? 'web' : 'participante')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect($esAdmin ? route('admin.login') : route('inicio'));
            }

            $mensaje = 'La página estuvo abierta mucho tiempo y la sesión expiró. Inténtalo de nuevo.';

            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'mensaje' => $mensaje.' Si el problema sigue, recarga la página.'], 419);
            }

            return redirect()->back()
                ->withInput($request->except(['password', 'password_confirmation', 'smtp_password', '_token']))
                ->with('error', $mensaje);
        });
    })->create();
