<?php

namespace App\Services\Certificados;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Prepara lo que se sube para una plantilla de diploma:
 *  - la imagen de fondo, optimizada para que el PDF salga nítido sin pesar de
 *    más (se envía adjunta en cada correo de aprobación);
 *  - la tipografía del diploma (.ttf), comprobando que Dompdf la pueda usar.
 */
class ServicioRecursosPlantilla
{
    /**
     * Lado largo máximo del fondo: carta a ~300 ppp (11in × 300 = 3300 px),
     * calidad de impresión. Más grande no se ve mejor y solo pesa más.
     */
    private const LADO_LARGO_MAX = 3300;

    private const CALIDAD_JPEG = 88;

    /** Guarda el fondo optimizado en el disco public y devuelve su ruta. */
    public function guardarFondo(UploadedFile $archivo): string
    {
        $ruta = 'fondos-plantillas-diploma/'.Str::uuid().'.jpg';
        Storage::disk('public')->put($ruta, $this->fondoOptimizado($archivo));

        return $ruta;
    }

    /** Data URI del fondo optimizado (vista previa con una imagen aún sin guardar). */
    public function fondoComoDataUri(UploadedFile $archivo): string
    {
        return 'data:image/jpeg;base64,'.base64_encode($this->fondoOptimizado($archivo));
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

    /**
     * Guarda la fuente del diploma y devuelve su ruta en el disco public (el
     * editor del panel la carga en el navegador para mostrar los campos con
     * la tipografía real).
     */
    public function guardarFuente(UploadedFile $archivo): string
    {
        $this->validarFuente($archivo);

        return $archivo->storeAs('fuentes-plantillas-diploma', Str::uuid().'.ttf', 'public');
    }

    /**
     * Dompdf solo incrusta bien fuentes con contornos TrueType. Una .otf con
     * contornos CFF (firma "OTTO") se vería mal o no se vería: se rechaza con
     * una indicación clara.
     */
    public function validarFuente(UploadedFile $archivo): void
    {
        $extension = strtolower($archivo->getClientOriginalExtension());

        if (! in_array($extension, ['ttf', 'otf'], true)) {
            throw ValidationException::withMessages(['fuente' => 'La fuente debe ser un archivo .ttf (o .otf con contornos TrueType).']);
        }

        $firma = (string) file_get_contents($archivo->getRealPath(), false, null, 0, 4);

        if ($firma === 'OTTO') {
            throw ValidationException::withMessages(['fuente' => 'Esta fuente es OpenType CFF y el generador de PDF no la admite. Descárgala en formato .ttf (o conviértela) y súbela de nuevo.']);
        }

        if (! in_array($firma, ["\x00\x01\x00\x00", 'true'], true)) {
            throw ValidationException::withMessages(['fuente' => 'El archivo no parece una fuente TrueType válida (.ttf).']);
        }
    }
}
