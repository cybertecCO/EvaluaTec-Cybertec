<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistorialCorreo extends Model
{
    use HasFactory;

    protected $table = 'historial_correos';

    protected $fillable = [
        'tipo',
        'intento_id',
        'participante_id',
        'destinatario',
        'estado',
        'intentos_envio',
        'error',
        'enviado_at',
    ];

    protected $casts = [
        'enviado_at' => 'datetime',
    ];

    public const TIPO_APROBACION = 'aprobacion';
    public const TIPO_NO_APROBACION = 'no_aprobacion';
    public const TIPO_OTP = 'otp';
    public const TIPO_OTRO = 'otro';

    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_ENVIADO = 'enviado';
    public const ESTADO_FALLIDO = 'fallido';

    public function intento(): BelongsTo
    {
        return $this->belongsTo(Intento::class);
    }

    public function participante(): BelongsTo
    {
        return $this->belongsTo(Participante::class);
    }

    public function marcarEnviado(): void
    {
        $this->update(['estado' => self::ESTADO_ENVIADO, 'enviado_at' => now()]);
    }

    public function marcarFallido(string $error): void
    {
        $this->update([
            'estado' => self::ESTADO_FALLIDO,
            'error' => $error,
            'intentos_envio' => $this->intentos_envio + 1,
        ]);
    }
}
