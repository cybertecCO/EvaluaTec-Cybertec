<?php

namespace App\Policies;

use App\Models\Administrador;
use App\Models\Area;

/**
 * Mismo criterio que ParticipantePolicy: ver áreas es lo que le corresponde
 * también al perfil Supervisor; crear/editar/desactivar es exclusivo de
 * quien puede gestionar la empresa (general o el súper administrador de esa
 * empresa).
 */
class AreaPolicy
{
    public function viewAny(Administrador $administrador): bool
    {
        return true; // el listado se filtra por empresa en el controlador
    }

    public function view(Administrador $administrador, Area $area): bool
    {
        return $administrador->esGeneral() || $administrador->perteneceA($area->empresa_id);
    }

    public function create(Administrador $administrador): bool
    {
        return $administrador->puedeGestionarSuEmpresa();
    }

    public function update(Administrador $administrador, Area $area): bool
    {
        if (! $administrador->puedeGestionarSuEmpresa()) {
            return false;
        }

        return $administrador->esGeneral() || $administrador->perteneceA($area->empresa_id);
    }

    public function delete(Administrador $administrador, Area $area): bool
    {
        return $this->update($administrador, $area);
    }
}
