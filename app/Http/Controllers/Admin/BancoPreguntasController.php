<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\BancoPreguntas;
use App\Models\Capacitacion;
use App\Models\Empresa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BancoPreguntasController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', BancoPreguntas::class);

        $administrador = $request->user();

        $consulta = BancoPreguntas::with('empresa')->withCount('preguntas')->latest('id');

        if (! $administrador->esGeneral()) {
            $consulta->where('empresa_id', $administrador->empresa_id);
        } elseif ($request->filled('empresa_id')) {
            $consulta->where('empresa_id', $request->integer('empresa_id'));
        }

        $bancos = $consulta->paginate(20)->withQueryString();

        $empresas = $administrador->esGeneral() ? Empresa::orderBy('nombre')->get() : collect();

        return view('admin.bancos-preguntas.index', compact('bancos', 'empresas'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', BancoPreguntas::class);

        $administrador = $request->user();
        $capacitaciones = $this->capacitacionesDisponibles($administrador);
        $empresas = $administrador->esGeneral() ? Empresa::activas()->orderBy('nombre')->get() : collect();

        return view('admin.bancos-preguntas.create', compact('capacitaciones', 'empresas'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', BancoPreguntas::class);

        $datos = $this->validarDatos($request);
        $datos['empresa_id'] = $this->resolverEmpresaId($request, $datos['empresa_id'] ?? null);
        $this->verificarCapacitacionPerteneceAEmpresa($datos['capacitacion_id'] ?? null, $datos['empresa_id']);

        $banco = BancoPreguntas::create($datos + ['estado' => BancoPreguntas::ESTADO_ACTIVO]);

        Auditoria::registrar('crear', 'banco_preguntas', $banco->id, null, $banco->toArray());

        return redirect()
            ->route('admin.bancos-preguntas.edit', $banco)
            ->with('exito', 'Banco de preguntas creado. Ahora agrega preguntas.');
    }

    public function edit(Request $request, BancoPreguntas $banco): View
    {
        $this->authorize('view', $banco);

        $administrador = $request->user();
        $banco->load(['preguntas.opciones', 'capacitacion']);
        $capacitaciones = $this->capacitacionesDisponibles($administrador, $banco->empresa_id);

        // El Super Admin debe ver (y poder cambiar) la empresa también al
        // editar: validarDatos() la exige para él, y sin el campo en pantalla
        // el formulario fallaba con "El campo empresa es obligatorio".
        return view('admin.bancos-preguntas.edit', [
            'banco' => $banco,
            'capacitaciones' => $capacitaciones,
            // Las activas + la del banco (aunque esté inactiva, para no perderla).
            'empresas' => $administrador->esGeneral()
                ? Empresa::query()->where(fn ($q) => $q->activas()->orWhere('id', $banco->empresa_id))->orderBy('nombre')->get()
                : collect(),
        ]);
    }

    public function update(Request $request, BancoPreguntas $banco): RedirectResponse
    {
        $this->authorize('update', $banco);

        $datosPrevios = $banco->toArray();
        $datos = $this->validarDatos($request);
        $datos['empresa_id'] = $this->resolverEmpresaId($request, $datos['empresa_id'] ?? $banco->empresa_id);
        $this->verificarCapacitacionPerteneceAEmpresa($datos['capacitacion_id'] ?? null, $datos['empresa_id']);

        $banco->update($datos);

        Auditoria::registrar('actualizar', 'banco_preguntas', $banco->id, $datosPrevios, $banco->toArray());

        return redirect()
            ->route('admin.bancos-preguntas.edit', $banco)
            ->with('exito', 'Banco de preguntas actualizado.');
    }

    private function capacitacionesDisponibles($administrador, ?int $empresaIdActual = null)
    {
        if ($administrador->esGeneral()) {
            return Capacitacion::with('empresa')->orderBy('nombre')->get();
        }

        return Capacitacion::where('empresa_id', $administrador->empresa_id)->orderBy('nombre')->get();
    }

    private function validarDatos(Request $request): array
    {
        $administrador = $request->user();

        return $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'capacitacion_id' => ['nullable', 'exists:capacitaciones,id'],
            'empresa_id' => [
                $administrador->esGeneral() ? 'required' : 'nullable',
                'integer', 'exists:empresas,id',
            ],
        ], [
            'nombre.required' => 'Ponle un nombre al banco de preguntas.',
            'empresa_id.required' => 'Elige la empresa a la que pertenece este banco de preguntas.',
        ]);
    }

    private function resolverEmpresaId(Request $request, ?int $empresaIdSolicitada): int
    {
        $administrador = $request->user();

        if (! $administrador->esGeneral()) {
            return $administrador->empresa_id;
        }

        return $empresaIdSolicitada;
    }

    private function verificarCapacitacionPerteneceAEmpresa(?int $capacitacionId, int $empresaId): void
    {
        if (! $capacitacionId) {
            return;
        }

        abort_unless(
            Capacitacion::where('id', $capacitacionId)->where('empresa_id', $empresaId)->exists(),
            422,
            'La capacitación seleccionada no pertenece a la empresa del banco.'
        );
    }
}
