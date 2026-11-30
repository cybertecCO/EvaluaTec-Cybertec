<?php

namespace App\Policies;

use App\Models\Administrador;
use App\Models\Participante;

/**
 * Ver participantes (y sus resultados) es lo que le corresponde también al
 * perfil Supervisor; crear/editar/desactivar es exclusivo de quien puede
 * gestionar la empresa (general o el súper administrador de esa empresa).
 */
class ParticipantePolicy
{
    public function viewAny(Administrador $administrador): bool
    {
        return true; // el listado se filtra por empresa en el controlador
    }

    public function view(Administrador $administrador, Participante $participante): bool
    {
        return $administrador->esGeneral() || $administrador->perteneceA($participante->empresa_id);
    }

    public function create(Administrador $administrador): bool
    {
        // Un administrador de empresa solo puede registrar participantes de
        // su propia empresa; el formulario ya fuerza esa empresa. Un
        // supervisor nunca puede crear participantes.
        return $administrador->puedeGestionarSuEmpresa();
    }

    public function update(Administrador $administrador, Participante $participante): bool
    {
        if (! $administrador->puedeGestionarSuEmpresa()) {
            return false;
        }

        return $administrador->esGeneral() || $administrador->perteneceA($participante->empresa_id);
    }

    public function importar(Administrador $administrador): bool
    {
        return $administrador->puedeGestionarSuEmpresa();
    }
}
