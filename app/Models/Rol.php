<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Roles del panel administrativo: 'general' (súper administrador de
 * Cybertec, todas las empresas), 'empresa' (súper administrador de UNA
 * empresa: gestiona sus participantes y usuarios) y 'supervisor' (solo
 * lectura dentro de una empresa: consulta resultados, sin poder modificar
 * nada). Ver Administrador::esGeneral()/esDeEmpresa()/esSupervisor().
 */
class Rol extends Model
{
    use HasFactory;

    protected $table = 'roles';

    protected $fillable = ['nombre', 'descripcion'];

    public const GENERAL = 'general';
    public const EMPRESA = 'empresa';
    public const SUPERVISOR = 'supervisor';

    public const ROLES_DE_EMPRESA = [self::EMPRESA, self::SUPERVISOR];

    /**
     * Nombre tal como se muestra en la interfaz para un slug de rol (el
     * slug interno en `nombre` no cambia). Ver Administrador::rolVisible()
     * para la variante por instancia.
     */
    public static function nombreVisible(?string $slug): string
    {
        return match ($slug) {
            self::GENERAL => 'Super Admin',
            self::EMPRESA => 'Administrador',
            self::SUPERVISOR => 'Usuario avanzado',
            default => $slug ?? '—',
        };
    }

    public function permisos(): BelongsToMany
    {
        return $this->belongsToMany(Permiso::class, 'rol_permiso');
    }

    public function administradores(): HasMany
    {
        return $this->hasMany(Administrador::class);
    }
}
