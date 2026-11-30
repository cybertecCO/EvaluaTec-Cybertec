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
        //
    })->create();
