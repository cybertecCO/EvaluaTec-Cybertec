<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RespuestaParticipante extends Model
{
    use HasFactory;

    protected $table = 'respuestas_participante';

    protected $fillable = [
        'intento_id',
        'intento_pregunta_id',
        'opcion_seleccionada_id',
        'opciones_seleccionadas',
        'es_correcta',
    ];

    protected $casts = [
        'opciones_seleccionadas' => 'array',
        'es_correcta' => 'boolean',
    ];

    public function intento(): BelongsTo
    {
        return $this->belongsTo(Intento::class);
    }

    public function intentoPregunta(): BelongsTo
    {
        return $this->belongsTo(IntentoPregunta::class);
    }

    /**
     * Ids seleccionados por el participante, sin importar si la pregunta es
     * de una o varias respuestas.
     */
    public function idsSeleccionados(): array
    {
        if ($this->opciones_seleccionadas) {
            return $this->opciones_seleccionadas;
        }

        return $this->opcion_seleccionada_id ? [$this->opcion_seleccionada_id] : [];
    }
}
