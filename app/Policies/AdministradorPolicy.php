<?php

namespace App\Policies;

use App\Models\Administrador;

/**
 * Gestión de usuarios administrativos (los tres perfiles del panel: general,
 * empresa y supervisor — ver app/Models/Rol.php).
 *
 * - El general gestiona cualquier usuario, de cualquier empresa y con
 *   cualquier rol.
 * - El súper administrador de una empresa (rol 'empresa') gestiona SOLO los
 *   usuarios de su propia empresa, y solo con rol 'empresa' o 'supervisor'
 *   (nunca puede crear o ascender a alguien a 'general', ni tocar usuarios
 *   de otra empresa aunque manipule el formulario — reforzado también en
 *   AdministradorController::rolesPermitidosPara()).
 * - El supervisor (usuario avanzado) no gestiona usuarios, pero sí puede
 *   consultar (viewAny/view) los de su propia empresa — nunca crear,
 *   editar ni ver los de otra.
 */
class AdministradorPolicy
{
    public function viewAny(Administrador $administrador): bool
    {
        return $administrador->puedeGestionarSuEmpresa() || $administrador->esSupervisor();
    }

    public function view(Administrador $administrador, Administrador $objetivo): bool
    {
        if ($administrador->esGeneral()) {
            return true;
        }

        return $objetivo->empresa_id !== null && $administrador->perteneceA($objetivo->empresa_id);
    }

    public function create(Administrador $administrador): bool
    {
        return $administrador->puedeGestionarSuEmpresa();
    }

    public function update(Administrador $administrador, Administrador $objetivo): bool
    {
        return $this->puedeGestionar($administrador, $objetivo);
    }

    private function puedeGestionar(Administrador $administrador, Administrador $objetivo): bool
    {
        if (! $administrador->puedeGestionarSuEmpresa()) {
            return false;
        }

        if ($administrador->esGeneral()) {
            return true;
        }

        // Súper administrador de empresa: solo usuarios de su propia
        // empresa, y nunca sobre un administrador general.
        return $objetivo->empresa_id !== null
            && $administrador->perteneceA($objetivo->empresa_id)
            && ! $objetivo->esGeneral();
    }
}
