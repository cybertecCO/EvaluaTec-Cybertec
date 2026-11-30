<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Auditoria;
use App\Models\Empresa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AreaController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Area::class);

        $administrador = $request->user();

        $consulta = Area::query()->with('empresa')->orderBy('nombre');

        if (! $administrador->esGeneral()) {
            $consulta->where('empresa_id', $administrador->empresa_id);
        } elseif ($request->filled('empresa_id')) {
            $consulta->where('empresa_id', $request->integer('empresa_id'));
        }

        $areas = $consulta->paginate(20)->withQueryString();

        $empresas = $administrador->esGeneral() ? Empresa::orderBy('nombre')->get() : collect();

        return view('admin.areas.index', compact('areas', 'empresas'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Area::class);

        $administrador = $request->user();
        $empresas = $administrador->esGeneral() ? Empresa::activas()->orderBy('nombre')->get() : collect();

        return view('admin.areas.create', compact('empresas'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Area::class);

        $datos = $this->validarDatos($request);
        $datos['empresa_id'] = $this->resolverEmpresaId($request, $datos['empresa_id'] ?? null);
        $datos['estado'] = Area::ESTADO_ACTIVA;

        $area = Area::create($datos);

        Auditoria::registrar('crear', 'area', $area->id, null, $area->toArray());

        return redirect()
            ->route('admin.areas.index')
            ->with('exito', 'Área creada correctamente.');
    }

    public function edit(Request $request, Area $area): View
    {
        $this->authorize('update', $area);

        $administrador = $request->user();
        $empresas = $administrador->esGeneral() ? Empresa::activas()->orderBy('nombre')->get() : collect();

        return view('admin.areas.edit', compact('area', 'empresas'));
    }

    public function update(Request $request, Area $area): RedirectResponse
    {
        $this->authorize('update', $area);

        $datos = $this->validarDatos($request, $area->id);
        $datos['empresa_id'] = $this->resolverEmpresaId($request, $datos['empresa_id'] ?? $area->empresa_id);

        $datosPrevios = $area->toArray();
        $area->update($datos);

        Auditoria::registrar('actualizar', 'area', $area->id, $datosPrevios, $area->toArray());

        return redirect()
            ->route('admin.areas.index')
            ->with('exito', 'Área actualizada correctamente.');
    }

    public function alternarEstado(Request $request, Area $area): RedirectResponse
    {
        $this->authorize('update', $area);

        $datosPrevios = $area->toArray();

        $area->update([
            'estado' => $area->estado === Area::ESTADO_ACTIVA
                ? Area::ESTADO_INACTIVA
                : Area::ESTADO_ACTIVA,
        ]);

        Auditoria::registrar('cambiar_estado', 'area', $area->id, $datosPrevios, $area->toArray());

        return redirect()
            ->route('admin.areas.index')
            ->with('exito', 'Estado del área actualizado.');
    }

    /**
     * Elimina el área en firme. No arrastra nada: los participantes que la
     * tenían asignada simplemente pierden esa membresía (cascadeOnDelete en
     * la pivote area_participante, ver esa migración) — nunca se borran
     * participantes, y si tenían otras áreas asignadas las conservan.
     */
    public function destroy(Request $request, Area $area): RedirectResponse
    {
        $this->authorize('delete', $area);

        $datosPrevios = $area->toArray();
        $nombre = $area->nombre;
        $area->delete();

        Auditoria::registrar('eliminar', 'area', $area->id, $datosPrevios, null);

        return redirect()
            ->route('admin.areas.index')
            ->with('exito', "Área \"{$nombre}\" eliminada.");
    }

    private function validarDatos(Request $request, ?int $areaId = null): array
    {
        $administrador = $request->user();
        $empresaId = $administrador->esGeneral() ? $request->integer('empresa_id') : $administrador->empresa_id;

        return $request->validate([
            'nombre' => [
                'required', 'string', 'max:255',
                'unique:areas,nombre,'.($areaId ?? 'NULL').',id,empresa_id,'.$empresaId,
            ],
            'categoria' => ['nullable', 'string', 'max:100'],
            'empresa_id' => [
                $administrador->esGeneral() ? 'required' : 'nullable',
                'integer', 'exists:empresas,id',
            ],
        ]);
    }

    /**
     * Un administrador de empresa nunca puede crear un área para otra
     * empresa distinta de la suya, así el formulario haya sido manipulado
     * (mismo criterio que ParticipanteController::resolverEmpresaId).
     */
    private function resolverEmpresaId(Request $request, ?int $empresaIdSolicitada): int
    {
        $administrador = $request->user();

        if (! $administrador->esGeneral()) {
            return $administrador->empresa_id;
        }

        return $empresaIdSolicitada;
    }
}
