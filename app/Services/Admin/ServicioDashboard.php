<?php

namespace App\Services\Admin;

use App\Models\Administrador;
use App\Models\Capacitacion;
use App\Models\Empresa;
use App\Models\Evaluacion;
use App\Models\HistorialCorreo;
use App\Models\Intento;
use App\Models\Participante;
use App\Models\ParticipanteMaterialProgreso;
use App\Models\ParticipanteVideoProgreso;
use Illuminate\Support\Collection;

/**
 * Datos del Dashboard administrativo que responden "¿qué tengo que hacer?":
 * las alertas de "Requiere atención" y el embudo de participantes.
 *
 * Todo se limita a la empresa del administrador salvo para el general (mismo
 * criterio de aislamiento que el resto del panel: un administrador de empresa
 * o supervisor nunca ve cifras de otra empresa).
 */
class ServicioDashboard
{
    public function __construct(private readonly Administrador $administrador)
    {
    }

    private function esGeneral(): bool
    {
        return $this->administrador->esGeneral();
    }

    private function empresaId(): ?int
    {
        return $this->esGeneral() ? null : $this->administrador->empresa_id;
    }

    /** Empresas que cuentan: activas y, si no es general, solo la suya. */
    private function idsEmpresas(): Collection
    {
        return Empresa::where('estado', Empresa::ESTADO_ACTIVA)
            ->when(! $this->esGeneral(), fn ($q) => $q->where('id', $this->empresaId()))
            ->pluck('id');
    }

    // =====================================================================
    // 1. Requiere atención
    // =====================================================================

    /**
     * Cada alerta: clave, título, número, descripción, enlace para resolverla,
     * gravedad (critica / alta / media) y, si aplica, un detalle corto (máx. 5).
     *
     * @return array<int, array<string, mixed>>
     */
    public function alertas(): array
    {
        return [
            $this->participantesSinArea(),
            $this->empresasSinCorreo(),
            $this->correosFallidos(),
            $this->intentosAgotados(),
            $this->proximosCierres(),
        ];
    }

    /** Participantes activos sin ninguna área: no ven capacitaciones en su portal. */
    private function participantesSinArea(): array
    {
        $consulta = Participante::where('estado', Participante::ESTADO_ACTIVO)
            ->whereIn('empresa_id', $this->idsEmpresas())
            ->whereDoesntHave('areas');

        return [
            'clave' => 'sin_area',
            'titulo' => 'Participantes sin área',
            'numero' => $consulta->count(),
            'descripcion' => 'No ven ninguna capacitación hasta que se les asigne un área.',
            'enlace' => route('admin.participantes.index', ['sin_area' => 1]),
            'accion' => 'Asignar áreas',
            'gravedad' => 'alta',
            'detalle' => [],
        ];
    }

    /** Empresas activas sin SMTP: sus diplomas y avisos no se envían. */
    private function empresasSinCorreo(): array
    {
        $empresas = Empresa::whereIn('id', $this->idsEmpresas())->orderBy('nombre')->get()
            ->reject->tieneCorreoConfigurado()
            ->values();

        $puedeGestionar = $empresas->isNotEmpty() && $this->administrador->can('gestionarCorreo', $empresas->first());

        return [
            'clave' => 'sin_correo',
            'titulo' => $this->esGeneral() ? 'Empresas sin correo configurado' : 'Tu empresa no tiene correo configurado',
            'numero' => $empresas->count(),
            'descripcion' => 'Sin una cuenta SMTP propia, los diplomas y avisos de resultado no salen.',
            'enlace' => $puedeGestionar ? route('admin.empresas.correo.edit', $empresas->first()) : null,
            'accion' => 'Configurar correo',
            'gravedad' => 'critica',
            'detalle' => $empresas->take(5)->map(fn (Empresa $e) => [
                'texto' => $e->nombre,
                'enlace' => $this->administrador->can('gestionarCorreo', $e) ? route('admin.empresas.correo.edit', $e) : null,
            ])->all(),
        ];
    }

    /**
     * Correos de resultado (diploma o no aprobado) cuyo último intento de envío
     * falló y que nunca llegaron a enviarse después.
     */
    private function correosFallidos(): array
    {
        $consulta = HistorialCorreo::where('estado', HistorialCorreo::ESTADO_FALLIDO)
            ->whereIn('tipo', [HistorialCorreo::TIPO_APROBACION, HistorialCorreo::TIPO_NO_APROBACION])
            ->whereHas('participante', fn ($q) => $q->whereIn('empresa_id', $this->idsEmpresas()))
            ->whereNotExists(function ($q) {
                $q->selectRaw('1')->from('historial_correos as enviados')
                    ->whereColumn('enviados.intento_id', 'historial_correos.intento_id')
                    ->whereColumn('enviados.tipo', 'historial_correos.tipo')
                    ->where('enviados.estado', HistorialCorreo::ESTADO_ENVIADO);
            });

        $numero = (clone $consulta)->distinct('intento_id')->count('intento_id');
        $ultimo = (clone $consulta)->latest('updated_at')->first();

        return [
            'clave' => 'correos_fallidos',
            'titulo' => 'Correos que no se pudieron enviar',
            'numero' => $numero,
            'descripcion' => $ultimo?->error
                ? 'Último error: '.str($ultimo->error)->limit(110)
                : 'Diplomas o avisos de resultado que no llegaron a su destinatario.',
            'enlace' => $this->esGeneral() ? route('admin.empresas.index') : (
                $this->administrador->empresa && $this->administrador->can('gestionarCorreo', $this->administrador->empresa)
                    ? route('admin.empresas.correo.edit', $this->administrador->empresa) : null
            ),
            'accion' => 'Revisar configuración de correo',
            'gravedad' => 'critica',
            'detalle' => [],
        ];
    }

    /**
     * Personas que usaron todos sus intentos de una evaluación sin aprobarla:
     * solo un administrador puede darles otra oportunidad (subiendo los
     * intentos máximos de la evaluación).
     */
    private function intentosAgotados(): array
    {
        $porPersona = Intento::query()
            ->whereIn('intentos.estado', [Intento::ESTADO_ENTREGADO, Intento::ESTADO_VENCIDO])
            ->whereIn('intentos.empresa_id_en_momento', $this->idsEmpresas())
            ->join('evaluaciones', 'evaluaciones.id', '=', 'intentos.evaluacion_id')
            ->leftJoin('resultados', 'resultados.intento_id', '=', 'intentos.id')
            ->groupBy('intentos.participante_id', 'intentos.evaluacion_id', 'evaluaciones.intentos_maximos')
            ->havingRaw('COUNT(intentos.id) >= evaluaciones.intentos_maximos')
            ->havingRaw('COALESCE(SUM(resultados.aprobado), 0) = 0')
            ->select('intentos.participante_id', 'intentos.evaluacion_id')
            ->get();

        $participantes = Participante::whereIn('id', $porPersona->pluck('participante_id'))->pluck('nombre_completo', 'id');
        $evaluaciones = Evaluacion::whereIn('id', $porPersona->pluck('evaluacion_id'))->get()->keyBy('id');

        return [
            'clave' => 'intentos_agotados',
            'titulo' => 'Agotaron sus intentos sin aprobar',
            'numero' => $porPersona->count(),
            'descripcion' => 'Para darles otra oportunidad, sube los intentos máximos de la evaluación.',
            'enlace' => route('admin.informes.index', ['aprobado' => 0]),
            'accion' => 'Ver resultados',
            'gravedad' => 'media',
            'detalle' => $porPersona->take(5)->map(fn ($fila) => [
                'texto' => ($participantes[$fila->participante_id] ?? 'Participante').' · '.($evaluaciones[$fila->evaluacion_id]?->nombre ?? 'Evaluación'),
                'enlace' => isset($evaluaciones[$fila->evaluacion_id]) && $this->administrador->can('update', $evaluaciones[$fila->evaluacion_id])
                    ? route('admin.evaluaciones.edit', $evaluaciones[$fila->evaluacion_id]) : null,
            ])->all(),
        ];
    }

    /** Evaluaciones y capacitaciones publicadas que cierran en los próximos 7 días. */
    private function proximosCierres(): array
    {
        $hoy = now()->toDateString();
        $limite = now()->addDays(7)->toDateString();
        $ids = $this->idsEmpresas();

        $evaluaciones = Evaluacion::where('estado', Evaluacion::ESTADO_PUBLICADA)
            ->whereIn('empresa_id', $ids)->whereBetween('fecha_fin', [$hoy, $limite])->orderBy('fecha_fin')->get();
        $capacitaciones = Capacitacion::where('estado', Capacitacion::ESTADO_PUBLICADA)
            ->whereIn('empresa_id', $ids)->whereBetween('fecha_fin', [$hoy, $limite])->orderBy('fecha_fin')->get();

        $detalle = $evaluaciones->map(fn ($e) => [
            'texto' => 'Evaluación · '.$e->nombre.' · cierra '.$this->cuando($e->fecha_fin),
            'enlace' => route('admin.evaluaciones.edit', $e),
            'fecha' => $e->fecha_fin,
        ])->concat($capacitaciones->map(fn ($c) => [
            'texto' => 'Capacitación · '.$c->nombre.' · cierra '.$this->cuando($c->fecha_fin),
            'enlace' => route('admin.capacitaciones.edit', $c),
            'fecha' => $c->fecha_fin,
        ]))->sortBy('fecha')->take(5)->values()->all();

        return [
            'clave' => 'cierres',
            'titulo' => 'Cierran en los próximos 7 días',
            'numero' => $evaluaciones->count() + $capacitaciones->count(),
            'descripcion' => 'Después de su fecha de fin, los participantes ya no pueden verlas ni presentarlas.',
            'enlace' => null,
            'accion' => null,
            'gravedad' => 'media',
            'detalle' => $detalle,
        ];
    }

    private function cuando($fecha): string
    {
        $dias = (int) now()->startOfDay()->diffInDays($fecha->copy()->startOfDay(), false);

        return match (true) {
            $dias <= 0 => 'hoy',
            $dias === 1 => 'mañana',
            default => "en {$dias} días",
        };
    }

    // =====================================================================
    // 2. Embudo de participantes
    // =====================================================================

    /**
     * Cinco etapas sobre los mismos participantes "asignados" (porcentajes
     * respecto a ellos). Empezaron y Completaron van anidadas (el camino de la
     * capacitación); Presentaron y Aprobaron se miden sobre todos los asignados
     * porque una evaluación puede no exigir capacitación:
     *   1. Asignados: participantes activos con al menos una capacitación
     *      publicada y vigente en alguna de sus áreas.
     *   2. Empezaron: ya vieron algo (algún video con avance o material abierto)
     *      de esas capacitaciones.
     *   3. Completaron el contenido obligatorio de al menos una de ellas.
     *   4. Presentaron al menos una evaluación (intento entregado o vencido).
     *   5. Aprobaron al menos una evaluación.
     *
     * Se calcula con pocas consultas en bloque (no una por participante).
     *
     * @return array<int, array{clave:string, titulo:string, numero:int}>
     */
    public function embudo(): array
    {
        $idsEmpresas = $this->idsEmpresas();

        $capacitaciones = Capacitacion::where('estado', Capacitacion::ESTADO_PUBLICADA)
            ->whereIn('empresa_id', $idsEmpresas)
            ->with(['videos', 'materiales'])
            ->get()
            ->filter->estaVigente()
            ->values();

        $participantes = Participante::where('estado', Participante::ESTADO_ACTIVO)
            ->whereIn('empresa_id', $idsEmpresas)
            ->with('areas:areas.id')
            ->get(['id', 'empresa_id']);

        // Capacitaciones de cada participante (misma regla que su portal: empresa + área).
        $porEmpresaArea = $capacitaciones->groupBy(fn ($c) => $c->empresa_id.'-'.$c->area_id);
        $asignadas = $participantes->mapWithKeys(fn ($p) => [
            $p->id => $p->areas->flatMap(fn ($a) => $porEmpresaArea->get($p->empresa_id.'-'.$a->id, collect()))->unique('id')->values(),
        ])->filter->isNotEmpty();

        $idsAsignados = $asignadas->keys();

        $videosIds = $capacitaciones->flatMap->videos->pluck('id')->unique();
        $materialesIds = $capacitaciones->flatMap->materiales->pluck('id')->unique();

        $progresoVideos = ParticipanteVideoProgreso::whereIn('participante_id', $idsAsignados)
            ->whereIn('video_id', $videosIds)
            ->get(['participante_id', 'video_id', 'porcentaje_maximo_reportado', 'confirmado'])
            ->groupBy('participante_id');
        $materialesVistos = ParticipanteMaterialProgreso::whereIn('participante_id', $idsAsignados)
            ->whereIn('material_id', $materialesIds)
            ->whereNotNull('visto_at')
            ->get(['participante_id', 'material_id'])
            ->groupBy('participante_id');

        $empezaron = $idsAsignados->filter(fn ($id) => ($progresoVideos->get($id)?->contains(fn ($p) => $p->porcentaje_maximo_reportado > 0 || $p->confirmado))
            || $materialesVistos->has($id));

        $completaron = $empezaron->filter(function ($id) use ($asignadas, $progresoVideos, $materialesVistos) {
            $videos = $progresoVideos->get($id, collect())->keyBy('video_id');
            $materiales = $materialesVistos->get($id, collect())->pluck('material_id');

            return $asignadas[$id]->contains(function (Capacitacion $c) use ($videos, $materiales) {
                $videosOk = $c->videos->where('obligatorio', true)->every(function ($v) use ($videos) {
                    $p = $videos->get($v->id);

                    return $p && $p->confirmado && $p->porcentaje_maximo_reportado >= $v->porcentaje_minimo_reproduccion;
                });
                $materialesOk = $c->materiales->where('obligatorio', true)->every(fn ($m) => $materiales->contains($m->id));

                return $videosOk && $materialesOk;
            });
        });

        // "Presentaron" se mide sobre todos los asignados, no solo sobre quienes
        // completaron el contenido: una evaluación no siempre está ligada a una
        // capacitación (capacitacion_id es opcional), y exigirlo dejaba fuera a
        // quien aprobó una evaluación independiente (el embudo decía "0 aprobaron"
        // mientras el mismo Dashboard mostraba diplomas emitidos).
        $intentos = Intento::whereIn('participante_id', $idsAsignados)
            ->whereIn('estado', [Intento::ESTADO_ENTREGADO, Intento::ESTADO_VENCIDO])
            ->with('resultado:id,intento_id,aprobado')
            ->get(['id', 'participante_id', 'estado'])
            ->groupBy('participante_id');

        $presentaron = $idsAsignados->filter(fn ($id) => $intentos->has($id));
        $aprobaron = $presentaron->filter(fn ($id) => $intentos[$id]->contains(fn ($i) => $i->resultado?->aprobado));

        return [
            ['clave' => 'asignados', 'titulo' => 'Asignados', 'ayuda' => 'Tienen al menos una capacitación disponible', 'numero' => $idsAsignados->count()],
            ['clave' => 'empezaron', 'titulo' => 'Empezaron', 'ayuda' => 'Vieron algún video o material', 'numero' => $empezaron->count()],
            ['clave' => 'completaron', 'titulo' => 'Completaron el contenido', 'ayuda' => 'Terminaron lo obligatorio de una capacitación', 'numero' => $completaron->count()],
            ['clave' => 'presentaron', 'titulo' => 'Presentaron evaluación', 'ayuda' => 'Entregaron al menos un intento', 'numero' => $presentaron->count()],
            ['clave' => 'aprobaron', 'titulo' => 'Aprobaron', 'ayuda' => 'Obtuvieron al menos un diploma', 'numero' => $aprobaron->count()],
        ];
    }
}
