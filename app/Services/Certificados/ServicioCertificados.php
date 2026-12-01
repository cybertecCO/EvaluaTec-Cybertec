<?php

namespace App\Services\Certificados;

use App\Models\Certificado;
use App\Models\Intento;
use App\Models\PlantillaDiploma;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * El diploma NO se guarda en el servidor: se registra el certificado (código
 * único y token de verificación, que pesan casi nada) y el PDF se genera al
 * momento cada vez que hace falta —para adjuntarlo al correo de aprobación o
 * cuando el participante pide que se lo reenvíen—. Con cientos de
 * participantes por capacitación, guardar cada PDF llenaba el disco.
 *
 * Genera el PDF del diploma con Dompdf (pura PHP, sin Chromium/wkhtmltopdf:
 * requisito de hosting Plesk sin permisos de sistema, ver
 * docs/ARQUITECTURA.md) a partir de una plantilla configurable con
 * marcadores de texto simples (nunca Blade, para no compilar HTML que viene
 * de una columna de base de datos como si fuera una vista de la app).
 */
class ServicioCertificados
{
    public function __construct(private readonly ServicioRenderizadorPlantilla $servicioRenderizador)
    {
    }

    public function generarPara(Intento $intento): Certificado
    {
        if ($intento->certificado) {
            return $intento->certificado;
        }

        // Un participante solo puede tener un diploma por evaluación, sin
        // importar cuántos intentos haya presentado: si ya existe uno para
        // otro intento suyo de esta misma evaluación, se reutiliza en vez
        // de emitir uno nuevo (evita diplomas duplicados).
        $certificadoExistente = Certificado::whereHas('intento', function ($consulta) use ($intento) {
            $consulta->where('participante_id', $intento->participante_id)
                ->where('evaluacion_id', $intento->evaluacion_id);
        })->first();

        if ($certificadoExistente) {
            return $certificadoExistente;
        }

        $intento->loadMissing(['participante', 'evaluacion.capacitacion', 'resultado', 'empresaEnMomento']);

        if (! $intento->resultado?->aprobado) {
            throw new RuntimeException('No se puede generar un diploma para un intento no aprobado.');
        }

        $plantilla = $intento->evaluacion->plantillaDiplomaPara($intento->empresa_id_en_momento);

        if (! $plantilla) {
            throw new RuntimeException('No hay ninguna plantilla de diploma activa configurada (ni global ni de la empresa).');
        }

        return Certificado::create([
            'intento_id' => $intento->id,
            'plantilla_id_usada' => $plantilla->id,
            'codigo_unico' => $this->generarCodigoUnico(),
            'pdf_path' => null,
            'token_publico' => Str::random(48),
            'generado_at' => now(),
        ]);
    }

    /**
     * PDF del diploma (binario), generado al momento con la plantilla activa.
     * El código único y el token no cambian: el QR y los enlaces de
     * verificación ya enviados siguen funcionando.
     */
    public function pdfPara(Certificado $certificado): string
    {
        $intento = $certificado->intento()->with(['participante', 'evaluacion.capacitacion', 'resultado', 'empresaEnMomento'])->firstOrFail();

        $plantilla = $intento->evaluacion->plantillaDiplomaPara($intento->empresa_id_en_momento);

        if (! $plantilla) {
            throw new RuntimeException('No hay ninguna plantilla de diploma activa configurada (ni global ni de la empresa).');
        }

        $html = $this->renderizarHtml($plantilla, $intento, $certificado->codigo_unico, $certificado->token_publico);

        if ($certificado->plantilla_id_usada !== $plantilla->id) {
            $certificado->update(['plantilla_id_usada' => $plantilla->id]);
        }

        // Plantilla de imagen: hoja a la medida exacta de la imagen (ya con su
        // ancho y alto; por eso 'portrait', que no los intercambia).
        $pdf = $plantilla->esImagen()
            ? Pdf::loadHTML($html)->setPaper(ServicioRenderizadorPlantilla::papel($plantilla->dimensiones()), 'portrait')
            : Pdf::loadHTML($html)->setPaper('letter', $plantilla->orientacion());

        return $pdf->output();
    }

    /** Nombre de archivo del adjunto: "diploma-juan-perez-EVT-XXXX.pdf". */
    public function nombreArchivo(Certificado $certificado): string
    {
        $nombre = Str::slug($certificado->intento?->participante?->nombre_completo ?? 'participante');

        return "diploma-{$nombre}-{$certificado->codigo_unico}.pdf";
    }

    private function generarCodigoUnico(): string
    {
        do {
            $codigo = 'EVT-'.strtoupper(Str::random(8));
        } while (Certificado::where('codigo_unico', $codigo)->exists());

        return $codigo;
    }

    private function renderizarHtml(PlantillaDiploma $plantilla, Intento $intento, string $codigo, string $token): string
    {
        $participante = $intento->participante;
        $evaluacion = $intento->evaluacion;
        $porcentaje = rtrim(rtrim(number_format((float) $intento->resultado->porcentaje, 2), '0'), '.');

        $capacitacionLinea = $evaluacion->capacitacion
            ? 'asociada a la capacitación '.e($evaluacion->capacitacion->nombre)
            : '';

        $reemplazos = [
            '{{nombre_participante}}' => e($participante->nombre_completo),
            '{{numero_documento}}' => e($participante->numero_documento),
            '{{evaluacion_nombre}}' => e($evaluacion->nombre),
            '{{capacitacion_linea}}' => $capacitacionLinea,
            '{{empresa_nombre}}' => e($intento->empresaEnMomento->nombre),
            '{{porcentaje}}' => $porcentaje,
            '{{fecha}}' => $intento->entregado_at->format('d/m/Y'),
            '{{codigo_unico}}' => $codigo,
            '{{url_verificacion}}' => route('diplomas.verificar', $token),
        ];

        return $this->servicioRenderizador->renderizar($plantilla, $reemplazos);
    }
}
