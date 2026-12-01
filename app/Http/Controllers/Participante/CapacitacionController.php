<?php

namespace App\Http\Controllers\Participante;

use App\Http\Controllers\Controller;
use App\Models\Capacitacion;
use App\Models\Evaluacion;
use App\Models\ParticipanteMaterialProgreso;
use App\Models\ParticipanteVideoProgreso;
use App\Services\Participante\ServicioAvance;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CapacitacionController extends Controller
{
    public function index(Request $request): View
    {
        $participante = $request->user('participante');
        $areas = $participante->areas()->orderBy('nombre')->get();

        // Toda capacitación pertenece a un área ya creada (ya no existe "toda
        // la empresa"), y un participante puede pertenecer a varias: ve las
        // de cualquiera de ellas, agrupadas por nombre de área. Si no tiene
        // ninguna área asignada, no ve ninguna (se avisa aparte en la vista).
        $capacitaciones = Capacitacion::visiblesParaEmpresa($participante->empresa_id, $areas->pluck('id')->all(), filtrarPorArea: true)
            ->with(['area', 'videos', 'materiales'])
            ->orderBy('nombre')
            ->get()
            ->filter->estaVigente()
            ->values();

        $porArea = $capacitaciones->groupBy(fn ($c) => $c->area->nombre)->sortKeys();

        return view('participante.capacitaciones.index', [
            'porArea' => $porArea,
            'avance' => app(ServicioAvance::class)->deCapacitaciones($participante, $capacitaciones),
            'tieneAreas' => $areas->isNotEmpty(),
        ]);
    }

    public function show(Request $request, Capacitacion $capacitacion): View
    {
        $participante = $request->user('participante');

        $this->autorizarAcceso($participante, $capacitacion);

        $capacitacion->load('videos', 'materiales');

        $progresos = ParticipanteVideoProgreso::where('participante_id', $participante->id)
            ->whereIn('video_id', $capacitacion->videos->pluck('id'))
            ->get()
            ->keyBy('video_id');

        $progresosMateriales = ParticipanteMaterialProgreso::where('participante_id', $participante->id)
            ->whereIn('material_id', $capacitacion->materiales->pluck('id'))
            ->whereNotNull('visto_at')
            ->pluck('material_id');

        $contenidoObligatorioCompleto = $capacitacion->contenidoObligatorioCompletoPara($participante);

        // La evaluación vive en su propio panel ("Mis evaluaciones"), no
        // dentro de esta vista: aquí solo se avisa si hay alguna ligada a
        // esta capacitación y visible para el participante, con un enlace
        // directo a ese panel.
        // Se calcula aunque el contenido aún no esté completo: la vista muestra
        // el botón "Ir a la evaluación" en cuanto el participante termina el
        // último contenido obligatorio, sin recargar la página.
        $tieneEvaluacion = Evaluacion::visiblesParaEmpresa($participante->empresa_id, $this->areaIdsDe($participante), filtrarPorArea: true)
            ->where('capacitacion_id', $capacitacion->id)
            ->exists();

        return view('participante.capacitaciones.show', [
            'capacitacion' => $capacitacion,
            'progresos' => $progresos,
            'materialesVistos' => $progresosMateriales,
            'evaluacionHabilitada' => $contenidoObligatorioCompleto,
            'tieneEvaluacion' => $tieneEvaluacion,
            'avance' => app(ServicioAvance::class)->deCapacitaciones($participante, new EloquentCollection([$capacitacion]))[$capacitacion->id],
        ]);
    }

    private function autorizarAcceso($participante, Capacitacion $capacitacion): void
    {
        $visible = Capacitacion::visiblesParaEmpresa($participante->empresa_id, $this->areaIdsDe($participante), filtrarPorArea: true)
            ->where('id', $capacitacion->id)
            ->exists();

        if (! $visible || ! $capacitacion->estaVigente()) {
            abort(Response::HTTP_FORBIDDEN, 'Esa capacitación no está asignada a ti o ya no está disponible. Si crees que es un error, consulta con tu administrador.');
        }
    }

    private function areaIdsDe($participante): array
    {
        return $participante->areas()->pluck('areas.id')->all();
    }
}
