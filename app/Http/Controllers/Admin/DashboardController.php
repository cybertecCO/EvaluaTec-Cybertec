<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Capacitacion;
use App\Models\Certificado;
use App\Models\Empresa;
use App\Models\Evaluacion;
use App\Models\Participante;
use App\Models\Resultado;
use App\Services\Admin\ServicioDashboard;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $administrador = $request->user();
        $esGeneral = $administrador->esGeneral();
        $empresaId = $administrador->empresa_id;

        $totalEmpresas = $esGeneral ? Empresa::activas()->count() : 1;

        $participantesQuery = Participante::where('estado', Participante::ESTADO_ACTIVO);
        if (! $esGeneral) {
            $participantesQuery->where('empresa_id', $empresaId);
        }
        $totalParticipantes = $participantesQuery->count();

        // El certificado se vincula a la empresa que tenía el participante al
        // momento del intento (empresa_id_en_momento), no a su empresa actual
        // (que puede haber cambiado — ver Intento::empresaEnMomento()).
        $certificadosQuery = Certificado::query();
        if (! $esGeneral) {
            $certificadosQuery->whereHas('intento', fn ($q) => $q->where('empresa_id_en_momento', $empresaId));
        }
        $totalDiplomas = $certificadosQuery->count();

        $capacitacionesQuery = Capacitacion::query();
        if (! $esGeneral) {
            $capacitacionesQuery->where('empresa_id', $empresaId);
        }
        $totalCapacitaciones = $capacitacionesQuery->count();

        $areasQuery = Area::activas();
        if (! $esGeneral) {
            $areasQuery->where('empresa_id', $empresaId);
        }
        $totalAreas = $areasQuery->count();

        $evaluacionesQuery = Evaluacion::where('estado', Evaluacion::ESTADO_PUBLICADA);
        if (! $esGeneral) {
            $evaluacionesQuery->where('empresa_id', $empresaId);
        }
        $totalEvaluaciones = $evaluacionesQuery->count();

        $resultadosQuery = Resultado::whereHas('intento', function ($q) use ($esGeneral, $empresaId) {
            if (! $esGeneral) {
                $q->where('empresa_id_en_momento', $empresaId);
            }
        });
        $totalResultados = (clone $resultadosQuery)->count();
        $totalAprobados = (clone $resultadosQuery)->where('aprobado', true)->count();
        $porcentajeAprobados = $totalResultados > 0 ? (int) round($totalAprobados / $totalResultados * 100) : 0;

        $ultimosDiplomas = Certificado::with(['intento.participante', 'intento.evaluacion'])
            ->when(! $esGeneral, fn ($q) => $q->whereHas('intento', fn ($iq) => $iq->where('empresa_id_en_momento', $empresaId)))
            ->latest('generado_at')
            ->limit(5)
            ->get();

        // El dashboard nunca mezcla cifras de distintas empresas en un solo
        // total: para el administrador de una empresa, todo lo de arriba ya
        // viene filtrado a la suya; para el general, además se arma esta
        // tabla con cada empresa por separado (mismo criterio, fila por
        // fila) en vez de un único acumulado global.
        $resumenPorEmpresa = $esGeneral ? $this->resumenPorEmpresa() : collect();

        // "Requiere atención" y embudo de participantes (ver ServicioDashboard):
        // también limitados a la empresa del administrador si no es el general.
        $servicio = new ServicioDashboard($administrador);
        $alertas = $servicio->alertas();
        $embudo = $servicio->embudo();

        return view('admin.dashboard', compact(
            'alertas',
            'embudo',
            'esGeneral',
            'totalEmpresas',
            'totalParticipantes',
            'totalDiplomas',
            'totalCapacitaciones',
            'totalAreas',
            'totalEvaluaciones',
            'totalResultados',
            'totalAprobados',
            'porcentajeAprobados',
            'ultimosDiplomas',
            'resumenPorEmpresa',
        ));
    }

    private function resumenPorEmpresa()
    {
        return Empresa::activas()->orderBy('nombre')->get()->map(function (Empresa $empresa) {
            $resultadosEmpresa = Resultado::whereHas('intento', fn ($q) => $q->where('empresa_id_en_momento', $empresa->id));
            $totalResultados = (clone $resultadosEmpresa)->count();
            $totalAprobados = (clone $resultadosEmpresa)->where('aprobado', true)->count();

            return [
                'empresa' => $empresa,
                'participantes' => Participante::where('empresa_id', $empresa->id)->where('estado', Participante::ESTADO_ACTIVO)->count(),
                'areas' => Area::where('empresa_id', $empresa->id)->activas()->count(),
                'capacitaciones' => Capacitacion::where('empresa_id', $empresa->id)->count(),
                'evaluaciones' => Evaluacion::where('estado', Evaluacion::ESTADO_PUBLICADA)
                    ->where('empresa_id', $empresa->id)->count(),
                'diplomas' => Certificado::whereHas('intento', fn ($q) => $q->where('empresa_id_en_momento', $empresa->id))->count(),
                'porcentaje_aprobacion' => $totalResultados > 0 ? (int) round($totalAprobados / $totalResultados * 100) : null,
            ];
        });
    }
}
