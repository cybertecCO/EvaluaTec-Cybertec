<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParticipanteHistorial extends Model
{
    public $timestamps = false;

    protected $table = 'participante_historial';

    protected $fillable = [
        'participante_id',
        'campo',
        'valor_anterior',
        'valor_nuevo',
        'empresa_id_en_momento',
        'origen',
        'created_by',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function participante(): BelongsTo
    {
        return $this->belongsTo(Participante::class);
    }
}
