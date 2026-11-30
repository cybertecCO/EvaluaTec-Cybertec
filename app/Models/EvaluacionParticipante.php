<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluacionParticipante extends Model
{
    use HasFactory;

    protected $table = 'evaluacion_participante';

    protected $fillable = [
        'evaluacion_id',
        'participante_id',
        'area_id',
        'cargo',
        'dependencia',
        'obligatorio',
    ];

    protected $casts = [
        'obligatorio' => 'boolean',
    ];

    public function evaluacion(): BelongsTo
    {
        return $this->belongsTo(Evaluacion::class);
    }

    public function participante(): BelongsTo
    {
        return $this->belongsTo(Participante::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * Indica si esta asignación (directa o por segmento) aplica al
     * participante dado.
     */
    public function aplicaA(Participante $participante): bool
    {
        if ($this->participante_id) {
            return $this->participante_id === $participante->id;
        }

        if ($this->area_id && ! $participante->areas()->where('areas.id', $this->area_id)->exists()) {
            return false;
        }

        if ($this->cargo && $this->cargo !== $participante->cargo) {
            return false;
        }

        if ($this->dependencia && $this->dependencia !== $participante->dependencia) {
            return false;
        }

        // Una asignación por segmento sin ningún criterio no debería existir,
        // pero por seguridad no se interpreta como "aplica a todos".
        return $this->area_id || $this->cargo || $this->dependencia;
    }
}
