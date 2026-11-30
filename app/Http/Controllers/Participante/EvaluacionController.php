<?php

namespace App\Http\Controllers\Participante;

use App\Http\Controllers\Controller;
use App\Models\Evaluacion;
use App\Models\Intento;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EvaluacionController extends Controller
{
    public function index(Request $request): View
    {
        $participante = $request->user('participante');
        $areaIds = $participante->areas()->pluck('areas.id')->all();

        $evaluaciones = Evaluacion::visiblesParaEmpresa($participante->empresa_id, $areaIds, filtrarPorArea: true)
            ->with(['capacitacion', 'area'])
            ->orderBy('nombre')
            ->get()
            ->filter(fn (Evaluacion $e) => $e->estaVigentePara($participante->empresa_id));

        $intentosPorEvaluacion = Intento::where('participante_id', $participante->id)
            ->whereIn('evaluacion_id', $evaluaciones->pluck('id'))
            ->with(['resultado', 'certificado'])
            ->get()
            ->groupBy('evaluacion_id');

        // A diferencia de Capacitacion, area_id en Evaluacion sigue siendo
        // opcional: nula = visible a toda la empresa ("Generales"), propia =
        // restringida a esa área (el participante puede tener varias). Se
        // agrupan por cada área propia y aparte las generales de la empresa.
        $porArea = $evaluaciones->whereNotNull('area_id')->groupBy(fn (Evaluacion $e) => $e->area->nombre)->sortKeys();
        $generales = $evaluaciones->whereNull('area_id')->values();

        return view('participante.evaluaciones.index', [
            'porArea' => $porArea,
            'generales' => $generales,
            'intentosPorEvaluacion' => $intentosPorEvaluacion,
        ]);
    }
}
