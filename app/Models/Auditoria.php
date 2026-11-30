<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Registro de auditoría administrativa. Se escribe explícitamente desde los
 * controladores/servicios mediante Auditoria::registrar() (no vía observers
 * automáticos) para mantener el "qué" y el "por qué" claros en cada acción
 * sensible.
 */
class Auditoria extends Model
{
    public $timestamps = false;

    protected $table = 'auditorias';

    protected $fillable = [
        'actor_type',
        'actor_id',
        'accion',
        'entidad',
        'entidad_id',
        'datos_previos',
        'datos_nuevos',
        'ip',
        'created_at',
    ];

    protected $casts = [
        'datos_previos' => 'array',
        'datos_nuevos' => 'array',
        'created_at' => 'datetime',
    ];

    public static function registrar(
        string $accion,
        string $entidad,
        ?int $entidadId,
        ?array $datosPrevios = null,
        ?array $datosNuevos = null,
    ): self {
        $actor = auth()->user();

        return self::create([
            'actor_type' => $actor ? $actor::class : null,
            'actor_id' => $actor?->getAuthIdentifier(),
            'accion' => $accion,
            'entidad' => $entidad,
            'entidad_id' => $entidadId,
            'datos_previos' => $datosPrevios,
            'datos_nuevos' => $datosNuevos,
            'ip' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
