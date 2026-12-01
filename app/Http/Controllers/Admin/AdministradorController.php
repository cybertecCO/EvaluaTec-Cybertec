<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Administrador;
use App\Models\Area;
use App\Models\Auditoria;
use App\Models\Empresa;
use App\Models\Rol;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Gestión de los usuarios del panel administrativo (los tres perfiles:
 * general, empresa y supervisor — ver Rol y AdministradorPolicy).
 *
 * El general gestiona cualquier usuario de cualquier empresa; el súper
 * administrador de una empresa (rol 'empresa') solo gestiona usuarios de
 * SU empresa y solo con rol 'empresa' o 'supervisor' — reforzado aquí (nunca
 * solo en el formulario) en rolesPermitidosPara() y resolverEmpresaId().
 */
class AdministradorController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Administrador::class);

        $administrador = $request->user();

        $consulta = Administrador::query()->with(['rol', 'empresa', 'area'])->orderBy('nombre');

        if (! $administrador->esGeneral()) {
            $consulta->where('empresa_id', $administrador->empresa_id);
        } elseif ($request->filled('empresa_id')) {
            $consulta->where('empresa_id', $request->integer('empresa_id'));
        }

        $usuarios = $consulta->paginate(20)->withQueryString();

        $empresas = $administrador->esGeneral() ? Empresa::orderBy('nombre')->get() : collect();

        return view('admin.administradores.index', compact('usuarios', 'empresas'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Administrador::class);

        $administrador = $request->user();

        return view('admin.administradores.create', [
            'roles' => $this->rolesPermitidosPara($administrador),
            'empresas' => $administrador->esGeneral() ? Empresa::activas()->with('areas')->orderBy('nombre')->get() : collect(),
            'areas' => $administrador->esGeneral() ? collect() : Area::activas()->where('empresa_id', $administrador->empresa_id)->orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Administrador::class);

        $administrador = $request->user();
        $datos = $this->validarDatos($request, $administrador);
        $datos['rol_id'] = $this->resolverRolId($request, $administrador);
        $datos['empresa_id'] = $this->resolverEmpresaId($request, $administrador, $datos['empresa_id'] ?? null);
        $datos['area_id'] = $this->resolverAreaId($datos);
        $datos['estado'] = Administrador::ESTADO_ACTIVO;

        $nuevo = Administrador::create($datos);

        Auditoria::registrar('crear', 'administrador', $nuevo->id, null, $nuevo->toArray());

        return redirect()
            ->route('admin.administradores.index')
            ->with('exito', 'Usuario administrativo creado correctamente.');
    }

    public function edit(Request $request, Administrador $administrador): View
    {
        $this->authorize('update', $administrador);

        $actor = $request->user();

        return view('admin.administradores.edit', [
            'usuario' => $administrador,
            'roles' => $this->rolesPermitidosPara($actor),
            'empresas' => $actor->esGeneral() ? Empresa::activas()->with('areas')->orderBy('nombre')->get() : collect(),
            'areas' => $actor->esGeneral() ? collect() : Area::activas()->where('empresa_id', $actor->empresa_id)->orderBy('nombre')->get(),
        ]);
    }

    public function update(Request $request, Administrador $administrador): RedirectResponse
    {
        $this->authorize('update', $administrador);

        $actor = $request->user();
        $datos = $this->validarDatos($request, $actor, $administrador->id);
        $datos['rol_id'] = $this->resolverRolId($request, $actor);
        $datos['empresa_id'] = $this->resolverEmpresaId($request, $actor, $datos['empresa_id'] ?? $administrador->empresa_id);
        $datos['area_id'] = $this->resolverAreaId($datos);

        if (blank($datos['password'] ?? null)) {
            unset($datos['password']);
        }

        $datosPrevios = $administrador->toArray();
        $administrador->update($datos);

        Auditoria::registrar('actualizar', 'administrador', $administrador->id, $datosPrevios, $administrador->toArray());

        return redirect()
            ->route('admin.administradores.index')
            ->with('exito', 'Usuario administrativo actualizado correctamente.');
    }

    public function alternarEstado(Request $request, Administrador $administrador): RedirectResponse
    {
        $this->authorize('update', $administrador);

        abort_if(
            $administrador->id === $request->user()->id,
            403,
            'No puedes desactivar tu propia cuenta.'
        );

        $datosPrevios = $administrador->toArray();

        $administrador->update([
            'estado' => $administrador->estado === Administrador::ESTADO_ACTIVO
                ? Administrador::ESTADO_INACTIVO
                : Administrador::ESTADO_ACTIVO,
        ]);

        Auditoria::registrar('cambiar_estado', 'administrador', $administrador->id, $datosPrevios, $administrador->toArray());

        return redirect()
            ->route('admin.administradores.index')
            ->with('exito', 'Estado del usuario actualizado.');
    }

    /**
     * Roles que el usuario autenticado puede asignar a otro. El general
     * puede asignar cualquiera; el súper administrador de una empresa solo
     * 'empresa' o 'supervisor' (nunca 'general').
     */
    private function rolesPermitidosPara(Administrador $administrador): Collection
    {
        if ($administrador->esGeneral()) {
            return Rol::orderBy('nombre')->get();
        }

        return Rol::whereIn('nombre', Rol::ROLES_DE_EMPRESA)->orderBy('nombre')->get();
    }

    private function validarDatos(Request $request, Administrador $actor, ?int $administradorId = null): array
    {
        // El perfil general (Super Admin) no pertenece a ninguna empresa: solo los
        // perfiles de empresa y supervisor exigen elegir una.
        $esPerfilGeneral = Rol::whereKey((int) $request->input('rol_id'))->value('nombre') === Rol::GENERAL;

        return $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('administradores', 'email')->ignore($administradorId),
            ],
            'password' => [$administradorId ? 'nullable' : 'required', 'string', 'min:8'],
            // Solo se valida que el rol exista; que el actor pueda asignarlo
            // se decide exclusivamente en resolverRolId() (403, no un simple
            // error de formulario) para no tratar un intento de escalar
            // privilegios como un error de validación cualquiera.
            'rol_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'empresa_id' => [
                $actor->esGeneral() && ! $esPerfilGeneral ? 'required' : 'nullable',
                'integer', 'exists:empresas,id',
            ],
            'area_id' => ['nullable', 'integer', 'exists:areas,id'],
        ], [
            'empresa_id.required' => 'Elige la empresa a la que pertenece este usuario (solo el perfil Super Admin va sin empresa).',
        ]);
    }

    /**
     * El rol enviado ya se validó contra rolesPermitidosPara() en
     * validarDatos(); esto solo lo resuelve a su id de forma explícita para
     * dejar constancia de que nunca se confía en un rol_id "de más" que no
     * esté en esa lista, aunque el formulario haya sido manipulado.
     */
    private function resolverRolId(Request $request, Administrador $actor): int
    {
        $rolesPermitidos = $this->rolesPermitidosPara($actor);
        $rolId = (int) $request->input('rol_id');

        abort_unless($rolesPermitidos->contains('id', $rolId), 403, 'No puedes asignar ese rol.');

        return $rolId;
    }

    /**
     * Un súper administrador de empresa nunca puede asignar a otro usuario a
     * una empresa distinta de la suya, así el formulario haya sido
     * manipulado (mismo patrón que ParticipanteController::resolverEmpresaId).
     */
    private function resolverEmpresaId(Request $request, Administrador $actor, ?int $empresaIdSolicitada): ?int
    {
        if (! $actor->esGeneral()) {
            return $actor->empresa_id;
        }

        // Un Super Admin nunca queda ligado a una empresa (vería solo esa).
        if (Rol::whereKey((int) $request->input('rol_id'))->value('nombre') === Rol::GENERAL) {
            return null;
        }

        return $empresaIdSolicitada;
    }

    /**
     * El área solo tiene sentido para el perfil "Usuario avanzado"/supervisor
     * (nula = todas las áreas de su empresa); para cualquier otro rol se
     * fuerza a null, aunque el formulario haya enviado algo — por ejemplo si
     * se cambió el rol de supervisor a otro sin limpiar el campo.
     */
    private function resolverAreaId(array $datos): ?int
    {
        $rol = Rol::find($datos['rol_id']);

        if ($rol?->nombre !== Rol::SUPERVISOR) {
            return null;
        }

        $this->verificarAreaPerteneceAEmpresa($datos['area_id'] ?? null, $datos['empresa_id']);

        return $datos['area_id'] ?? null;
    }

    private function verificarAreaPerteneceAEmpresa(?int $areaId, ?int $empresaId): void
    {
        if (! $areaId) {
            return;
        }

        if (! $empresaId || ! Area::where('id', $areaId)->where('empresa_id', $empresaId)->exists()) {
            throw ValidationException::withMessages([
                'area_id' => 'El área seleccionada no pertenece a la empresa del usuario.',
            ]);
        }
    }
}
