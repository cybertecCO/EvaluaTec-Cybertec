<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolicitudActualizacion extends Model
{
    protected $table = 'solicitudes_actualizacion';

    protected $fillable = [
        'participante_id',
        'tipo',
        'detalle',
        'estado',
        'atendido_por',
        'resuelto_at',
    ];

    protected $casts = [
        'resuelto_at' => 'datetime',
    ];

    public const TIPO_CORREO_NO_ACCESIBLE = 'correo_no_accesible';
    public const TIPO_DATO_INCORRECTO = 'dato_incorrecto';

    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_ATENDIDA = 'atendida';
    public const ESTADO_RECHAZADA = 'rechazada';

    public function participante(): BelongsTo
    {
        return $this->belongsTo(Participante::class);
    }

    public function atendidoPor(): BelongsTo
    {
        return $this->belongsTo(Administrador::class, 'atendido_por');
    }
}
