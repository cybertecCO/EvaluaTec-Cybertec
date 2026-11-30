<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * El participante es "autenticable" (guard 'participante') con usuario
 * (numero_documento) y contraseña, vía Auth::attempt() en
 * Participante\AuthController.
 */
class Participante extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'participantes';

    protected $fillable = [
        'nombre_completo',
        'tipo_documento',
        'numero_documento',
        'email',
        'password',
        'empresa_id',
        'cargo',
        'dependencia',
        'estado',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'password' => 'hashed',
    ];

    public const ESTADO_ACTIVO = 'activo';
    public const ESTADO_INACTIVO = 'inactivo';

    public const TIPOS_DOCUMENTO = ['CC', 'CE', 'PA', 'TI', 'NIT'];

    protected static function booted(): void
    {
        // Si no se asigna una contraseña explícita (alta individual o
        // importación masiva), la contraseña inicial es el número de
        // documento; se recomienda que el participante la cambie luego.
        static::creating(function (Participante $participante) {
            if (blank($participante->password)) {
                $participante->password = $participante->numero_documento;
            }
        });
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function areas(): BelongsToMany
    {
        return $this->belongsToMany(Area::class, 'area_participante');
    }

    public function historial(): HasMany
    {
        return $this->hasMany(ParticipanteHistorial::class)->latest('created_at');
    }

    public function codigosAutenticacion(): HasMany
    {
        return $this->hasMany(CodigoAutenticacion::class);
    }

    public function solicitudesActualizacion(): HasMany
    {
        return $this->hasMany(SolicitudActualizacion::class);
    }

    public function estaActivo(): bool
    {
        return $this->estado === self::ESTADO_ACTIVO;
    }

    /**
     * Correo parcialmente oculto para mostrar en pantallas no
     * administrativas (búsqueda del participante, ver docs/ARQUITECTURA.md).
     */
    public function emailOculto(): string
    {
        [$usuario, $dominio] = array_pad(explode('@', $this->email, 2), 2, '');

        if ($usuario === '') {
            return '***';
        }

        $visible = mb_substr($usuario, 0, 1);

        return $visible.str_repeat('*', max(mb_strlen($usuario) - 1, 3)).'@'.$dominio;
    }

    /**
     * Solo los últimos dígitos del documento, para pantallas no
     * administrativas.
     */
    public function documentoOculto(): string
    {
        $ultimos = mb_substr($this->numero_documento, -4);

        return str_repeat('*', max(mb_strlen($this->numero_documento) - 4, 3)).$ultimos;
    }
}
