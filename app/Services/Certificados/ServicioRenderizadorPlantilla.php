<?php

namespace App\Services\Certificados;

use App\Models\PlantillaDiploma;
use Illuminate\Support\Facades\Storage;

/**
 * Único motor de render de una plantilla de diploma hacia HTML listo para
 * Dompdf, sin importar su modo: HTML libre con marcadores (strtr, nunca
 * Blade) o imagen de fondo con campos posicionados encima. Usado tanto por
 * ServicioCertificados (diploma real) como por
 * PlantillaDiplomaController::previsualizar() (vista previa con datos
 * ficticios), para que ambos siempre queden en el mismo camino de render.
 */
class ServicioRenderizadorPlantilla
{
    // Letter @ 96dpi, mismas dimensiones que ya usa la plantilla global
    // sembrada por PlantillaDiplomaSeeder.
    private const ANCHO_LANDSCAPE = 1056;
    private const ALTO_LANDSCAPE = 816;

    /**
     * @param  array<string, string>  $reemplazos
     */
    public function renderizar(PlantillaDiploma $plantilla, array $reemplazos): string
    {
        if ($plantilla->esImagen()) {
            $rutaImagen = $plantilla->imagenFondoPath();

            return $this->renderizarImagen(
                $rutaImagen ? $this->imagenComoDataUri($rutaImagen) : null,
                $plantilla->orientacion(),
                $plantilla->campos(),
                $reemplazos
            );
        }

        return strtr($plantilla->html(), $reemplazos);
    }

    /**
     * Expuesto aparte (no solo vía renderizar()) para que la vista previa
     * pueda usar una imagen recién subida en el formulario —todavía sin
     * guardar en disco ni en BD— pasando directamente su data URI.
     *
     * @param  array<int, array{token: string, top: float, left: float, tamano: int, color: string, negrita: bool, alineacion: string}>  $campos
     * @param  array<string, string>  $reemplazos
     */
    public function renderizarImagen(?string $imagenDataUri, string $orientacion, array $campos, array $reemplazos): string
    {
        [$ancho, $alto] = $orientacion === 'portrait'
            ? [self::ALTO_LANDSCAPE, self::ANCHO_LANDSCAPE]
            : [self::ANCHO_LANDSCAPE, self::ALTO_LANDSCAPE];

        $imagenHtml = $imagenDataUri
            ? '<img src="'.$imagenDataUri.'" style="position:absolute; top:0; left:0; width:'.$ancho.'px; height:'.$alto.'px;">'
            : '';

        $camposHtml = collect($campos)->map(function (array $campo) use ($reemplazos) {
            $valor = strtr($campo['token'] ?? '', $reemplazos);
            $tamano = (int) ($campo['tamano'] ?? 24);
            $color = $campo['color'] ?? '#000000';
            $alineacion = in_array($campo['alineacion'] ?? 'center', ['left', 'center', 'right'], true) ? $campo['alineacion'] : 'center';
            $peso = ($campo['negrita'] ?? false) ? 'bold' : 'normal';
            $top = (float) ($campo['top'] ?? 50);
            $left = (float) ($campo['left'] ?? 50);

            return '<div style="position:absolute; top:'.$top.'%; left:'.$left.'%; transform:translate(-50%,-50%);'
                .' width:90%; text-align:'.e($alineacion).'; font-size:'.$tamano.'px; color:'.e($color).';'
                .' font-weight:'.$peso.'; font-family: DejaVu Sans, sans-serif; white-space: pre-wrap;">'
                .$valor.'</div>';
        })->implode('');

        // @page { margin: 0; size: ...} es obligatorio: sin esto Dompdf
        // aplica sus márgenes de página por defecto (~1in) y/o un tamaño de
        // página ambiguo, así que un lienzo del tamaño exacto de la página
        // (1056x816/816x1056) se desborda fuera del área imprimible y
        // termina paginado en 2-3 hojas en vez de una.
        return '<html><head><style>@page { margin: 0; size: '.$ancho.'px '.$alto.'px; } body { margin: 0; padding: 0; }</style></head><body>'
            .'<div style="position:relative; width:'.$ancho.'px; height:'.$alto.'px; overflow:hidden;">'
            .$imagenHtml.$camposHtml
            .'</div></body></html>';
    }

    public function imagenComoDataUri(string $path): string
    {
        $contenido = Storage::disk('public')->get($path);
        $mime = Storage::disk('public')->mimeType($path) ?: 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode($contenido);
    }
}
