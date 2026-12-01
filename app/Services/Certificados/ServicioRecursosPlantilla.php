<?php

namespace App\Services\Certificados;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Prepara la imagen de fondo de una plantilla de diploma: optimizada para que
 * el PDF salga nítido sin pesar de más (se envía adjunta en cada correo de
 * aprobación), y con sus dimensiones, que definen la forma de la hoja.
 */
class ServicioRecursosPlantilla
{
    /**
     * Lado largo máximo del fondo: carta a ~300 ppp (11in × 300 = 3300 px),
     * calidad de impresión. Más grande no se ve mejor y solo pesa más.
     */
    private const LADO_LARGO_MAX = 3300;

    private const CALIDAD_JPEG = 88;

    /**
     * Guarda el fondo optimizado en el disco public.
     *
     * @return array{ruta: string, dimensiones: array{0: int, 1: int}}
     */
    public function guardarFondo(UploadedFile $archivo): array
    {
        $jpeg = $this->fondoOptimizado($archivo);
        $ruta = 'fondos-plantillas-diploma/'.Str::uuid().'.jpg';
        Storage::disk('public')->put($ruta, $jpeg);

        return ['ruta' => $ruta, 'dimensiones' => $this->dimensionesDe($jpeg)];
    }

    /**
     * Fondo optimizado como data URI (vista previa con una imagen aún sin guardar).
     *
     * @return array{data_uri: string, dimensiones: array{0: int, 1: int}}
     */
    public function fondoParaVistaPrevia(UploadedFile $archivo): array
    {
        $jpeg = $this->fondoOptimizado($archivo);

        return ['data_uri' => 'data:image/jpeg;base64,'.base64_encode($jpeg), 'dimensiones' => $this->dimensionesDe($jpeg)];
    }

    /** Dimensiones de la hoja para la imagen de una plantilla ya guardada. */
    public function dimensionesDeArchivo(string $rutaPublica): array
    {
        $info = @getimagesize(Storage::disk('public')->path($rutaPublica));

        return ServicioRenderizadorPlantilla::dimensionesParaImagen((int) ($info[0] ?? 0), (int) ($info[1] ?? 0));
    }

    private function dimensionesDe(string $imagen): array
    {
        $info = @getimagesizefromstring($imagen);

        return ServicioRenderizadorPlantilla::dimensionesParaImagen((int) ($info[0] ?? 0), (int) ($info[1] ?? 0));
    }

    /**
     * JPEG de alta calidad, con el lado largo limitado a LADO_LARGO_MAX. Las
     * transparencias (PNG/WEBP) se aplanan sobre blanco, como en papel.
     */
    public function fondoOptimizado(UploadedFile $archivo): string
    {
        $contenido = file_get_contents($archivo->getRealPath());
        $origen = @imagecreatefromstring($contenido);

        if (! $origen) {
            throw ValidationException::withMessages(['imagen_fondo' => 'No se pudo leer la imagen de fondo. Prueba con un JPG o PNG.']);
        }

        $ancho = imagesx($origen);
        $alto = imagesy($origen);
        $escala = min(1, self::LADO_LARGO_MAX / max($ancho, $alto));
        $nuevoAncho = max(1, (int) round($ancho * $escala));
        $nuevoAlto = max(1, (int) round($alto * $escala));

        $lienzo = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
        imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 255, 255, 255));
        imagecopyresampled($lienzo, $origen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);
        imagedestroy($origen);

        ob_start();
        imageinterlace($lienzo, true);
        imagejpeg($lienzo, null, self::CALIDAD_JPEG);
        $jpeg = ob_get_clean();
        imagedestroy($lienzo);

        return $jpeg;
    }
}
