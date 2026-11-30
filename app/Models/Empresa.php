<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Empresa extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'empresas';

    protected $fillable = [
        'nombre',
        'nit',
        'direccion',
        'telefono',
        'email_contacto',
        'logo_path',
        'color_primario',
        'color_secundario',
        'estado',
        'porcentaje_aprobacion_default',
        'plantilla_diploma_default_id',
        'smtp_host',
        'smtp_puerto',
        'smtp_usuario',
        'smtp_password',
        'smtp_cifrado',
        'correo_remitente_nombre',
        'correo_remitente_email',
    ];

    /**
     * smtp_password nunca debe aparecer en toArray()/JSON: tanto Auditoria
     * (guarda snapshots antes/después de cada cambio) como cualquier vista
     * que serialice el modelo dejarían la contraseña SMTP en texto plano
     * fuera de la columna cifrada.
     */
    protected $hidden = [
        'smtp_password',
    ];

    protected $casts = [
        'porcentaje_aprobacion_default' => 'integer',
        'smtp_puerto' => 'integer',
        'smtp_password' => 'encrypted',
    ];

    public const ESTADO_ACTIVA = 'activa';
    public const ESTADO_INACTIVA = 'inactiva';
    public const ESTADO_ARCHIVADA = 'archivada';

    public function administradores(): HasMany
    {
        return $this->hasMany(Administrador::class);
    }

    public function participantes(): HasMany
    {
        return $this->hasMany(Participante::class);
    }

    public function areas(): HasMany
    {
        return $this->hasMany(Area::class);
    }

    public function capacitaciones(): HasMany
    {
        return $this->hasMany(Capacitacion::class);
    }

    public function evaluaciones(): HasMany
    {
        return $this->hasMany(Evaluacion::class);
    }

    public function bancosPreguntas(): HasMany
    {
        return $this->hasMany(BancoPreguntas::class);
    }

    public function plantillasDiploma(): HasMany
    {
        return $this->hasMany(PlantillaDiploma::class);
    }

    public function plantillaDiplomaDefault(): BelongsTo
    {
        return $this->belongsTo(PlantillaDiploma::class, 'plantilla_diploma_default_id');
    }

    public function scopeActivas($query)
    {
        return $query->where('estado', self::ESTADO_ACTIVA);
    }

    /**
     * Una empresa con historial (participantes, resultados) nunca debe
     * eliminarse físicamente: solo se archiva o desactiva (ver
     * docs/ARQUITECTURA.md). Se amplía en fases posteriores para incluir
     * intentos/resultados una vez existan esos modelos (Fase 6).
     */
    public function tieneHistorial(): bool
    {
        return $this->participantes()->exists();
    }

    /**
     * Capacitaciones, evaluaciones, bancos de preguntas o plantillas de
     * diploma propias (contenido que ahora pertenece directamente a la
     * empresa, no compartido): si tiene algo de esto, tampoco debe
     * eliminarse físicamente (ver EmpresaPolicy::delete()).
     */
    public function tieneContenidoPropio(): bool
    {
        return $this->capacitaciones()->exists()
            || $this->evaluaciones()->exists()
            || $this->bancosPreguntas()->exists()
            || $this->plantillasDiploma()->exists();
    }

    /**
     * No hay un SMTP global de respaldo: cada empresa envía sus correos
     * (diploma, resultado no aprobado) desde su propia cuenta, así que sin
     * esto configurado sus correos simplemente no salen (ver
     * ServicioCorreoEmpresa).
     */
    public function tieneCorreoConfigurado(): bool
    {
        return filled($this->smtp_host)
            && filled($this->smtp_puerto)
            && filled($this->smtp_usuario)
            && filled($this->smtp_password)
            && filled($this->correo_remitente_email);
    }
}
