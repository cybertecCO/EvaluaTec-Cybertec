<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParticipanteVideoProgreso extends Model
{
    protected $table = 'participante_video_progreso';

    protected $fillable = [
        'participante_id',
        'video_id',
        'porcentaje_maximo_reportado',
        'confirmado',
        'confirmado_at',
    ];

    protected $casts = [
        'confirmado' => 'boolean',
        'confirmado_at' => 'datetime',
    ];

    public function participante(): BelongsTo
    {
        return $this->belongsTo(Participante::class);
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    /**
     * El video se considera "completado" solo con dos condiciones a la vez:
     * el reproductor reportó al menos el porcentaje mínimo Y el participante
     * confirmó explícitamente haberlo visto. Ninguna de las dos es, por sí
     * sola, prueba de que la persona prestó atención (ver
     * docs/ARQUITECTURA.md, límites de la IFrame Player API de YouTube).
     */
    public function completado(): bool
    {
        return $this->confirmado
            && $this->porcentaje_maximo_reportado >= $this->video->porcentaje_minimo_reproduccion;
    }
}
