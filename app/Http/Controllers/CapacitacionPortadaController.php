<?php

namespace App\Http\Controllers;

use App\Models\Capacitacion;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sirve la miniatura de portada de una capacitación desde el disco 'public'
 * mediante una ruta propia en vez de depender del symlink storage:link (ver
 * config/filesystems.php: en Plesk puede estar bloqueado). No requiere
 * autenticación: es una imagen decorativa, no un dato sensible.
 */
class CapacitacionPortadaController extends Controller
{
    public function mostrar(Capacitacion $capacitacion): StreamedResponse
    {
        abort_unless($capacitacion->imagen_portada_path, 404);
        abort_unless(Storage::disk('public')->exists($capacitacion->imagen_portada_path), 404);

        return Storage::disk('public')->response($capacitacion->imagen_portada_path, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
