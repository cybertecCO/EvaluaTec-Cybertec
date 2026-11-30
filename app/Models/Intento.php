<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Intento extends Model
{
    use HasFactory;

    protected $table = 'intentos';

    protected $fillable = [
        'evaluacion_id',
        'participante_id',
        'empresa_id_en_momento',
        'numero_intento',
        'estado',
        'iniciado_at',
        'entregado_at',
        'ip',
    ];

    protected $casts = [
        'iniciado_at' => 'datetime',
        'entregado_at' => 'datetime',
    ];

    public const ESTADO_INICIADO = 'iniciado';
    public const ESTADO_ENTREGADO = 'entregado';
    public const ESTADO_VENCIDO = 'vencido';

    public const ESTADOS = [
        self::ESTADO_INICIADO,
        self::ESTADO_ENTREGADO,
        self::ESTADO_VENCIDO,
    ];

    public function evaluacion(): BelongsTo
    {
        return $this->belongsTo(Evaluacion::class);
    }

    public function participante(): BelongsTo
    {
        return $this->belongsTo(Participante::class);
    }

    public function empresaEnMomento(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id_en_momento');
    }

    public function preguntas(): HasMany
    {
        return $this->hasMany(IntentoPregunta::class)->orderBy('orden');
    }

    public function resultado(): HasOne
    {
        return $this->hasOne(Resultado::class);
    }

    public function certificado(): HasOne
    {
        return $this->hasOne(Certificado::class);
    }

    public function estaEnCurso(): bool
    {
        return $this->estado === self::ESTADO_INICIADO;
    }

    /**
     * Si la evaluación tiene tiempo límite, indica si ya se agotó desde que
     * se inició este intento. No cambia el estado por sí solo: quien llama
     * decide qué hacer (mostrar aviso, forzar entrega automática).
     */
    public function tiempoAgotado(): bool
    {
        $limite = $this->evaluacion->tiempo_limite_minutos;

        if (! $limite) {
            return false;
        }

        return now()->greaterThan($this->iniciado_at->copy()->addMinutes($limite));
    }

    public function segundosRestantes(): ?int
    {
        $limite = $this->evaluacion->tiempo_limite_minutos;

        if (! $limite) {
            return null;
        }

        return max(0, now()->diffInSeconds($this->iniciado_at->copy()->addMinutes($limite), false));
    }

    public function todasLasPreguntasRespondidas(): bool
    {
        return $this->preguntas->every(fn (IntentoPregunta $p) => $p->respuesta !== null);
    }
}
