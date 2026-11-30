<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CodigoAutenticacion extends Model
{
    protected $table = 'codigos_autenticacion';

    protected $fillable = [
        'participante_id',
        'codigo_hash',
        'canal',
        'estado',
        'intentos',
        'expira_at',
        'ip',
        'user_agent',
    ];

    protected $casts = [
        'expira_at' => 'datetime',
    ];

    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_USADO = 'usado';
    public const ESTADO_EXPIRADO = 'expirado';

    public function participante(): BelongsTo
    {
        return $this->belongsTo(Participante::class);
    }

    public function estaVigente(): bool
    {
        return $this->estado === self::ESTADO_PENDIENTE && $this->expira_at->isFuture();
    }
}
