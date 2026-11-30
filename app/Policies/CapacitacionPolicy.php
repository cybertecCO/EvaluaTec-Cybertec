<?php

namespace App\Policies;

use App\Models\Administrador;
use App\Models\Capacitacion;

/**
 * Cada capacitación pertenece a una empresa: su administrador (rol empresa)
 * la gestiona por completo; un usuario avanzado (supervisor) solo puede
 * verla, nunca crearla ni editarla.
 */
class CapacitacionPolicy
{
    public function viewAny(Administrador $administrador): bool
    {
        return true;
    }

    public function view(Administrador $administrador, Capacitacion $capacitacion): bool
    {
        return $administrador->esGeneral() || $administrador->perteneceA($capacitacion->empresa_id);
    }

    public function create(Administrador $administrador): bool
    {
        return $administrador->puedeGestionarSuEmpresa();
    }

    public function update(Administrador $administrador, Capacitacion $capacitacion): bool
    {
        if (! $administrador->puedeGestionarSuEmpresa()) {
            return false;
        }

        return $administrador->esGeneral() || $administrador->perteneceA($capacitacion->empresa_id);
    }
}
