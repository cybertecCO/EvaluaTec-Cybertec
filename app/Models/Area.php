<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Área (departamento) de una empresa: catálogo propio de cada empresa,
 * categorizable, usado para segmentar participantes y para restringir
 * capacitaciones/evaluaciones (y por lo tanto diplomas e informes) a un
 * área concreta en vez de a toda la empresa (ver Capacitacion::empresas(),
 * Evaluacion::empresas() y sus columnas pivote area_id).
 */
class Area extends Model
{
    use HasFactory;

    protected $table = 'areas';

    protected $fillable = [
        'empresa_id',
        'nombre',
        'categoria',
        'estado',
    ];

    public const ESTADO_ACTIVA = 'activa';
    public const ESTADO_INACTIVA = 'inactiva';

    public const ESTADOS = [
        self::ESTADO_ACTIVA,
        self::ESTADO_INACTIVA,
    ];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function participantes(): BelongsToMany
    {
        return $this->belongsToMany(Participante::class, 'area_participante');
    }

    public function scopeActivas($query)
    {
        return $query->where('estado', self::ESTADO_ACTIVA);
    }
}
