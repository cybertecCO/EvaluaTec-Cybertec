<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certificado extends Model
{
    use HasFactory;

    protected $table = 'certificados';

    protected $fillable = [
        'intento_id',
        'plantilla_id_usada',
        'codigo_unico',
        'pdf_path',
        'token_publico',
        'generado_at',
    ];

    protected $casts = [
        'generado_at' => 'datetime',
    ];

    public function intento(): BelongsTo
    {
        return $this->belongsTo(Intento::class);
    }

    public function plantilla(): BelongsTo
    {
        return $this->belongsTo(PlantillaDiploma::class, 'plantilla_id_usada');
    }
}
