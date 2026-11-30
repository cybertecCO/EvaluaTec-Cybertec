<?php

namespace App\Policies;

use App\Models\Administrador;
use App\Models\Empresa;

/**
 * Reglas de acceso a empresas:
 * - El administrador general gestiona todas las empresas.
 * - Un administrador de empresa solo puede VER la suya; nunca crear, editar,
 *   archivar ni ver otras, así modifique manualmente el ID en la URL.
 */
class EmpresaPolicy
{
    public function viewAny(Administrador $administrador): bool
    {
        return true; // el listado ya se filtra por empresa en el controlador
    }

    public function view(Administrador $administrador, Empresa $empresa): bool
    {
        return $administrador->esGeneral() || $administrador->perteneceA($empresa->id);
    }

    public function create(Administrador $administrador): bool
    {
        return $administrador->esGeneral();
    }

    public function update(Administrador $administrador, Empresa $empresa): bool
    {
        return $administrador->esGeneral();
    }

    public function delete(Administrador $administrador, Empresa $empresa): bool
    {
        // Eliminación física solo si la empresa nunca tuvo actividad real:
        // sin participantes/resultados (tieneHistorial()), sin usuarios
        // administrativos propios, y sin contenido propio (capacitaciones,
        // evaluaciones, bancos de preguntas o plantillas de diploma, que
        // ahora le pertenecen directamente). Si ya tiene algo de eso, la
        // única vía sigue siendo archivar (EmpresaController::archivar),
        // para no dejar nada huérfano apuntando a una empresa que ya no
        // existe.
        return $administrador->esGeneral()
            && ! $empresa->tieneHistorial()
            && ! $empresa->administradores()->exists()
            && ! $empresa->tieneContenidoPropio();
    }

    public function archivar(Administrador $administrador, Empresa $empresa): bool
    {
        return $administrador->esGeneral();
    }

    /**
     * A diferencia del resto de campos de la empresa (nombre, nit, etc.,
     * exclusivos del general), la configuración de correo también la puede
     * gestionar el propio Administrador de esa empresa: es su cuenta SMTP,
     * no un dato corporativo compartido. Un supervisor nunca puede tocarla.
     */
    public function gestionarCorreo(Administrador $administrador, Empresa $empresa): bool
    {
        return $administrador->esGeneral()
            || ($administrador->esDeEmpresa() && $administrador->perteneceA($empresa->id));
    }
}
