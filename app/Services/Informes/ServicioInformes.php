<?php

namespace App\Services\Informes;

use App\Models\Administrador;
use App\Models\Resultado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Construye la consulta filtrada de resultados para el módulo de informes
 * (Fase 8) y calcula sus indicadores agregados. El filtro principal es la
 * empresa: un administrador de empresa siempre queda restringido a la
 * suya, nunca solo por la interfaz (ver docs/ARQUITECTURA.md).
 */
class ServicioInformes
{
    public function construirConsulta(Administrador $administrador, Request $request): Builder
    {
        $consulta = Resultado::query()
            ->with([
                'intento.participante',
                'intento.evaluacion.capacitacion',
                'intento.empresaEnMomento',
            ])
            ->whereHas('intento', function (Builder $q) use ($administrador, $request) {
                if (! $administrador->esGeneral()) {
                    $q->where('empresa_id_en_momento', $administrador->empresa_id);
                } elseif ($request->filled('empresa_id')) {
                    $q->where('empresa_id_en_momento', $request->integer('empresa_id'));
                }

                if ($request->filled('evaluacion_id')) {
                    $q->where('evaluacion_id', $request->integer('evaluacion_id'));
                }

                if ($request->filled('area_id')) {
                    $areaId = $request->integer('area_id');
                    $q->whereHas('participante.areas', fn ($qa) => $qa->where('areas.id', $areaId));
                }

                if ($request->filled('capacitacion_id')) {
                    $q->whereHas('evaluacion', fn ($qe) => $qe->where('capacitacion_id', $request->integer('capacitacion_id')));
                }

                if ($request->filled('fecha_desde')) {
                    $q->whereDate('entregado_at', '>=', $request->date('fecha_desde'));
                }

                if ($request->filled('fecha_hasta')) {
                    $q->whereDate('entregado_at', '<=', $request->date('fecha_hasta'));
                }
            });

        if ($request->filled('aprobado')) {
            $consulta->where('aprobado', $request->input('aprobado') === '1');
        }

        return $consulta->latest('resultados.id');
    }

    /**
     * @return array{total: int, aprobados: int, no_aprobados: int, porcentaje_promedio: float, participantes_unicos: int}
     */
    public function indicadores(Builder $consulta): array
    {
        // Clona para no consumir/alterar la consulta que el llamador vaya a
        // paginar o exportar después.
        $base = clone $consulta;

        $total = $base->count();
        $aprobados = (clone $consulta)->where('aprobado', true)->count();

        $participantesUnicos = (clone $consulta)
            ->join('intentos', 'intentos.id', '=', 'resultados.intento_id')
            ->distinct('intentos.participante_id')
            ->count('intentos.participante_id');

        $promedio = (clone $consulta)->avg('porcentaje');

        return [
            'total' => $total,
            'aprobados' => $aprobados,
            'no_aprobados' => $total - $aprobados,
            'porcentaje_promedio' => $promedio ? round((float) $promedio, 2) : 0.0,
            'participantes_unicos' => $participantesUnicos,
        ];
    }
}
