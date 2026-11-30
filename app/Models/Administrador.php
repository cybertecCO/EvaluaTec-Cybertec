<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Usuario autenticable del panel administrativo. Tres perfiles posibles
 * (ver app/Models/Rol.php y docs/ARQUITECTURA.md); el slug interno del rol
 * no cambia, pero se muestran con estos nombres en la interfaz:
 * - "Super Admin" (rol 'general', empresa_id = null): ve y gestiona todas
 *   las empresas y su contenido, sin restricción.
 * - "Administrador" (rol 'empresa', empresa_id fijo): gestiona TODO lo de
 *   su propia empresa (participantes, áreas, capacitaciones, banco de
 *   preguntas, evaluaciones, plantillas de diploma, informes, usuarios de
 *   su empresa) — crea, edita y elimina, pero nunca ve ni toca otra
 *   empresa.
 * - "Usuario avanzado" (rol 'supervisor', empresa_id fijo): ve todo lo de
 *   su propia empresa (los mismos módulos que un Administrador) y puede
 *   generar/exportar informes, pero nunca crea, edita ni elimina nada
 *   (reforzado en policies, nunca solo en la interfaz).
 *
 * El cuarto perfil mencionado en los requerimientos de negocio — el
 * trabajador que solo ve sus cursos disponibles — no es un Administrador:
 * es el modelo Participante, autenticado con un guard aparte ('participante',
 * usuario y contraseña, ver Participante\AuthController).
 */
class Administrador extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'administradores';

    protected $fillable = [
        'nombre',
        'email',
        'password',
        'rol_id',
        'empresa_id',
        'area_id',
        'estado',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
        'ultimo_acceso_at' => 'datetime',
    ];

    public const ESTADO_ACTIVO = 'activo';
    public const ESTADO_INACTIVO = 'inactivo';

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class);
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    /**
     * Solo tiene sentido para el perfil "Usuario avanzado"/supervisor; nula
     * = todas las áreas de su empresa. Por ahora es puramente informativa:
     * no restringe qué puede ver o gestionar (eso sigue dependiendo solo de
     * su rol y su empresa).
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function esGeneral(): bool
    {
        return $this->rol?->nombre === Rol::GENERAL;
    }

    public function esDeEmpresa(): bool
    {
        return $this->rol?->nombre === Rol::EMPRESA;
    }

    public function esSupervisor(): bool
    {
        return $this->rol?->nombre === Rol::SUPERVISOR;
    }

    /**
     * Nombre del rol tal como se muestra en la interfaz (distinto del slug
     * interno en `roles.nombre`, que no cambia). Ver el docblock de esta
     * clase para el detalle de cada perfil.
     */
    public function rolVisible(): string
    {
        return match (true) {
            $this->esGeneral() => 'Super Admin',
            $this->esDeEmpresa() => 'Administrador',
            $this->esSupervisor() => 'Usuario avanzado',
            default => $this->rol?->nombre ?? '—',
        };
    }

    /**
     * Súper administrador de su propia empresa: puede crear/editar/desactivar
     * participantes y otros usuarios administrativos de su empresa. Un
     * supervisor NUNCA cae aquí, así se llame igual "administrador de
     * empresa" en el lenguaje de negocio.
     */
    public function puedeGestionarSuEmpresa(): bool
    {
        return $this->esGeneral() || $this->esDeEmpresa();
    }

    public function perteneceA(int $empresaId): bool
    {
        return $this->empresa_id === $empresaId;
    }

    public function estaActivo(): bool
    {
        return $this->estado === self::ESTADO_ACTIVO;
    }
}
