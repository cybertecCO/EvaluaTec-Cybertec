<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Capacitacion;
use App\Models\Empresa;
use App\Models\Evaluacion;
use App\Services\Informes\ServicioExportacionInformes;
use App\Services\Informes\ServicioInformes;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Módulo de informes: siempre filtrable principalmente por empresa (y
 * bloqueado a la propia para un administrador de empresa), con indicadores
 * agregados, detalle paginado y exportación por lotes (ver
 * ServicioInformes/ServicioExportacionInformes).
 */
class InformesController extends Controller
{
    public function __construct(
        private readonly ServicioInformes $servicioInformes,
        private readonly ServicioExportacionInformes $servicioExportacion,
    ) {
    }

    public function index(Request $request): View
    {
        $administrador = $request->user();
        $consulta = $this->servicioInformes->construirConsulta($administrador, $request);

        $indicadores = $this->servicioInformes->indicadores($consulta);
        $resultados = (clone $consulta)->paginate(25)->withQueryString();

        $empresaIdParaAreas = $administrador->esGeneral()
            ? $request->integer('empresa_id') ?: null
            : $administrador->empresa_id;

        // Evaluaciones/capacitaciones ahora pertenecen a una sola empresa:
        // el desplegable de filtro nunca debe listar las de otra.
        $evaluacionesQuery = Evaluacion::orderBy('nombre');
        $capacitacionesQuery = Capacitacion::orderBy('nombre');

        if (! $administrador->esGeneral()) {
            $evaluacionesQuery->where('empresa_id', $administrador->empresa_id);
            $capacitacionesQuery->where('empresa_id', $administrador->empresa_id);
        } elseif ($request->filled('empresa_id')) {
            $evaluacionesQuery->where('empresa_id', $request->integer('empresa_id'));
            $capacitacionesQuery->where('empresa_id', $request->integer('empresa_id'));
        }

        return view('admin.informes.index', [
            'indicadores' => $indicadores,
            'resultados' => $resultados,
            'empresas' => $administrador->esGeneral() ? Empresa::orderBy('nombre')->get() : collect(),
            'evaluaciones' => $evaluacionesQuery->get(['id', 'nombre']),
            'capacitaciones' => $capacitacionesQuery->get(['id', 'nombre']),
            'areas' => $empresaIdParaAreas ? Area::where('empresa_id', $empresaIdParaAreas)->orderBy('nombre')->get() : collect(),
        ]);
    }

    public function exportarCsv(Request $request): StreamedResponse
    {
        $consulta = $this->servicioInformes->construirConsulta($request->user(), $request);

        return $this->servicioExportacion->csv($consulta);
    }

    public function exportarExcel(Request $request): StreamedResponse
    {
        $consulta = $this->servicioInformes->construirConsulta($request->user(), $request);

        return $this->servicioExportacion->excel($consulta);
    }

    public function exportarPdf(Request $request): Response
    {
        $administrador = $request->user();
        $consulta = $this->servicioInformes->construirConsulta($administrador, $request);
        $indicadores = $this->servicioInformes->indicadores($consulta);

        return $this->servicioExportacion->pdf($consulta, $indicadores, $this->filtrosLegibles($request));
    }

    public function exportarDiplomas(Request $request): BinaryFileResponse
    {
        $consulta = $this->servicioInformes->construirConsulta($request->user(), $request);

        return $this->servicioExportacion->zipDiplomas($consulta);
    }

    private function filtrosLegibles(Request $request): array
    {
        return array_filter([
            'Empresa' => $request->filled('empresa_id') ? Empresa::find($request->integer('empresa_id'))?->nombre : null,
            'Área' => $request->filled('area_id') ? Area::find($request->integer('area_id'))?->nombre : null,
            'Evaluación' => $request->filled('evaluacion_id') ? Evaluacion::find($request->integer('evaluacion_id'))?->nombre : null,
            'Capacitación' => $request->filled('capacitacion_id') ? Capacitacion::find($request->integer('capacitacion_id'))?->nombre : null,
            'Estado' => $request->filled('aprobado') ? ($request->input('aprobado') === '1' ? 'Aprobados' : 'No aprobados') : null,
            'Desde' => $request->input('fecha_desde'),
            'Hasta' => $request->input('fecha_hasta'),
        ]);
    }
}
