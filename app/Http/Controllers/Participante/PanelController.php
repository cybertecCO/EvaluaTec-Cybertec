<?php

namespace App\Http\Controllers\Participante;

use App\Http\Controllers\Controller;
use App\Models\Capacitacion;
use App\Models\Certificado;
use App\Models\Evaluacion;
use App\Models\Intento;
use App\Models\ParticipanteMaterialProgreso;
use App\Models\ParticipanteVideoProgreso;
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
     * Avance de cada capacitación vigente: cuántos contenidos obligatorios
     * (videos confirmados con el % mínimo + materiales abiertos) ya completó.
     * Se consulta el progreso de una sola vez para todas (sin N+1).
     */
    private function avanceCapacitaciones($participante, array $areaIds): Collection
    {
        $capacitaciones = Capacitacion::visiblesParaEmpresa($participante->empresa_id, $areaIds, filtrarPorArea: true)
            ->with(['videos', 'materiales', 'area'])
            ->orderBy('nombre')
            ->get()
            ->filter->estaVigente()
            ->values();

        $progresoVideos = ParticipanteVideoProgreso::where('participante_id', $participante->id)
            ->whereIn('video_id', $capacitaciones->flatMap->videos->pluck('id'))
            ->get()
            ->keyBy('video_id');

        $materialesVistos = ParticipanteMaterialProgreso::where('participante_id', $participante->id)
            ->whereIn('material_id', $capacitaciones->flatMap->materiales->pluck('id'))
            ->whereNotNull('visto_at')
            ->pluck('material_id');

        return $capacitaciones->map(function (Capacitacion $capacitacion) use ($progresoVideos, $materialesVistos) {
            $videos = $capacitacion->videos->where('obligatorio', true);
            $materiales = $capacitacion->materiales->where('obligatorio', true);

            $videosHechos = $videos->filter(function ($video) use ($progresoVideos) {
                $progreso = $progresoVideos->get($video->id);

                return $progreso
                    && $progreso->confirmado
                    && $progreso->porcentaje_maximo_reportado >= $video->porcentaje_minimo_reproduccion;
            })->count();
            $materialesHechos = $materiales->filter(fn ($m) => $materialesVistos->contains($m->id))->count();

            $total = $videos->count() + $materiales->count();
            $hechos = $videosHechos + $materialesHechos;

            return [
                'modelo' => $capacitacion,
                'total' => $total,
                'hechos' => $hechos,
                // Sin contenido obligatorio no hay nada pendiente: cuenta como completa.
                'porcentaje' => $total > 0 ? (int) round($hechos / $total * 100) : 100,
                'completa' => $hechos >= $total,
            ];
        });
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
