<?php

return [

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'administradores'),
    ],

    'guards' => [
        // Panel administrativo (usuario + contraseña).
        'web' => [
            'driver' => 'session',
            'provider' => 'administradores',
        ],

        // Portal del participante: usuario (numero_documento) y contraseña,
        // vía Auth::attempt() (ver Participante\AuthController).
        'participante' => [
            'driver' => 'session',
            'provider' => 'participantes',
        ],
    ],

    'providers' => [
        'administradores' => [
            'driver' => 'eloquent',
            'model' => App\Models\Administrador::class,
        ],

        'participantes' => [
            'driver' => 'eloquent',
            'model' => App\Models\Participante::class,
        ],
    ],

    'passwords' => [
        'administradores' => [
            'provider' => 'administradores',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => 10800,

];
