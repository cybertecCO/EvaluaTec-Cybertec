<?php

namespace App\Policies;

use App\Models\Administrador;
use App\Models\Evaluacion;

/**
 * Igual que CapacitacionPolicy: cada evaluación pertenece a una empresa, su
 * administrador (rol empresa) la gestiona por completo, un usuario
 * avanzado (supervisor) solo puede verla.
 */
class EvaluacionPolicy
{
    public function viewAny(Administrador $administrador): bool
    {
        return true;
    }

    public function view(Administrador $administrador, Evaluacion $evaluacion): bool
    {
        return $administrador->esGeneral() || $administrador->perteneceA($evaluacion->empresa_id);
    }

    public function create(Administrador $administrador): bool
    {
        return $administrador->puedeGestionarSuEmpresa();
    }

    public function update(Administrador $administrador, Evaluacion $evaluacion): bool
    {
        if (! $administrador->puedeGestionarSuEmpresa()) {
            return false;
        }

        return $administrador->esGeneral() || $administrador->perteneceA($evaluacion->empresa_id);
    }
}
