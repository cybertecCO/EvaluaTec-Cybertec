<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Video extends Model
{
    use HasFactory;

    protected $table = 'videos';

    protected $fillable = [
        'titulo',
        'descripcion',
        'youtube_url',
        'youtube_video_id',
        'obligatorio',
        'porcentaje_minimo_reproduccion',
    ];

    protected $casts = [
        'obligatorio' => 'boolean',
        'porcentaje_minimo_reproduccion' => 'integer',
    ];

    public function capacitaciones(): BelongsToMany
    {
        return $this->belongsToMany(Capacitacion::class, 'capacitacion_video')->withPivot('orden');
    }

    public function progresos(): HasMany
    {
        return $this->hasMany(ParticipanteVideoProgreso::class);
    }

    /**
     * Extrae el ID de video de YouTube de las formas de URL más comunes:
     * watch?v=, youtu.be/, embed/, shorts/.
     */
    public static function extraerIdDeUrl(string $url): ?string
    {
        $patrones = [
            '/(?:v=|\/embed\/|\/shorts\/|youtu\.be\/)([A-Za-z0-9_-]{11})/',
        ];

        foreach ($patrones as $patron) {
            if (preg_match($patron, $url, $coincidencias)) {
                return $coincidencias[1];
            }
        }

        return null;
    }
}
