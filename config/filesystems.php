<?php

use Illuminate\Support\Facades\Storage;

return [

    'default' => env('FILESYSTEM_DISK', 'local'),

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
        ],

        // Disco público SOLO para imágenes no sensibles (logos de empresa,
        // portadas de capacitación). Nunca se guardan diplomas aquí.
        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
        ],

        // Disco privado para diplomas y archivos sensibles. Se sirven
        // exclusivamente mediante una ruta controlada con token firmado,
        // nunca por URL directa (ver App\Services\Diplomas).
        'privado' => [
            'driver' => 'local',
            'root' => storage_path('app/private/diplomas'),
            'visibility' => 'private',
            'throw' => false,
        ],

        // Documentos, diapositivas y fotografías subidos a una capacitación
        // (ver App\Models\Material). Se sirven solo a participantes con
        // acceso a esa capacitación, mediante una ruta controlada, nunca por
        // URL pública directa.
        'materiales' => [
            'driver' => 'local',
            'root' => storage_path('app/private/materiales'),
            'visibility' => 'private',
            'throw' => false,
        ],

    ],

    'links' => [
        // Si el Plesk destino bloquea enlaces simbólicos, no ejecutar
        // `storage:link` y en su lugar servir los archivos del disco
        // 'public' mediante una ruta propia (ver docs/ARQUITECTURA.md, riesgo
        // de symlinks).
        public_path('storage') => storage_path('app/public'),
    ],

];
