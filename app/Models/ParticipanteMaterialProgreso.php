<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParticipanteMaterialProgreso extends Model
{
    protected $table = 'participante_material_progreso';

    protected $fillable = [
        'participante_id',
        'material_id',
        'visto_at',
    ];

    protected $casts = [
        'visto_at' => 'datetime',
    ];

    public function participante(): BelongsTo
    {
        return $this->belongsTo(Participante::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function visto(): bool
    {
        return $this->visto_at !== null;
    }
}
