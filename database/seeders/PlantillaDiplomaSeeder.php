<?php

namespace Database\Seeders;

use App\Models\PlantillaDiploma;
use Illuminate\Database\Seeder;

/**
 * Crea (o actualiza) la plantilla de diploma global de Cybertec (empresa_id
 * null). Es la que se usa cuando ni la evaluación, ni la asignación a la
 * empresa, ni la empresa misma definen una plantilla propia (ver
 * Evaluacion::plantillaDiplomaPara). Usa updateOrCreate a propósito: al
 * volver a correr este seeder, cualquier mejora de diseño se aplica sobre
 * la plantilla global existente en vez de quedar huérfana.
 *
 * El HTML se renderiza con Dompdf (ver ServicioCertificados), no con
 * Blade, así que solo usa CSS simple y compatible con PDF: sin flexbox/
 * grid/calc(), bordes y tablas para el layout, imágenes incrustadas en
 * base64 (Dompdf no tiene acceso de red habilitado por defecto).
 */
class PlantillaDiplomaSeeder extends Seeder
{
    public function run(): void
    {
        PlantillaDiploma::updateOrCreate(
            ['empresa_id' => null],
            [
                'nombre' => 'Plantilla Cybertec — Estilo académico',
                'activa' => true,
                'html_o_config' => [
                    'orientacion' => 'landscape',
                    'html' => $this->htmlPorDefecto(),
                ],
            ]
        );
    }

    private function htmlPorDefecto(): string
    {
        $fondo = $this->fondoDiplomaBase64();

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 0; }
    body {
        margin: 0;
        font-family: 'Helvetica', 'Arial', sans-serif;
        color: #1C1F26;
    }
    .pagina {
        position: relative;
        width: 1056px;
        height: 816px;
        overflow: hidden;
    }
    .id-caja {
        position: absolute;
        top: 38px;
        right: 42px;
        width: 150px;
        text-align: right;
        font-size: 11px;
        letter-spacing: 1.5px;
        color: #0F766E;
        font-weight: bold;
        line-height: 1.5;
    }
    .id-caja .verificable {
        display: block;
        margin-top: 3px;
        color: #9CA3AF;
        font-weight: normal;
        font-size: 9px;
        letter-spacing: 2.5px;
    }
    .nombre-participante {
        position: absolute;
        top: 344px;
        left: 215px;
        width: 585px;
        text-align: center;
        font-family: 'Times New Roman', Georgia, serif;
        font-style: italic;
        font-size: 30px;
        font-weight: bold;
        color: #181D5E;
    }
    .linea-nombre {
        position: absolute;
        top: 398px;
        left: 245px;
        width: 510px;
        border-bottom: 1px solid #B08D57;
    }
    .detalle {
        position: absolute;
        top: 415px;
        left: 190px;
        width: 640px;
        text-align: center;
        font-family: 'Times New Roman', Georgia, serif;
        font-size: 13px;
        color: #4B5563;
        line-height: 1.65;
    }
    .detalle strong { color: #181D5E; }
    .meta {
        position: absolute;
        top: 770px;
        left: 60px;
        right: 60px;
        text-align: center;
        font-size: 8px;
        color: #9ca3af;
    }
</style>
</head>
<body>
<div class="pagina">
    <!-- Tamaño y posición en el atributo style de cada imagen a propósito
         (no en una clase CSS aparte): con Dompdf, una imagen en base64
         dimensionada por una regla de la hoja de estilos no se renderiza
         (se descarta en silencio, sin ningún error) — la misma imagen con
         la misma hoja funciona si su tamaño va en el propio elemento. No
         mover esto de vuelta a una clase sin volver a probar la vista
         previa. Ojo también: nunca escribir una etiqueta de imagen literal
         dentro de un comentario aquí — Dompdf no respeta bien los límites
         de los comentarios y puede interpretarla como contenido real.

         El fondo es la imagen de diseño completa (bordes, chips, logo,
         etiquetas, título, marca de agua y firma ya están dibujados ahí);
         solo se superponen aquí los campos que cambian por diploma. Las
         zonas de esos campos ya vienen "borradas" (rellenas con el color
         de fondo #EEF1F5) en la propia imagen para que el texto dinámico
         no quede encima de un placeholder impreso. -->
    <img src="data:image/png;base64,{$fondo}" style="position:absolute; top:0; left:0; width:1056px; height:816px;" alt="">

    <div class="id-caja">
        ID &middot; {{codigo_unico}}
        <span class="verificable">VERIFICABLE</span>
    </div>

    <p class="nombre-participante">{{nombre_participante}}</p>
    <div class="linea-nombre"></div>

    <p class="detalle">
        por haber culminado satisfactoriamente la evaluación &ldquo;<strong>{{evaluacion_nombre}}</strong>&rdquo;
        {{capacitacion_linea}}, en representación de <strong>{{empresa_nombre}}</strong>,
        con una calificación de <strong>{{porcentaje}}%</strong>, realizada el <strong>{{fecha}}</strong>.
    </p>

    <p class="meta">Código de verificación: {{codigo_unico}} &mdash; Verifica este diploma en {{url_verificacion}}</p>
</div>
</body>
</html>
HTML;
    }

    /**
     * Imagen de fondo completa del diploma (bordes, logo, etiquetas, título,
     * marca de agua y firma ya diseñados ahí), leída del archivo e
     * incrustada en base64. Dompdf no tiene acceso de red habilitado por
     * defecto, así que una URL externa (o una ruta relativa en producción,
     * hosting compartido) no es fiable — se resuelve en tiempo de ejecución
     * para que la plantilla quede autocontenida sin transcribir manualmente
     * el base64 en el código fuente (una cadena larga es fácil de corromper
     * al copiarla a mano — un solo carácter perdido rompe el PNG entero).
     */
    private function fondoDiplomaBase64(): string
    {
        return base64_encode(file_get_contents(public_path('images/plantilla-diploma-fondo.png')));
    }
}
