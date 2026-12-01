<?php

namespace App\Services\Informes;

use App\Models\Resultado;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

/**
 * Exportaciones "por lotes" del módulo de informes (Fase 8): Excel y CSV con
 * el detalle de resultados que cumple el filtro activo, PDF con el resumen
 * de indicadores, y un ZIP con los diplomas ya generados de los intentos
 * aprobados del filtro. Todo se genera con librerías puras PHP
 * (PhpSpreadsheet, Dompdf, ZipArchive de la extensión zip) — nada de
 * herramientas externas que Plesk no permitiría instalar.
 */
class ServicioExportacionInformes
{
    /** Diplomas por ZIP: se generan al momento, así que se limita la cantidad. */
    private const MAX_DIPLOMAS_ZIP = 150;

    private const ENCABEZADOS = [
        'Participante', 'Documento', 'Empresa', 'Evaluación', 'Capacitación',
        'Intento #', 'Correctas', 'Total preguntas', 'Porcentaje', 'Aprobado', 'Fecha de entrega',
    ];

    public function csv(Builder $consulta): StreamedResponse
    {
        return response()->streamDownload(function () use ($consulta) {
            $salida = fopen('php://output', 'w');
            // BOM UTF-8 para que Excel en Windows no dañe las tildes.
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, self::ENCABEZADOS);

            $consulta->chunk(200, function ($resultados) use ($salida) {
                foreach ($resultados as $resultado) {
                    fputcsv($salida, $this->fila($resultado));
                }
            });

            fclose($salida);
        }, 'informe-evalua-tec-'.now()->format('Y-m-d-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function excel(Builder $consulta): StreamedResponse
    {
        $hoja = new Spreadsheet();
        $activa = $hoja->getActiveSheet();
        $activa->setTitle('Resultados');
        $activa->fromArray(self::ENCABEZADOS, null, 'A1');

        $fila = 2;
        $consulta->chunk(200, function ($resultados) use ($activa, &$fila) {
            foreach ($resultados as $resultado) {
                $activa->fromArray($this->fila($resultado), null, "A{$fila}");
                $fila++;
            }
        });

        foreach (range('A', 'K') as $columna) {
            $activa->getColumnDimension($columna)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($hoja) {
            (new Xlsx($hoja))->save('php://output');
        }, 'informe-evalua-tec-'.now()->format('Y-m-d-His').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function pdf(Builder $consulta, array $indicadores, array $filtrosLegibles): HttpResponse
    {
        // El resumen en PDF no pretende sustituir el detalle completo (ese
        // va en Excel/CSV): limita las filas para mantener el PDF liviano,
        // acorde a los límites de memoria típicos de un hosting compartido.
        $filas = $consulta->limit(500)->get();

        $html = view('admin.informes.pdf', [
            'indicadores' => $indicadores,
            'filtros' => $filtrosLegibles,
            'resultados' => $filas,
            'limitado' => $indicadores['total'] > 500,
        ])->render();

        return Pdf::loadHTML($html)->setPaper('a4', 'landscape')
            ->download('informe-evalua-tec-'.now()->format('Y-m-d-His').'.pdf');
    }

    public function zipDiplomas(Builder $consulta): BinaryFileResponse
    {
        $certificados = (clone $consulta)
            ->where('aprobado', true)
            ->with('intento.certificado', 'intento.participante')
            ->get()
            ->map(fn (Resultado $r) => $r->intento->certificado)
            ->filter();

        abort_if($certificados->isEmpty(), 404, 'No hay diplomas emitidos para los filtros seleccionados.');

        // Los diplomas ya no se guardan: se generan aquí al momento (cada uno
        // tarda ~1 s). Se pone un tope para no dejar la petición colgada.
        abort_if($certificados->count() > self::MAX_DIPLOMAS_ZIP, 422,
            'Son '.$certificados->count().' diplomas; filtra por evaluación o por fechas para descargar como máximo '.self::MAX_DIPLOMAS_ZIP.' a la vez.');
        @set_time_limit(600);
        $servicioCertificados = app(\App\Services\Certificados\ServicioCertificados::class);

        $rutaTemporal = storage_path('app/private/temp/diplomas-'.Str::random(12).'.zip');

        if (! is_dir(dirname($rutaTemporal))) {
            mkdir(dirname($rutaTemporal), 0755, true);
        }

        $zip = new ZipArchive();
        $zip->open($rutaTemporal, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        foreach ($certificados as $certificado) {
            $participante = $certificado->intento->participante;
            $nombreEnZip = Str::slug($participante->nombre_completo).'-'.$certificado->codigo_unico.'.pdf';
            $zip->addFromString($nombreEnZip, $servicioCertificados->pdfPara($certificado));
        }

        $zip->close();

        return response()
            ->download($rutaTemporal, 'diplomas-evalua-tec-'.now()->format('Y-m-d-His').'.zip')
            ->deleteFileAfterSend(true);
    }

    private function fila(Resultado $resultado): array
    {
        $intento = $resultado->intento;

        return [
            $intento->participante->nombre_completo,
            $intento->participante->numero_documento,
            $intento->empresaEnMomento->nombre,
            $intento->evaluacion->nombre,
            $intento->evaluacion->capacitacion?->nombre ?? '',
            $intento->numero_intento,
            $resultado->correctas,
            $resultado->preguntas_totales,
            (float) $resultado->porcentaje,
            $resultado->aprobado ? 'Sí' : 'No',
            optional($intento->entregado_at)->format('d/m/Y H:i'),
        ];
    }
}
