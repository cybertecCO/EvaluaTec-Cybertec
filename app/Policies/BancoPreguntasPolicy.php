<?php

namespace App\Policies;

use App\Models\Administrador;
use App\Models\BancoPreguntas;

/**
 * Cada banco de preguntas pertenece a una empresa: su administrador (rol
 * empresa) gestiona los suyos por completo; un usuario avanzado
 * (supervisor) solo puede verlos, nunca editarlos ni crearlos.
 */
class BancoPreguntasPolicy
{
    public function viewAny(Administrador $administrador): bool
    {
        return true; // el listado se filtra por empresa en el controlador
    }

    public function view(Administrador $administrador, BancoPreguntas $banco): bool
    {
        return $administrador->esGeneral() || $administrador->perteneceA($banco->empresa_id);
    }

    public function create(Administrador $administrador): bool
    {
        return $administrador->puedeGestionarSuEmpresa();
    }

    public function update(Administrador $administrador, BancoPreguntas $banco): bool
    {
        if (! $administrador->puedeGestionarSuEmpresa()) {
            return false;
        }

        return $administrador->esGeneral() || $administrador->perteneceA($banco->empresa_id);
    }
}
