<?php

namespace App\Policies;

use App\Models\Administrador;
use App\Models\PlantillaDiploma;

/**
 * Cada plantilla de diploma pertenece a una empresa (empresa_id), salvo la
 * plantilla global de Cybertec (empresa_id nulo), que sigue siendo
 * exclusiva del administrador general — sirve de respaldo para cualquier
 * empresa que no tenga la suya propia. El controlador nunca deja que un
 * administrador de empresa guarde empresa_id nulo (resolverEmpresaId()
 * fuerza siempre su propia empresa), así que en la práctica esta policy es
 * la única barrera para que alguien intente editar la global manipulando la
 * URL.
 */
class PlantillaDiplomaPolicy
{
    public function viewAny(Administrador $administrador): bool
    {
        return true;
    }

    public function view(Administrador $administrador, PlantillaDiploma $plantilla): bool
    {
        if (! $plantilla->empresa_id) {
            return true; // la global es visible para cualquiera, como respaldo de referencia
        }

        return $administrador->esGeneral() || $administrador->perteneceA($plantilla->empresa_id);
    }

    public function create(Administrador $administrador): bool
    {
        return $administrador->puedeGestionarSuEmpresa();
    }

    public function update(Administrador $administrador, PlantillaDiploma $plantilla): bool
    {
        if (! $plantilla->empresa_id) {
            return $administrador->esGeneral();
        }

        if (! $administrador->puedeGestionarSuEmpresa()) {
            return false;
        }

        return $administrador->esGeneral() || $administrador->perteneceA($plantilla->empresa_id);
    }
}
