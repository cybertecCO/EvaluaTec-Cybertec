<?php

return [

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    // Configuración del canal de YouTube desde donde se publican los videos
    // de capacitación (solo referencia informativa/validación de URLs, la
    // reproducción es 100% vía IFrame Player API del lado cliente).
    'youtube' => [
        'canal_id' => env('YOUTUBE_CANAL_ID'),
        'canal_url' => env('YOUTUBE_CANAL_URL', 'https://www.youtube.com/@CybertecSAS'),
    ],

];
