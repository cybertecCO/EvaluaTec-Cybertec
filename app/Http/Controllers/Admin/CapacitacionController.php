<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Auditoria;
use App\Models\Capacitacion;
use App\Models\Empresa;
use App\Services\Imagenes\ServicioMiniaturas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CapacitacionController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Capacitacion::class);

        $administrador = $request->user();

        $consulta = Capacitacion::query()->with(['empresa', 'area']);
        $areas = collect();
        $verMultiplesEmpresas = false;

        if (! $administrador->esGeneral()) {
            $consulta->where('empresa_id', $administrador->empresa_id);
            $areas = Area::where('empresa_id', $administrador->empresa_id)->orderBy('nombre')->get();

            if ($request->filled('area_id')) {
                $consulta->where('area_id', $request->integer('area_id'));
            }
        } elseif ($request->filled('empresa_id')) {
            $consulta->where('empresa_id', $request->integer('empresa_id'));
            $areas = Area::where('empresa_id', $request->integer('empresa_id'))->orderBy('nombre')->get();
        } else {
            // Un general viendo todas las empresas a la vez: dos empresas
            // distintas pueden tener cada una un área llamada igual, así que
            // el nombre del área sola no alcanza para agrupar sin ambigüedad.
            $verMultiplesEmpresas = true;
        }

        // Agrupadas por área (el eje real de organización de toda la
        // plataforma: participantes, evaluaciones y capacitaciones ya se
        // segmentan por área, no por un campo de texto libre como
        // "categoría"; toda capacitación pertenece a una ya creada, no
        // existe "toda la empresa") en vez de paginadas: el conteo típico
        // de capacitaciones por empresa no lo amerita, y agrupar+paginar a
        // la vez cortaría un área a la mitad entre páginas.
        $porArea = $consulta->orderBy('nombre')->get()
            ->groupBy(fn ($c) => $verMultiplesEmpresas ? "{$c->empresa->nombre} — {$c->area->nombre}" : $c->area->nombre)
            ->sortKeys();

        $empresas = $administrador->esGeneral() ? Empresa::orderBy('nombre')->get() : collect();

        return view('admin.capacitaciones.index', compact('porArea', 'areas', 'empresas'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Capacitacion::class);

        $administrador = $request->user();
        $empresas = $administrador->esGeneral() ? Empresa::activas()->with('areas')->orderBy('nombre')->get() : collect();
        $areas = $administrador->esGeneral() ? collect() : Area::activas()->where('empresa_id', $administrador->empresa_id)->orderBy('nombre')->get();

        return view('admin.capacitaciones.create', compact('empresas', 'areas'));
    }

    public function store(Request $request, ServicioMiniaturas $miniaturas): RedirectResponse
    {
        $this->authorize('create', Capacitacion::class);

        $datos = $this->validarDatos($request);
        $datos['empresa_id'] = $this->resolverEmpresaId($request, $datos['empresa_id'] ?? null);
        $this->verificarAreaPerteneceAEmpresa($datos['area_id'], $datos['empresa_id']);

        unset($datos['imagen_portada']);

        if ($request->hasFile('imagen_portada')) {
            $datos['imagen_portada_path'] = $miniaturas->generarMiniatura($request->file('imagen_portada'), 'portadas-capacitaciones');
        }

        $capacitacion = Capacitacion::create($datos + ['estado' => Capacitacion::ESTADO_BORRADOR]);

        Auditoria::registrar('crear', 'capacitacion', $capacitacion->id, null, $capacitacion->toArray());

        return redirect()
            ->route('admin.capacitaciones.edit', $capacitacion)
            ->with('exito', 'Capacitación creada. Ahora agrega videos.');
    }

    public function edit(Request $request, Capacitacion $capacitacion): View
    {
        $this->authorize('view', $capacitacion);

        $administrador = $request->user();
        $capacitacion->load('videos', 'materiales');

        $empresas = $administrador->esGeneral() ? Empresa::activas()->with('areas')->orderBy('nombre')->get() : collect();
        $areas = $administrador->esGeneral() ? collect() : Area::activas()->where('empresa_id', $capacitacion->empresa_id)->orderBy('nombre')->get();
        $puedeEditar = $administrador->can('update', $capacitacion);

        return view('admin.capacitaciones.edit', compact('capacitacion', 'empresas', 'areas', 'puedeEditar'));
    }

    public function update(Request $request, Capacitacion $capacitacion, ServicioMiniaturas $miniaturas): RedirectResponse
    {
        $this->authorize('update', $capacitacion);

        $datosPrevios = $capacitacion->toArray();
        $datos = $this->validarDatos($request);
        $datos['empresa_id'] = $this->resolverEmpresaId($request, $datos['empresa_id'] ?? $capacitacion->empresa_id);
        $this->verificarAreaPerteneceAEmpresa($datos['area_id'], $datos['empresa_id']);

        unset($datos['imagen_portada']);

        if ($request->hasFile('imagen_portada')) {
            if ($capacitacion->imagen_portada_path) {
                Storage::disk('public')->delete($capacitacion->imagen_portada_path);
            }

            $datos['imagen_portada_path'] = $miniaturas->generarMiniatura($request->file('imagen_portada'), 'portadas-capacitaciones');
        }

        $capacitacion->update($datos);

        Auditoria::registrar('actualizar', 'capacitacion', $capacitacion->id, $datosPrevios, $capacitacion->toArray());

        return redirect()
            ->route('admin.capacitaciones.edit', $capacitacion)
            ->with('exito', 'Capacitación actualizada.');
    }

    public function cambiarEstado(Request $request, Capacitacion $capacitacion): RedirectResponse
    {
        $this->authorize('update', $capacitacion);

        $datos = $request->validate([
            'estado' => ['required', 'string', 'in:'.implode(',', Capacitacion::ESTADOS)],
        ]);

        $datosPrevios = $capacitacion->toArray();
        $capacitacion->update(['estado' => $datos['estado']]);

        Auditoria::registrar('cambiar_estado', 'capacitacion', $capacitacion->id, $datosPrevios, $capacitacion->toArray());

        return redirect()
            ->route('admin.capacitaciones.edit', $capacitacion)
            ->with('exito', 'Estado actualizado a: '.$datos['estado']);
    }

    private function validarDatos(Request $request): array
    {
        $administrador = $request->user();

        return $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string'],
            'categoria' => ['nullable', 'string', 'max:100'],
            'instrucciones' => ['nullable', 'string'],
            'empresa_id' => [
                $administrador->esGeneral() ? 'required' : 'nullable',
                'integer', 'exists:empresas,id',
            ],
            // Ya no existe "toda la empresa": toda capacitación pertenece a
            // un área ya creada en el menú de Áreas.
            'area_id' => ['required', 'integer', 'exists:areas,id'],
            'imagen_portada' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]) + [
            // Las capacitaciones ya no tienen fechas de disponibilidad: quedan
            // abiertas mientras estén publicadas. El tiempo límite vive en el
            // plazo de cada evaluación (contado desde que la persona empieza).
            'fecha_inicio' => null,
            'fecha_fin' => null,
        ];
    }

    /**
     * Un administrador de empresa nunca puede crear/mover una capacitación
     * a otra empresa distinta de la suya, así el formulario haya sido
     * manipulado (mismo criterio que ParticipanteController).
     */
    private function resolverEmpresaId(Request $request, ?int $empresaIdSolicitada): int
    {
        $administrador = $request->user();

        if (! $administrador->esGeneral()) {
            return $administrador->empresa_id;
        }

        return $empresaIdSolicitada;
    }

    private function verificarAreaPerteneceAEmpresa(int $areaId, int $empresaId): void
    {
        abort_unless(
            Area::where('id', $areaId)->where('empresa_id', $empresaId)->exists(),
            422,
            'El área seleccionada no pertenece a la empresa de la capacitación.'
        );
    }
}
