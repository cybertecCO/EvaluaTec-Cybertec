<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Auditoria;
use App\Models\Empresa;
use App\Models\Participante;
use App\Models\ParticipanteHistorial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ParticipanteController extends Controller
{
    private const CAMPOS_COMPARABLES = [
        'nombre_completo', 'tipo_documento', 'email', 'empresa_id', 'cargo', 'dependencia', 'estado',
    ];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Participante::class);

        $administrador = $request->user();

        $consulta = Participante::query()->with(['empresa', 'areas'])->orderBy('nombre_completo');

        if (! $administrador->esGeneral()) {
            $consulta->where('empresa_id', $administrador->empresa_id);
        } elseif ($request->filled('empresa_id')) {
            $consulta->where('empresa_id', $request->integer('empresa_id'));
        }

        if ($request->filled('buscar')) {
            $termino = $request->string('buscar');
            $consulta->where(function ($q) use ($termino) {
                $q->where('nombre_completo', 'like', "%{$termino}%")
                    ->orWhere('numero_documento', 'like', "%{$termino}%")
                    ->orWhere('email', 'like', "%{$termino}%");
            });
        }

        // Filtro usado por la alerta "sin área" del Dashboard: sin un área asignada,
        // el participante no ve ninguna capacitación en su portal.
        if ($request->boolean('sin_area')) {
            $consulta->whereDoesntHave('areas');
        }

        $participantes = $consulta->paginate(20)->withQueryString();

        $empresas = $administrador->esGeneral() ? Empresa::orderBy('nombre')->get() : collect();

        return view('admin.participantes.index', compact('participantes', 'empresas'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Participante::class);

        $administrador = $request->user();
        $empresas = $administrador->esGeneral() ? Empresa::activas()->orderBy('nombre')->get() : collect();
        $areas = $this->areasDisponibles($administrador);

        return view('admin.participantes.create', compact('empresas', 'areas'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Participante::class);

        $datos = $this->validarDatos($request);
        $datos['empresa_id'] = $this->resolverEmpresaId($request, $datos['empresa_id'] ?? null);
        $areaIds = $datos['area_ids'] ?? [];
        unset($datos['area_ids']);
        $this->verificarAreasPertenecenAEmpresa($areaIds, $datos['empresa_id']);
        $datos['estado'] = Participante::ESTADO_ACTIVO;

        $participante = Participante::create($datos);
        $participante->areas()->sync($areaIds);

        Auditoria::registrar('crear', 'participante', $participante->id, null, $participante->toArray());

        return redirect()
            ->route('admin.participantes.index')
            ->with('exito', 'Participante registrado correctamente.');
    }

    public function edit(Request $request, Participante $participante): View
    {
        $this->authorize('update', $participante);

        $administrador = $request->user();
        $empresas = $administrador->esGeneral() ? Empresa::activas()->orderBy('nombre')->get() : collect();
        $areas = $this->areasDisponibles($administrador);

        return view('admin.participantes.edit', compact('participante', 'empresas', 'areas'));
    }

    public function update(Request $request, Participante $participante): RedirectResponse
    {
        $this->authorize('update', $participante);

        $datos = $this->validarDatos($request, $participante->id);
        $datos['empresa_id'] = $this->resolverEmpresaId($request, $datos['empresa_id'] ?? $participante->empresa_id);
        $areaIds = $datos['area_ids'] ?? [];
        unset($datos['area_ids']);
        $this->verificarAreasPertenecenAEmpresa($areaIds, $datos['empresa_id']);

        if (blank($datos['password'] ?? null)) {
            unset($datos['password']);
        }

        $this->registrarCambios($participante, $datos, $areaIds, $request->user());

        $datosPrevios = $participante->toArray();
        $participante->update($datos);
        $participante->areas()->sync($areaIds);

        Auditoria::registrar('actualizar', 'participante', $participante->id, $datosPrevios, $participante->toArray());

        return redirect()
            ->route('admin.participantes.index')
            ->with('exito', 'Participante actualizado correctamente.');
    }

    public function alternarEstado(Request $request, Participante $participante): RedirectResponse
    {
        $this->authorize('update', $participante);

        $datosPrevios = $participante->toArray();

        $participante->update([
            'estado' => $participante->estado === Participante::ESTADO_ACTIVO
                ? Participante::ESTADO_INACTIVO
                : Participante::ESTADO_ACTIVO,
        ]);

        Auditoria::registrar('cambiar_estado', 'participante', $participante->id, $datosPrevios, $participante->toArray());

        return redirect()
            ->route('admin.participantes.index')
            ->with('exito', 'Estado del participante actualizado.');
    }

    private function validarDatos(Request $request, ?int $participanteId = null): array
    {
        $administrador = $request->user();

        return $request->validate([
            'nombre_completo' => ['required', 'string', 'max:255'],
            'tipo_documento' => ['required', 'string', 'in:'.implode(',', Participante::TIPOS_DOCUMENTO)],
            'numero_documento' => [
                'required', 'string', 'max:30',
                'unique:participantes,numero_documento,'.($participanteId ?? 'NULL').',id',
            ],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['nullable', 'string', 'min:6'],
            'empresa_id' => [
                $administrador->esGeneral() ? 'required' : 'nullable',
                'integer', 'exists:empresas,id',
            ],
            'cargo' => ['nullable', 'string', 'max:255'],
            'area_ids' => ['nullable', 'array'],
            'area_ids.*' => ['integer', 'exists:areas,id'],
            'dependencia' => ['nullable', 'string', 'max:255'],
        ]);
    }

    /**
     * Un administrador de empresa nunca puede asignar un participante a otra
     * empresa distinta de la suya, así el formulario haya sido manipulado.
     */
    private function resolverEmpresaId(Request $request, ?int $empresaIdSolicitada): int
    {
        $administrador = $request->user();

        if (! $administrador->esGeneral()) {
            return $administrador->empresa_id;
        }

        return $empresaIdSolicitada;
    }

    private function areasDisponibles($administrador)
    {
        return $administrador->esGeneral()
            ? Area::activas()->with('empresa')->orderBy('nombre')->get()
            : Area::activas()->where('empresa_id', $administrador->empresa_id)->orderBy('nombre')->get();
    }

    /**
     * Un administrador general puede ver áreas de cualquier empresa en el
     * selector; esto evita que quede guardada un área que no pertenece a la
     * empresa finalmente resuelta para el participante (formulario
     * manipulado o simple descuido). Un participante puede tener varias.
     *
     * @param  array<int>  $areaIds
     */
    private function verificarAreasPertenecenAEmpresa(array $areaIds, int $empresaId): void
    {
        if ($areaIds === []) {
            return;
        }

        $encontradas = Area::whereIn('id', $areaIds)->where('empresa_id', $empresaId)->count();

        if ($encontradas !== count(array_unique($areaIds))) {
            throw ValidationException::withMessages([
                'area_ids' => 'Alguna de las áreas seleccionadas no pertenece a la empresa del participante.',
            ]);
        }
    }

    /**
     * @param  array<int>  $areaIdsNuevos
     */
    private function registrarCambios(Participante $participante, array $datosNuevos, array $areaIdsNuevos, $administrador): void
    {
        foreach (self::CAMPOS_COMPARABLES as $campo) {
            $anterior = $participante->{$campo};
            $nuevo = $datosNuevos[$campo] ?? $anterior;

            if ((string) $anterior !== (string) $nuevo) {
                ParticipanteHistorial::create([
                    'participante_id' => $participante->id,
                    'campo' => $campo,
                    'valor_anterior' => $anterior,
                    'valor_nuevo' => $nuevo,
                    'empresa_id_en_momento' => $datosNuevos['empresa_id'] ?? $participante->empresa_id,
                    'origen' => 'manual',
                    'created_by' => "Administrador #{$administrador->id}",
                    'created_at' => now(),
                ]);
            }
        }

        // Las áreas ya no son una columna escalar (belongsToMany), así que se
        // comparan por separado como un conjunto de nombres.
        $areasAnteriores = $participante->areas()->orderBy('nombre')->pluck('nombre')->implode(', ');
        $areasNuevas = Area::whereIn('id', $areaIdsNuevos)->orderBy('nombre')->pluck('nombre')->implode(', ');

        if ($areasAnteriores !== $areasNuevas) {
            ParticipanteHistorial::create([
                'participante_id' => $participante->id,
                'campo' => 'areas',
                'valor_anterior' => $areasAnteriores ?: null,
                'valor_nuevo' => $areasNuevas ?: null,
                'empresa_id_en_momento' => $datosNuevos['empresa_id'] ?? $participante->empresa_id,
                'origen' => 'manual',
                'created_by' => "Administrador #{$administrador->id}",
                'created_at' => now(),
            ]);
        }
    }
}
