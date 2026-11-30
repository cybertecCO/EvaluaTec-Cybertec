<?php

namespace App\Services\Certificados;

use App\Models\Certificado;
use App\Models\Intento;
use App\Models\PlantillaDiploma;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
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

        $codigo = $this->generarCodigoUnico();
        $token = Str::random(48);

        $html = $this->renderizarHtml($plantilla, $intento, $codigo, $token);

        $pdf = Pdf::loadHTML($html)->setPaper('letter', $plantilla->orientacion());

        $nombreArchivo = "{$intento->id}-{$codigo}.pdf";
        Storage::disk('privado')->put($nombreArchivo, $pdf->output());

        return Certificado::create([
            'intento_id' => $intento->id,
            'plantilla_id_usada' => $plantilla->id,
            'codigo_unico' => $codigo,
            'pdf_path' => $nombreArchivo,
            'token_publico' => $token,
            'generado_at' => now(),
        ]);
    }

    /**
     * Vuelve a renderizar el PDF de un certificado ya emitido con la
     * plantilla actualmente activa, sobrescribiendo el archivo en el mismo
     * pdf_path. A propósito NO cambia codigo_unico ni token_publico (los
     * enlaces de descarga y de verificación pública ya compartidos/enviados
     * por correo deben seguir funcionando).
     */
    public function regenerarPdf(Certificado $certificado): void
    {
        $intento = $certificado->intento()->with(['participante', 'evaluacion.capacitacion', 'resultado', 'empresaEnMomento'])->firstOrFail();

        $plantilla = $intento->evaluacion->plantillaDiplomaPara($intento->empresa_id_en_momento);

        if (! $plantilla) {
            throw new RuntimeException('No hay ninguna plantilla de diploma activa configurada (ni global ni de la empresa).');
        }

        $html = $this->renderizarHtml($plantilla, $intento, $certificado->codigo_unico, $certificado->token_publico);

        $pdf = Pdf::loadHTML($html)->setPaper('letter', $plantilla->orientacion());

        Storage::disk('privado')->put($certificado->pdf_path, $pdf->output());

        $certificado->update(['plantilla_id_usada' => $plantilla->id]);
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
