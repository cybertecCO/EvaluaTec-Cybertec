<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Auditoria;
use App\Models\BancoPreguntas;
use App\Models\Capacitacion;
use App\Models\Empresa;
use App\Models\Evaluacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EvaluacionController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Evaluacion::class);

        $administrador = $request->user();

        $consulta = Evaluacion::query()->with('empresa')->latest('id');
        $areas = collect();

        if (! $administrador->esGeneral()) {
            $consulta->where('empresa_id', $administrador->empresa_id);
            $areas = Area::where('empresa_id', $administrador->empresa_id)->orderBy('nombre')->get();

            if ($request->filled('area_id')) {
                $consulta->where('area_id', $request->integer('area_id'));
            }
        } elseif ($request->filled('empresa_id')) {
            $consulta->where('empresa_id', $request->integer('empresa_id'));
        }

        $evaluaciones = $consulta->paginate(20)->withQueryString();

        $empresas = $administrador->esGeneral() ? Empresa::orderBy('nombre')->get() : collect();

        return view('admin.evaluaciones.index', compact('evaluaciones', 'areas', 'empresas'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Evaluacion::class);

        $administrador = $request->user();

        [$capacitaciones, $bancos] = $this->opcionesFormulario($administrador);

        $empresas = $administrador->esGeneral() ? Empresa::activas()->with('areas')->orderBy('nombre')->get() : collect();
        $areas = $administrador->esGeneral() ? collect() : Area::activas()->where('empresa_id', $administrador->empresa_id)->orderBy('nombre')->get();

        return view('admin.evaluaciones.create', compact('capacitaciones', 'bancos', 'empresas', 'areas'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Evaluacion::class);

        $datos = $this->validarDatos($request);
        $datos['empresa_id'] = $this->resolverEmpresaId($request, $datos['empresa_id'] ?? null);
        $this->verificarAreaPerteneceAEmpresa($datos['area_id'] ?? null, $datos['empresa_id']);
        $this->verificarPertenecenALaEmpresa($datos['empresa_id'], $datos['banco_id'], $datos['capacitacion_id'] ?? null);

        $evaluacion = Evaluacion::create($datos + ['estado' => Evaluacion::ESTADO_BORRADOR]);

        Auditoria::registrar('crear', 'evaluacion', $evaluacion->id, null, $evaluacion->toArray());

        return redirect()
            ->route('admin.evaluaciones.edit', $evaluacion)
            ->with('exito', 'Evaluación creada.');
    }

    public function edit(Request $request, Evaluacion $evaluacion): View
    {
        $this->authorize('view', $evaluacion);

        $administrador = $request->user();
        $evaluacion->load(['banco.preguntasActivas', 'capacitacion', 'asignaciones.area', 'asignaciones.participante']);

        [$capacitaciones, $bancos] = $this->opcionesFormulario($administrador, $evaluacion->empresa_id);

        $empresas = $administrador->esGeneral() ? Empresa::activas()->with('areas')->orderBy('nombre')->get() : collect();
        $areas = $administrador->esGeneral() ? collect() : Area::activas()->where('empresa_id', $evaluacion->empresa_id)->orderBy('nombre')->get();
        // Para el desplegable de asignación directa/por segmento (más abajo
        // en la vista), que siempre necesita las áreas de la empresa DUEÑA
        // de la evaluación, sin importar el rol de quien mira.
        $areasSegmento = Area::activas()->where('empresa_id', $evaluacion->empresa_id)->orderBy('nombre')->get();
        $puedeEditar = $administrador->can('update', $evaluacion);

        return view('admin.evaluaciones.edit', compact('evaluacion', 'empresas', 'areas', 'areasSegmento', 'capacitaciones', 'bancos', 'puedeEditar'));
    }

    public function update(Request $request, Evaluacion $evaluacion): RedirectResponse
    {
        $this->authorize('update', $evaluacion);

        $datosPrevios = $evaluacion->toArray();
        $datos = $this->validarDatos($request, $evaluacion);
        $datos['empresa_id'] = $this->resolverEmpresaId($request, $datos['empresa_id'] ?? $evaluacion->empresa_id);
        $this->verificarAreaPerteneceAEmpresa($datos['area_id'] ?? null, $datos['empresa_id']);
        $this->verificarPertenecenALaEmpresa($datos['empresa_id'], $datos['banco_id'], $datos['capacitacion_id'] ?? null);

        $evaluacion->update($datos);

        Auditoria::registrar('actualizar', 'evaluacion', $evaluacion->id, $datosPrevios, $evaluacion->toArray());

        return redirect()
            ->route('admin.evaluaciones.edit', $evaluacion)
            ->with('exito', 'Evaluación actualizada.');
    }

    public function cambiarEstado(Request $request, Evaluacion $evaluacion): RedirectResponse
    {
        $this->authorize('update', $evaluacion);

        $datos = $request->validate([
            'estado' => ['required', 'string', 'in:'.implode(',', Evaluacion::ESTADOS)],
        ]);

        if ($datos['estado'] === Evaluacion::ESTADO_PUBLICADA) {
            $this->verificarBancoSuficiente($evaluacion);
        }

        $datosPrevios = $evaluacion->toArray();
        $evaluacion->update(['estado' => $datos['estado']]);

        Auditoria::registrar('cambiar_estado', 'evaluacion', $evaluacion->id, $datosPrevios, $evaluacion->toArray());

        return redirect()
            ->route('admin.evaluaciones.edit', $evaluacion)
            ->with('exito', 'Estado actualizado a: '.$datos['estado']);
    }

    private function verificarBancoSuficiente(Evaluacion $evaluacion): void
    {
        $disponibles = $evaluacion->banco->preguntasActivas()->count();

        if ($disponibles < $evaluacion->numero_preguntas_mostradas) {
            throw ValidationException::withMessages([
                'estado' => "El banco de preguntas solo tiene {$disponibles} pregunta(s) activa(s); la evaluación necesita {$evaluacion->numero_preguntas_mostradas} para publicarse.",
            ]);
        }
    }

    /**
     * @return array{0: \Illuminate\Support\Collection, 1: \Illuminate\Support\Collection}
     */
    private function opcionesFormulario($administrador, ?int $empresaIdActual = null): array
    {
        if ($administrador->esGeneral()) {
            // Sin empresa fija todavía (create) o con la de la evaluación en
            // edición: se listan todas, identificadas por empresa en el
            // select (ver _form.blade.php), y se valida server-side que lo
            // elegido pertenezca a la empresa finalmente resuelta.
            $capacitaciones = Capacitacion::with('empresa')->orderBy('nombre')->get();
            $bancos = BancoPreguntas::where('estado', BancoPreguntas::ESTADO_ACTIVO)
                ->with('empresa')->withCount('preguntasActivas')->orderBy('nombre')->get();

            return [$capacitaciones, $bancos];
        }

        $capacitaciones = Capacitacion::where('empresa_id', $administrador->empresa_id)->orderBy('nombre')->get();
        $bancos = BancoPreguntas::where('estado', BancoPreguntas::ESTADO_ACTIVO)
            ->where('empresa_id', $administrador->empresa_id)
            ->withCount('preguntasActivas')
            ->orderBy('nombre')
            ->get();

        return [$capacitaciones, $bancos];
    }

    private function validarDatos(Request $request, ?Evaluacion $evaluacion = null): array
    {
        $administrador = $request->user();

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string'],
            'categoria' => ['nullable', 'string', 'max:100'],
            'capacitacion_id' => ['nullable', 'exists:capacitaciones,id'],
            'banco_id' => ['required', 'exists:bancos_preguntas,id'],
            'numero_preguntas_mostradas' => ['required', 'integer', 'min:1'],
            'porcentaje_aprobacion' => ['required', 'integer', 'min:1', 'max:100'],
            'intentos_maximos' => ['required', 'integer', 'min:1'],
            'tiempo_limite_minutos' => ['nullable', 'integer', 'min:1'],
            // Plazo por participante desde su primer intento (ver Evaluacion::vencimientoPlazoPara()).
            'plazo_cantidad' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'plazo_unidad' => ['nullable', 'required_with:plazo_cantidad', 'in:'.implode(',', array_keys(Evaluacion::UNIDADES_PLAZO))],
            'orden_preguntas_aleatorio' => ['sometimes', 'boolean'],
            'orden_opciones_aleatorio' => ['sometimes', 'boolean'],
            'permite_regresar' => ['sometimes', 'boolean'],
            'mostrar_puntaje' => ['sometimes', 'boolean'],
            'mostrar_respuestas_correctas' => ['sometimes', 'boolean'],
            'empresa_id' => [
                $administrador->esGeneral() ? 'required' : 'nullable',
                'integer', 'exists:empresas,id',
            ],
            'area_id' => ['nullable', 'integer', 'exists:areas,id'],
        ]) + [
            'orden_preguntas_aleatorio' => $request->boolean('orden_preguntas_aleatorio'),
            'orden_opciones_aleatorio' => $request->boolean('orden_opciones_aleatorio'),
            'permite_regresar' => $request->boolean('permite_regresar'),
            'mostrar_puntaje' => $request->boolean('mostrar_puntaje'),
            'mostrar_respuestas_correctas' => $request->boolean('mostrar_respuestas_correctas'),
        ];

        // Sin cantidad no hay plazo (el selector de unidad siempre envía un valor).
        if (empty($datos['plazo_cantidad'])) {
            $datos['plazo_cantidad'] = null;
            $datos['plazo_unidad'] = null;
        }

        // El plazo por participante reemplaza a las fechas de inicio/fin del
        // formulario anterior: al guardar se vacían (la vista lo advierte).
        $datos['fecha_inicio'] = null;
        $datos['fecha_fin'] = null;

        return $datos;
    }

    private function resolverEmpresaId(Request $request, ?int $empresaIdSolicitada): int
    {
        $administrador = $request->user();

        if (! $administrador->esGeneral()) {
            return $administrador->empresa_id;
        }

        return $empresaIdSolicitada;
    }

    private function verificarAreaPerteneceAEmpresa(?int $areaId, int $empresaId): void
    {
        if (! $areaId) {
            return;
        }

        abort_unless(
            Area::where('id', $areaId)->where('empresa_id', $empresaId)->exists(),
            422,
            'El área seleccionada no pertenece a la empresa de la evaluación.'
        );
    }

    private function verificarPertenecenALaEmpresa(int $empresaId, int $bancoId, ?int $capacitacionId): void
    {
        abort_unless(
            BancoPreguntas::where('id', $bancoId)->where('empresa_id', $empresaId)->exists(),
            422,
            'El banco de preguntas seleccionado no pertenece a la empresa de la evaluación.'
        );

        if ($capacitacionId) {
            abort_unless(
                Capacitacion::where('id', $capacitacionId)->where('empresa_id', $empresaId)->exists(),
                422,
                'La capacitación seleccionada no pertenece a la empresa de la evaluación.'
            );
        }
    }
}
