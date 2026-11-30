<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Resultado extends Model
{
    use HasFactory;

    protected $table = 'resultados';

    protected $fillable = [
        'intento_id',
        'preguntas_totales',
        'correctas',
        'incorrectas',
        'puntaje',
        'porcentaje',
        'aprobado',
        'duracion_segundos',
    ];

    protected $casts = [
        'aprobado' => 'boolean',
        'porcentaje' => 'decimal:2',
    ];

    public function intento(): BelongsTo
    {
        return $this->belongsTo(Intento::class);
    }
}
