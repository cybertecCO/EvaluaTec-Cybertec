<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BancoPreguntas extends Model
{
    use HasFactory;

    protected $table = 'bancos_preguntas';

    protected $fillable = [
        'nombre',
        'empresa_id',
        'capacitacion_id',
        'estado',
    ];

    public const ESTADO_ACTIVO = 'activo';
    public const ESTADO_ARCHIVADO = 'archivado';

    public const ESTADOS = [
        self::ESTADO_ACTIVO,
        self::ESTADO_ARCHIVADO,
    ];

    public function capacitacion(): BelongsTo
    {
        return $this->belongsTo(Capacitacion::class);
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function preguntas(): HasMany
    {
        return $this->hasMany(Pregunta::class, 'banco_id');
    }

    public function preguntasActivas(): HasMany
    {
        return $this->preguntas()->where('estado', Pregunta::ESTADO_ACTIVA);
    }
}
