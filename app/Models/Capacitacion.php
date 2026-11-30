<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Capacitacion extends Model
{
    use HasFactory;

    protected $table = 'capacitaciones';

    protected $fillable = [
        'empresa_id',
        'area_id',
        'nombre',
        'descripcion',
        'categoria',
        'instrucciones',
        'imagen_portada_path',
        'fecha_inicio',
        'fecha_fin',
        'estado',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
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

    public function videos(): BelongsToMany
    {
        return $this->belongsToMany(Video::class, 'capacitacion_video')
            ->withPivot('orden')
            ->orderBy('capacitacion_video.orden');
    }

    public function materiales(): HasMany
    {
        return $this->hasMany(Material::class)->orderBy('orden');
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function estaVigente(): bool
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

    /**
     * $filtrarPorArea en false (uso desde el panel administrativo, donde no
     * hay un participante concreto) no filtra nada por área: solo por
     * empresa. Con $filtrarPorArea en true (uso desde el portal del
     * participante) sí se restringe: toda capacitación pertenece a un área
     * ya creada (ya no existe "toda la empresa"), así que solo es visible
     * para quien pertenece a alguna de sus áreas (un participante puede
     * tener varias) — uno sin ninguna área asignada no ve ninguna.
     *
     * @param  array<int>|null  $areaIds
     */
    public function scopeVisiblesParaEmpresa($query, int $empresaId, ?array $areaIds = null, bool $filtrarPorArea = false)
    {
        $query = $query->where('estado', self::ESTADO_PUBLICADA)->where('empresa_id', $empresaId);

        if ($filtrarPorArea) {
            $query->whereIn('area_id', $areaIds ?? []);
        }

        return $query;
    }

    /**
     * Si un participante ya vio (y confirmó) todos los videos obligatorios
     * de esta capacitación. Se usa tanto en el panel de capacitaciones
     * (Fase 4) como para habilitar el acceso a evaluaciones asociadas
     * (Fase 6): ver docs/ARQUITECTURA.md, límites de la API de YouTube.
     */
    public function videosObligatoriosCompletosPara(Participante $participante): bool
    {
        $this->loadMissing('videos');

        $progresos = ParticipanteVideoProgreso::where('participante_id', $participante->id)
            ->whereIn('video_id', $this->videos->pluck('id'))
            ->get()
            ->keyBy('video_id');

        return $this->videos
            ->where('obligatorio', true)
            ->every(fn ($video) => ($progresos->get($video->id))?->completado() ?? false);
    }

    /**
     * A diferencia de un video, un material (documento, diapositiva o foto)
     * no tiene "% visto": basta con haberlo abierto o descargado una vez
     * (ver Participante\MaterialController::marcarVisto()).
     */
    public function materialesObligatoriosVistosPara(Participante $participante): bool
    {
        $this->loadMissing('materiales');

        $vistos = ParticipanteMaterialProgreso::where('participante_id', $participante->id)
            ->whereIn('material_id', $this->materiales->pluck('id'))
            ->whereNotNull('visto_at')
            ->pluck('material_id');

        return $this->materiales
            ->where('obligatorio', true)
            ->every(fn ($material) => $vistos->contains($material->id));
    }

    /**
     * Gate real para habilitar la evaluación ligada a esta capacitación (ver
     * Evaluacion::accesibleParaParticipante()): el participante debe haber
     * completado tanto los videos como los materiales obligatorios, no solo
     * los videos.
     */
    public function contenidoObligatorioCompletoPara(Participante $participante): bool
    {
        return $this->videosObligatoriosCompletosPara($participante)
            && $this->materialesObligatoriosVistosPara($participante);
    }
}
