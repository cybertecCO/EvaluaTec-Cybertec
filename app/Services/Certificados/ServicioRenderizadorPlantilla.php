<?php

namespace App\Services\Certificados;

use App\Models\PlantillaDiploma;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Data\QRMatrix;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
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
    /**
     * Lado largo de la hoja en px (a 96 ppp = 11 in, como una carta). El lado
     * corto sale de la proporción de la imagen de fondo: la hoja toma la forma
     * de lo que se sube, sin estirarlo. La imagen se incrusta con su
     * resolución original, así que el PDF sale nítido.
     */
    public const LADO_LARGO = 1056;

    /** Tipografía única de todos los diplomas (Open Sans, licencia OFL). */
    private const FAMILIA = 'FuenteDiploma';
    private const FUENTES = [
        'normal' => 'assets/fonts/diploma/OpenSans-Regular.ttf',
        'bold' => 'assets/fonts/diploma/OpenSans-Bold.ttf',
    ];

    /** [ancho, alto] de la hoja para una imagen de esas dimensiones. */
    public static function dimensionesParaImagen(int $anchoImagen, int $altoImagen): array
    {
        if ($anchoImagen <= 0 || $altoImagen <= 0) {
            return [self::LADO_LARGO, 816];
        }

        return $anchoImagen >= $altoImagen
            ? [self::LADO_LARGO, (int) round(self::LADO_LARGO * $altoImagen / $anchoImagen)]
            : [(int) round(self::LADO_LARGO * $anchoImagen / $altoImagen), self::LADO_LARGO];
    }

    /** Tamaño de papel para Dompdf (en puntos: 1 px a 96 ppp = 0,75 pt). */
    public static function papel(array $dimensiones): array
    {
        return [0, 0, $dimensiones[0] * 0.75, $dimensiones[1] * 0.75];
    }

    /**
     * @param  array<string, string>  $reemplazos
     */
    public function renderizar(PlantillaDiploma $plantilla, array $reemplazos): string
    {
        if ($plantilla->esImagen()) {
            $rutaImagen = $plantilla->imagenFondoPath();

            return $this->renderizarImagen(
                $rutaImagen ? $this->imagenComoDataUri($rutaImagen) : null,
                $plantilla->dimensiones(),
                $plantilla->campos(),
                $reemplazos,
            );
        }

        return strtr($plantilla->html(), $reemplazos);
    }

    /**
     * Expuesto aparte (no solo vía renderizar()) para que la vista previa
     * pueda usar una imagen recién subida en el formulario —todavía sin
     * guardar— pasando directamente su data URI.
     *
     * @param  array{0: int, 1: int}  $dimensiones  [ancho, alto] de la hoja en px
     * @param  array<int, array{token: string, top: float, left: float, tamano: int, color: string, negrita: bool, alineacion: string}>  $campos
     * @param  array<string, string>  $reemplazos
     */
    public function renderizarImagen(?string $imagenDataUri, array $dimensiones, array $campos, array $reemplazos): string
    {
        [$ancho, $alto] = $dimensiones;

        $this->asegurarCarpetaFuentes();
        $fontFace = '';
        foreach (self::FUENTES as $peso => $archivo) {
            $ruta = public_path($archivo);
            if (is_file($ruta)) {
                $url = 'file://'.str_replace('\\', '/', $ruta);
                $fontFace .= "@font-face { font-family: '".self::FAMILIA."'; font-style: normal; font-weight: {$peso}; src: url('{$url}') format('truetype'); }";
            }
        }
        $familia = "'".self::FAMILIA."', 'DejaVu Sans', sans-serif";

        $imagenHtml = $imagenDataUri
            ? '<img src="'.$imagenDataUri.'" style="position:absolute; top:0; left:0; width:'.$ancho.'px; height:'.$alto.'px;">'
            : '';

        $camposHtml = collect($campos)->map(function (array $campo) use ($reemplazos, $ancho, $alto, $familia) {
            $top = (float) ($campo['top'] ?? 50);
            $left = (float) ($campo['left'] ?? 50);

            // Código QR real de ESTE diploma (lleva a su página de verificación).
            if (($campo['token'] ?? '') === PlantillaDiploma::TOKEN_QR) {
                $lado = max(40, min(300, (int) ($campo['tamano'] ?? 90)));
                $x = round($left / 100 * $ancho - $lado / 2, 2);
                $y = round($top / 100 * $alto - $lado / 2, 2);
                $qr = $this->qrComoDataUri($reemplazos['{{url_verificacion}}'] ?? '', $campo['color'] ?? '#000000');

                return '<img src="'.$qr.'" style="position:absolute; top:'.$y.'px; left:'.$x.'px; width:'.$lado.'px; height:'.$lado.'px;">';
            }

            $valor = strtr($campo['token'] ?? '', $reemplazos);
            $tamano = (int) ($campo['tamano'] ?? 24);
            $color = $campo['color'] ?? '#000000';
            $alineacion = in_array($campo['alineacion'] ?? 'center', ['left', 'center', 'right'], true) ? $campo['alineacion'] : 'center';
            $peso = ($campo['negrita'] ?? false) ? 'bold' : 'normal';

            return '<div style="position:absolute; top:'.$top.'%; left:'.$left.'%; transform:translate(-50%,-50%);'
                .' width:90%; text-align:'.e($alineacion).'; font-size:'.$tamano.'px; color:'.e($color).';'
                .' font-weight:'.$peso.'; font-family: '.$familia.'; white-space: pre-wrap;">'
                .$valor.'</div>';
        })->implode('');

        // - meta charset: sin ella Dompdf lee el HTML como Latin-1 y las tildes
        //   de los datos salen como "P??rez".
        // - @page { margin: 0; size: ...}: sin esto Dompdf aplica sus márgenes
        //   por defecto y el lienzo se desborda en 2-3 hojas en vez de una.
        return '<html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">'
            .'<style>'.$fontFace.'@page { margin: 0; size: '.$ancho.'px '.$alto.'px; } body { margin: 0; padding: 0; }</style></head><body>'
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

    /** PNG del QR en alta resolución (se ve nítido impreso), del color pedido sobre blanco. */
    public function qrComoDataUri(string $contenido, string $color = '#000000'): string
    {
        $rgb = sscanf(preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : '#000000', '#%02x%02x%02x');

        $opciones = new QROptions([
            'outputType' => QROutputInterface::GDIMAGE_PNG,
            'outputBase64' => true,
            'scale' => 12,
            'quietzoneSize' => 2,
            'eccLevel' => EccLevel::M,
            'bgColor' => [255, 255, 255],
            'moduleValues' => [
                // Módulos oscuros (datos y patrones) del color elegido; claros en blanco.
                QRMatrix::M_DATA_DARK => $rgb,
                QRMatrix::M_FINDER_DARK => $rgb,
                QRMatrix::M_FINDER_DOT => $rgb,
                QRMatrix::M_ALIGNMENT_DARK => $rgb,
                QRMatrix::M_TIMING_DARK => $rgb,
                QRMatrix::M_FORMAT_DARK => $rgb,
                QRMatrix::M_VERSION_DARK => $rgb,
                QRMatrix::M_DARKMODULE => $rgb,
            ],
        ]);

        return (new QRCode($opciones))->render($contenido !== '' ? $contenido : url('/'));
    }

    /** Dompdf guarda aquí las métricas de las fuentes que registra (@font-face). */
    private function asegurarCarpetaFuentes(): void
    {
        $carpeta = config('dompdf.options.font_cache', storage_path('fonts'));

        if (! is_dir($carpeta)) {
            @mkdir($carpeta, 0755, true);
        }
    }
}
