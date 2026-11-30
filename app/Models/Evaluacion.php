<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Evaluacion extends Model
{
    use HasFactory;

    protected $table = 'evaluaciones';

    protected $fillable = [
        'empresa_id',
        'area_id',
        'nombre',
        'descripcion',
        'categoria',
        'capacitacion_id',
        'banco_id',
        'numero_preguntas_mostradas',
        'porcentaje_aprobacion',
        'intentos_maximos',
        'tiempo_limite_minutos',
        'fecha_inicio',
        'fecha_fin',
        'estado',
        'orden_preguntas_aleatorio',
        'orden_opciones_aleatorio',
        'permite_regresar',
        'mostrar_puntaje',
        'mostrar_respuestas_correctas',
        'plantilla_diploma_id',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'orden_preguntas_aleatorio' => 'boolean',
        'orden_opciones_aleatorio' => 'boolean',
        'permite_regresar' => 'boolean',
        'mostrar_puntaje' => 'boolean',
        'mostrar_respuestas_correctas' => 'boolean',
    ];

    public const ESTADO_BORRADOR = 'borrador';
    public const ESTADO_PUBLICADA = 'publicada';
    public const ESTADO_PAUSADA = 'pausada';
    public const ESTADO_CERRADA = 'cerrada';
    public const ESTADO_ARCHIVADA = 'archivada';

    public const ESTADOS = [
        self::ESTADO_BORRADOR,
        self::ESTADO_PUBLICADA,
        self::ESTADO_PAUSADA,
        self::ESTADO_CERRADA,
        self::ESTADO_ARCHIVADA,
    ];

    public function capacitacion(): BelongsTo
    {
        return $this->belongsTo(Capacitacion::class);
    }

    public function banco(): BelongsTo
    {
        return $this->belongsTo(BancoPreguntas::class, 'banco_id');
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function asignaciones(): HasMany
    {
        return $this->hasMany(EvaluacionParticipante::class);
    }

    /**
     * Ver Capacitacion::scopeVisiblesParaEmpresa: mismo criterio de
     * $filtrarPorArea (false = uso administrativo, sin filtrar; true = uso
     * del participante, restringe según sus áreas propias — puede tener
     * varias). area_id nula en la evaluación = visible a toda la empresa.
     *
     * @param  array<int>|null  $areaIds
     */
    public function scopeVisiblesParaEmpresa($query, int $empresaId, ?array $areaIds = null, bool $filtrarPorArea = false)
    {
        $query = $query->where('estado', self::ESTADO_PUBLICADA)->where('empresa_id', $empresaId);

        if ($filtrarPorArea) {
            $query->where(function ($q) use ($areaIds) {
                $q->whereNull('area_id');

                if ($areaIds) {
                    $q->orWhereIn('area_id', $areaIds);
                }
            });
        }

        return $query;
    }

    /**
     * Firma con $empresaId se conserva por compatibilidad con quienes ya
     * llaman este método (ServicioIntentos, controladores): ahora que una
     * evaluación pertenece a una sola empresa ya no hay sobreescritura por
     * empresa que resolver, así que simplemente devuelve el valor propio.
     */
    public function porcentajeAprobacionPara(?int $empresaId): int
    {
        return $this->porcentaje_aprobacion;
    }

    /**
     * Resuelve qué plantilla de diploma usar, en este orden: la propia de
     * la evaluación → la default de su empresa → la plantilla global de
     * Cybertec (empresa_id null, activa).
     */
    public function plantillaDiplomaPara(?int $empresaId): ?PlantillaDiploma
    {
        if ($this->plantilla_diploma_id) {
            $plantilla = PlantillaDiploma::find($this->plantilla_diploma_id);

            if ($plantilla && $plantilla->activa) {
                return $plantilla;
            }
        }

        $empresa = $this->relationLoaded('empresa') ? $this->empresa : Empresa::find($this->empresa_id);
        $plantillaEmpresa = $empresa?->plantillaDiplomaDefault;

        if ($plantillaEmpresa && $plantillaEmpresa->activa) {
            return $plantillaEmpresa;
        }

        return PlantillaDiploma::whereNull('empresa_id')->where('activa', true)->first();
    }

    public function intentosMaximosPara(?int $empresaId): int
    {
        return $this->intentos_maximos;
    }

    /**
     * Un participante puede intentar esta evaluación si: pertenece a la
     * empresa dueña (y, si está restringida a un área, a esa área), está
     * vigente, y -si la evaluación está ligada a una capacitación- ya
     * completó los videos Y materiales obligatorios de esa capacitación
     * (ver Capacitacion::contenidoObligatorioCompletoPara()).
     */
    public function accesibleParaParticipante(Participante $participante): bool
    {
        if ($this->estado !== self::ESTADO_PUBLICADA) {
            return false;
        }

        if ($this->empresa_id !== $participante->empresa_id) {
            return false;
        }

        // area_id propia = restringida a esa área de la empresa; nula =
        // toda la empresa (comportamiento de siempre). El participante
        // puede pertenecer a varias áreas: basta con que una coincida.
        if ($this->area_id && ! $participante->areas()->where('areas.id', $this->area_id)->exists()) {
            return false;
        }

        if (! $this->estaVigentePara($participante->empresa_id)) {
            return false;
        }

        if ($this->capacitacion_id && $this->relationLoaded('capacitacion') === false) {
            $this->load('capacitacion');
        }

        if ($this->capacitacion && ! $this->capacitacion->contenidoObligatorioCompletoPara($participante)) {
            return false;
        }

        return true;
    }

    /**
     * $empresaId se conserva por compatibilidad con quienes ya llaman este
     * método; ya no hay fechas particulares por empresa, solo las propias
     * de la evaluación.
     */
    public function estaVigentePara(int $empresaId): bool
    {
        $hoy = now()->toDateString();

        if ($this->fecha_inicio && $this->fecha_inicio->toDateString() > $hoy) {
            return false;
        }

        if ($this->fecha_fin && $this->fecha_fin->toDateString() < $hoy) {
            return false;
        }

        return true;
    }
}
