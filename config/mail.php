<?php

return [

    // SMTP autenticado por defecto (nunca la función mail() de PHP).
    'default' => env('MAIL_MAILER', 'smtp'),

    'mailers' => [

        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME'),
            'url' => env('MAIL_URL'),
            'host' => env('MAIL_HOST', '127.0.0.1'),
            'port' => env('MAIL_PORT', 587),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => null,
            'local_domain' => env('MAIL_EHLO_DOMAIN'),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],

    ],

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'no-responder@cybertec.com.co'),
        'name' => env('MAIL_FROM_NAME', 'EVALUA-TEC — Cybertec SAS'),
    ],

    /*
     * Correo general de EVALUA-TEC: respaldo para las empresas que no tienen su
     * propia cuenta SMTP (ver ServicioCorreoEmpresa). Se activa al configurar
     * MAIL_MAILER=smtp y MAIL_HOST en el .env. El remitente se guarda aparte
     * porque "mail.from" se sobrescribe con el de cada empresa en tiempo de
     * ejecución (y el worker de la cola es un proceso que no se reinicia).
     */
    'general' => [
        'habilitado' => env('MAIL_MAILER', 'smtp') === 'smtp' && filled(env('MAIL_HOST')),
        'from' => [
            'address' => env('MAIL_FROM_ADDRESS', 'no-responder@cybertec.com.co'),
            'name' => env('MAIL_FROM_NAME', 'EVALUA-TEC — Cybertec SAS'),
        ],
    ],

];
