<?php

namespace App\Services\Imagenes;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Convierte una imagen subida por el administrador en una miniatura de
 * tamaño fijo, usando GD puro — no requiere ningún paquete de composer
 * adicional. Ajuste "contain": la imagen completa siempre cabe dentro del
 * marco sin recortar nada (un recorte "cover" al centro corría el riesgo de
 * cortar contenido importante —p. ej. el texto de un logo— según la forma
 * de la imagen original); el espacio sobrante queda relleno del mismo gris
 * claro que ya usa la tarjeta cuando no hay imagen.
 */
class ServicioMiniaturas
{
    private const ANCHO = 480;
    private const ALTO = 270; // 16:9, mismo formato que las tarjetas de capacitación

    private const RELLENO = [243, 244, 246]; // gray-100 de Tailwind

    public function generarMiniatura(UploadedFile $archivo, string $carpeta): string
    {
        $origen = $this->cargarImagen($archivo);
        $anchoOrigen = imagesx($origen);
        $altoOrigen = imagesy($origen);

        $escala = min(self::ANCHO / $anchoOrigen, self::ALTO / $altoOrigen);
        $anchoEscalado = max(1, (int) round($anchoOrigen * $escala));
        $altoEscalado = max(1, (int) round($altoOrigen * $escala));

        $escalada = imagescale($origen, $anchoEscalado, $altoEscalado);
        imagedestroy($origen);

        $miniatura = imagecreatetruecolor(self::ANCHO, self::ALTO);
        $relleno = imagecolorallocate($miniatura, ...self::RELLENO);
        imagefill($miniatura, 0, 0, $relleno);

        $offsetX = (int) ((self::ANCHO - $anchoEscalado) / 2);
        $offsetY = (int) ((self::ALTO - $altoEscalado) / 2);

        imagecopy($miniatura, $escalada, $offsetX, $offsetY, 0, 0, $anchoEscalado, $altoEscalado);
        imagedestroy($escalada);

        ob_start();
        imagejpeg($miniatura, null, 85);
        $contenido = ob_get_clean();
        imagedestroy($miniatura);

        $ruta = "{$carpeta}/".Str::uuid().'.jpg';
        Storage::disk('public')->put($ruta, $contenido);

        return $ruta;
    }

    /**
     * @return \GdImage
     */
    private function cargarImagen(UploadedFile $archivo)
    {
        $ruta = $archivo->getRealPath();

        return match (strtolower($archivo->extension() ?: $archivo->getClientOriginalExtension())) {
            'png' => imagecreatefrompng($ruta),
            'webp' => imagecreatefromwebp($ruta),
            'gif' => imagecreatefromgif($ruta),
            default => imagecreatefromjpeg($ruta),
        };
    }
}
