<?php

namespace App\Http\Controllers\Participante;

use App\Http\Controllers\Controller;
use App\Models\Capacitacion;
use App\Models\Certificado;
use App\Models\Evaluacion;
use App\Models\Intento;
use App\Services\Participante\ServicioAvance;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Panel principal del participante: su avance de un vistazo (capacitaciones,
 * evaluaciones y diplomas), el siguiente paso sugerido y su información.
 *
 * Todo es de solo lectura y usa las mismas reglas de visibilidad que las
 * secciones propias (Capacitacion/Evaluacion::visiblesParaEmpresa con filtro
 * por área, y solo lo vigente), para que los números coincidan con lo que el
 * participante ve al entrar a cada sección.
 */
class PanelController extends Controller
{
    public function __invoke(Request $request): View
    {
        $participante = $request->user('participante')->load('empresa');
        $areaIds = $participante->areas()->pluck('areas.id')->all();

        $capacitaciones = $this->avanceCapacitaciones($participante, $areaIds);
        $evaluaciones = $this->estadoEvaluaciones($participante, $areaIds);

        $certificados = Certificado::whereHas('intento', fn ($q) => $q->where('participante_id', $participante->id))
            ->with('intento.evaluacion')
            ->latest('generado_at')
            ->get();

        // Avance general: promedio del avance de cada capacitación asignada.
        $avanceGeneral = $capacitaciones->isEmpty()
            ? null
            : (int) round($capacitaciones->avg('porcentaje'));

        return view('participante.panel', [
            'participante' => $participante,
            'capacitaciones' => $capacitaciones,
            'evaluaciones' => $evaluaciones,
            'certificados' => $certificados,
            'avanceGeneral' => $avanceGeneral,
            'siguientePaso' => $this->siguientePaso($capacitaciones, $evaluaciones),
            'tieneAreas' => ! empty($areaIds),
        ]);
    }

    /**
     * Avance de cada capacitación vigente (ver ServicioAvance).
     */
    private function avanceCapacitaciones($participante, array $areaIds): Collection
    {
        $capacitaciones = Capacitacion::visiblesParaEmpresa($participante->empresa_id, $areaIds, filtrarPorArea: true)
            ->with(['videos', 'materiales', 'area'])
            ->orderBy('nombre')
            ->get()
            ->filter->estaVigente()
            ->values();

        $avance = app(ServicioAvance::class)->deCapacitaciones($participante, $capacitaciones);

        return $capacitaciones->map(fn (Capacitacion $c) => ['modelo' => $c] + $avance[$c->id]);
    }

    /**
     * Estado de cada evaluación visible: aprobada, disponible (puede
     * presentarla ya), bloqueada (falta la capacitación) o sin intentos.
     */
    private function estadoEvaluaciones($participante, array $areaIds): Collection
    {
        $evaluaciones = Evaluacion::visiblesParaEmpresa($participante->empresa_id, $areaIds, filtrarPorArea: true)
            ->with('capacitacion')
            ->orderBy('nombre')
            ->get()
            ->filter(fn (Evaluacion $e) => $e->estaVigentePara($participante->empresa_id))
            ->values();

        $intentos = Intento::where('participante_id', $participante->id)
            ->whereIn('evaluacion_id', $evaluaciones->pluck('id'))
            ->with('resultado')
            ->get()
            ->groupBy('evaluacion_id');

        return $evaluaciones->map(function (Evaluacion $evaluacion) use ($intentos, $participante) {
            $suyos = $intentos->get($evaluacion->id, collect());
            $usados = $suyos->whereIn('estado', [Intento::ESTADO_ENTREGADO, Intento::ESTADO_VENCIDO])->count();
            $maximo = $evaluacion->intentosMaximosPara($participante->empresa_id);

            $estado = match (true) {
                $suyos->contains(fn ($i) => $i->resultado?->aprobado) => 'aprobada',
                $suyos->contains('estado', Intento::ESTADO_INICIADO) => 'en_curso',
                $usados >= $maximo => 'sin_intentos',
                $evaluacion->plazoVencidoPara($participante) => 'plazo_vencido',
                $evaluacion->capacitacion && ! $evaluacion->capacitacion->contenidoObligatorioCompletoPara($participante) => 'bloqueada',
                default => 'disponible',
            };

            return ['modelo' => $evaluacion, 'estado' => $estado, 'usados' => $usados, 'maximo' => $maximo];
        });
    }

    /**
     * Lo más útil que el participante puede hacer ahora, en este orden:
     * terminar una evaluación en curso, presentar una disponible, seguir
     * una capacitación incompleta. Si no hay nada pendiente, null.
     */
    private function siguientePaso(Collection $capacitaciones, Collection $evaluaciones): ?array
    {
        if ($enCurso = $evaluaciones->firstWhere('estado', 'en_curso')) {
            return [
                'tipo' => 'evaluacion',
                'titulo' => 'Termina tu evaluación',
                'detalle' => $enCurso['modelo']->nombre,
                'accion' => 'Continuar',
                'url' => route('participante.intentos.iniciar', $enCurso['modelo']),
            ];
        }

        if ($disponible = $evaluaciones->firstWhere('estado', 'disponible')) {
            return [
                'tipo' => 'evaluacion',
                'titulo' => 'Tienes una evaluación lista',
                'detalle' => $disponible['modelo']->nombre,
                'accion' => 'Presentar evaluación',
                'url' => route('participante.evaluaciones.index'),
            ];
        }

        if ($pendiente = $capacitaciones->firstWhere('completa', false)) {
            return [
                'tipo' => 'capacitacion',
                'titulo' => 'Continúa tu capacitación',
                'detalle' => $pendiente['modelo']->nombre." · {$pendiente['hechos']} de {$pendiente['total']} contenidos",
                'accion' => 'Continuar',
                'url' => route('participante.capacitaciones.show', $pendiente['modelo']),
            ];
        }

        return null;
    }
}
