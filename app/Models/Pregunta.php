<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pregunta extends Model
{
    use HasFactory;

    protected $table = 'preguntas';

    protected $fillable = [
        'banco_id',
        'tipo',
        'enunciado',
        'imagen_path',
        'valor',
        'explicacion',
        'categoria',
        'dificultad',
        'estado',
    ];

    public const TIPO_UNICA = 'unica';
    public const TIPO_MULTIPLE = 'multiple';
    public const TIPO_VERDADERO_FALSO = 'verdadero_falso';

    public const TIPOS = [
        self::TIPO_UNICA,
        self::TIPO_MULTIPLE,
        self::TIPO_VERDADERO_FALSO,
    ];

    public const ESTADO_ACTIVA = 'activa';
    public const ESTADO_INACTIVA = 'inactiva';
    public const ESTADO_ARCHIVADA = 'archivada';

    public const ESTADOS = [
        self::ESTADO_ACTIVA,
        self::ESTADO_INACTIVA,
        self::ESTADO_ARCHIVADA,
    ];

    public function banco(): BelongsTo
    {
        return $this->belongsTo(BancoPreguntas::class, 'banco_id');
    }

    public function opciones(): HasMany
    {
        return $this->hasMany(Opcion::class)->orderBy('orden');
    }

    public function opcionesCorrectas(): HasMany
    {
        return $this->opciones()->where('es_correcta', true);
    }

    /**
     * Una pregunta de selección única o verdadero/falso debe tener
     * exactamente una opción correcta; una de selección múltiple debe tener
     * al menos una. Se usa al guardar desde el panel de administración para
     * no dejar bancos de preguntas mal configurados.
     */
    public function tieneConfiguracionValida(): bool
    {
        $correctas = $this->opciones->where('es_correcta', true)->count();

        if (in_array($this->tipo, [self::TIPO_UNICA, self::TIPO_VERDADERO_FALSO], true)) {
            return $correctas === 1;
        }

        return $correctas >= 1;
    }
}
