<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Copia congelada de una pregunta en el momento en que se generó un
 * intento. Deliberadamente nunca vuelve a consultar el modelo Pregunta para
 * calificar, de modo que editar o borrar una pregunta después no altera
 * resultados históricos (ver docs/MODELO-DE-DATOS.md).
 */
class IntentoPregunta extends Model
{
    use HasFactory;

    protected $table = 'intento_preguntas';

    protected $fillable = [
        'intento_id',
        'pregunta_id',
        'tipo_congelado',
        'pregunta_texto_congelado',
        'valor_congelado',
        'opciones_congeladas',
        'orden',
    ];

    protected $casts = [
        'opciones_congeladas' => 'array',
    ];

    public function intento(): BelongsTo
    {
        return $this->belongsTo(Intento::class);
    }

    public function preguntaOriginal(): BelongsTo
    {
        return $this->belongsTo(Pregunta::class, 'pregunta_id');
    }

    public function respuesta(): HasOne
    {
        return $this->hasOne(RespuestaParticipante::class);
    }

    public function idsOpcionesCorrectas(): array
    {
        return collect($this->opciones_congeladas)
            ->where('es_correcta', true)
            ->pluck('id')
            ->all();
    }
}
