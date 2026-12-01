<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Empresa;
use App\Models\PlantillaDiploma;
use App\Services\Certificados\ServicioRecursosPlantilla;
use App\Services\Certificados\ServicioRenderizadorPlantilla;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Cada empresa administra sus propias plantillas de diploma (ver
 * PlantillaDiplomaPolicy); la plantilla global de Cybertec (empresa_id
 * nulo) sigue siendo exclusiva del administrador general.
 */
class PlantillaDiplomaController extends Controller
{
    public function __construct(
        private readonly ServicioRenderizadorPlantilla $servicioRenderizador,
        private readonly ServicioRecursosPlantilla $recursos,
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', PlantillaDiploma::class);

        $administrador = $request->user();

        $consulta = PlantillaDiploma::with('empresa')->latest('id');

        if (! $administrador->esGeneral()) {
            $consulta->where('empresa_id', $administrador->empresa_id);
        } elseif ($request->filled('empresa_id')) {
            $consulta->where('empresa_id', $request->integer('empresa_id'));
        }

        $plantillas = $consulta->paginate(20)->withQueryString();

        return view('admin.plantillas-diploma.index', compact('plantillas'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', PlantillaDiploma::class);

        $administrador = $request->user();
        $empresas = $administrador->esGeneral() ? Empresa::activas()->orderBy('nombre')->get() : collect();

        return view('admin.plantillas-diploma.create', [
            'empresas' => $empresas,
            'esGeneral' => $administrador->esGeneral(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', PlantillaDiploma::class);

        $datos = $this->validarDatos($request);
        $empresaId = $this->resolverEmpresaId($request, $datos['empresa_id'] ?? null);

        $plantilla = PlantillaDiploma::create([
            'empresa_id' => $empresaId,
            'nombre' => $datos['nombre'],
            'activa' => $request->boolean('activa', true),
            'html_o_config' => $this->construirConfiguracion($request, $datos),
        ]);

        Auditoria::registrar('crear', 'plantilla_diploma', $plantilla->id, null, $plantilla->toArray());

        return redirect()
            ->route('admin.plantillas-diploma.edit', $plantilla)
            ->with('exito', 'Plantilla de diploma creada.');
    }

    /**
     * Marca esta plantilla como la predeterminada de su empresa: es la que
     * Evaluacion::plantillaDiplomaPara() usará para emitir diplomas de esa
     * empresa cuando la evaluación no tenga una plantilla propia asignada
     * (ver esa misma cascada en el modelo). No aplica a la plantilla global.
     */
    public function marcarPredeterminada(PlantillaDiploma $plantilla): RedirectResponse
    {
        $this->authorize('update', $plantilla);

        abort_if($plantilla->empresa_id === null, 422, 'La plantilla global no se marca como predeterminada: ya es el respaldo de cualquier empresa sin una propia.');

        $plantilla->empresa->update(['plantilla_diploma_default_id' => $plantilla->id]);

        Auditoria::registrar('marcar_plantilla_predeterminada', 'plantilla_diploma', $plantilla->id, null, ['empresa_id' => $plantilla->empresa_id]);

        return redirect()
            ->route('admin.plantillas-diploma.edit', $plantilla)
            ->with('exito', 'Esta plantilla ahora es la predeterminada de tu empresa.');
    }

    public function edit(Request $request, PlantillaDiploma $plantilla): View
    {
        $this->authorize('view', $plantilla);

        $administrador = $request->user();
        $empresas = $administrador->esGeneral() ? Empresa::activas()->orderBy('nombre')->get() : collect();
        $puedeEditar = $administrador->can('update', $plantilla);

        return view('admin.plantillas-diploma.edit', [
            'plantilla' => $plantilla,
            'empresas' => $empresas,
            'puedeEditar' => $puedeEditar,
            'esGeneral' => $administrador->esGeneral(),
        ]);
    }

    public function update(Request $request, PlantillaDiploma $plantilla): RedirectResponse
    {
        $this->authorize('update', $plantilla);

        $datosPrevios = $plantilla->toArray();
        $datos = $this->validarDatos($request, $plantilla);

        // Una plantilla global (empresa_id nulo) solo la edita el general y
        // sigue siendo global; una de empresa nunca cambia de dueña desde
        // este formulario (no hay selector de empresa en edición).
        $empresaId = $plantilla->empresa_id
            ? $this->resolverEmpresaId($request, $plantilla->empresa_id)
            : null;

        $rutaImagenAnterior = $plantilla->imagenFondoPath();
        $rutaFuenteAnterior = $plantilla->fuentePath();

        $plantilla->update([
            'empresa_id' => $empresaId,
            'nombre' => $datos['nombre'],
            'activa' => $request->boolean('activa', true),
            'html_o_config' => $this->construirConfiguracion($request, $datos, $plantilla),
        ]);

        // Si se reemplazó la imagen de fondo por una nueva, la anterior ya
        // no la referencia nadie: se borra para no acumular archivos
        // huérfanos en el disco.
        if ($rutaImagenAnterior && $rutaImagenAnterior !== $plantilla->imagenFondoPath()) {
            Storage::disk('public')->delete($rutaImagenAnterior);
        }
        if ($rutaFuenteAnterior && $rutaFuenteAnterior !== $plantilla->fuentePath()) {
            Storage::disk('public')->delete($rutaFuenteAnterior);
        }

        Auditoria::registrar('actualizar', 'plantilla_diploma', $plantilla->id, $datosPrevios, $plantilla->toArray());

        return redirect()
            ->route('admin.plantillas-diploma.edit', $plantilla)
            ->with('exito', 'Plantilla actualizada.');
    }

    /**
     * Sirve la imagen de fondo de una plantilla de tipo "imagen" para que el
     * editor visual (y la vista previa) puedan mostrarla en el navegador.
     * Solo para el panel administrativo (no es pública como la miniatura de
     * capacitación): se gate igual que el resto de la plantilla.
     */
    public function verFondo(PlantillaDiploma $plantilla): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $this->authorize('view', $plantilla);

        abort_unless($plantilla->imagenFondoPath(), 404);

        return Storage::disk('public')->response($plantilla->imagenFondoPath());
    }

    /** Sirve la fuente del diploma para que el editor muestre los campos con ella. */
    public function verFuente(PlantillaDiploma $plantilla): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $this->authorize('view', $plantilla);

        abort_unless($plantilla->fuentePath(), 404);

        return Storage::disk('public')->response($plantilla->fuentePath(), null, ['Content-Type' => 'font/ttf']);
    }

    /**
     * Genera un PDF de muestra con datos ficticios a partir de lo que hay en
     * el formulario (aunque aún no se haya guardado), usando los mismos
     * marcadores y el mismo motor de render (ServicioRenderizadorPlantilla +
     * Dompdf) que el diploma real, para que la vista previa sea fiel. Nunca
     * persiste nada (ni en BD ni en disco): si se subió un archivo de imagen
     * nuevo, se usa directamente desde el temporal de la petición; si se
     * está editando una plantilla existente y no se eligió un archivo nuevo,
     * se cae de vuelta a la imagen ya guardada de esa plantilla.
     */
    public function previsualizar(Request $request): Response
    {
        $this->authorize('viewAny', PlantillaDiploma::class);

        $orientacion = $request->input('orientacion') === 'portrait' ? 'portrait' : 'landscape';

        $reemplazos = [
            '{{nombre_participante}}' => 'Juan Pérez Gómez',
            '{{numero_documento}}' => 'CC 1.234.567.890',
            '{{evaluacion_nombre}}' => 'Evaluación de Seguridad Informática',
            '{{capacitacion_linea}}' => 'asociada a la capacitación Seguridad en el Trabajo',
            '{{empresa_nombre}}' => 'Empresa Demo S.A.S.',
            '{{porcentaje}}' => '95',
            '{{fecha}}' => now()->format('d/m/Y'),
            '{{codigo_unico}}' => 'EVT-MUESTRA',
            '{{url_verificacion}}' => url('/diplomas/verificar/muestra'),
        ];

        $imagenDataUri = null;
        $plantillaExistente = $request->filled('plantilla_id') ? PlantillaDiploma::find($request->integer('plantilla_id')) : null;
        if ($plantillaExistente) {
            $this->authorize('view', $plantillaExistente);
        }

        if ($request->hasFile('imagen_fondo')) {
            // Se optimiza igual que al guardar, para que la muestra sea fiel.
            $imagenDataUri = $this->recursos->fondoComoDataUri($request->file('imagen_fondo'));
        } elseif ($rutaExistente = $plantillaExistente?->imagenFondoPath()) {
            $imagenDataUri = $this->servicioRenderizador->imagenComoDataUri($rutaExistente);
        }

        abort_unless($imagenDataUri, 422, 'Sube una imagen de fondo (o guarda la plantilla primero) para poder previsualizarla.');

        // Fuente: la recién elegida (copiada a storage: Dompdf solo lee archivos
        // dentro del proyecto) o la ya guardada de la plantilla.
        $fuenteTemporal = null;
        $rutaFuente = null;
        if ($request->hasFile('fuente')) {
            $this->recursos->validarFuente($request->file('fuente'));
            $fuenteTemporal = storage_path('app/private/temp/fuente-'.Str::random(12).'.ttf');
            @mkdir(dirname($fuenteTemporal), 0755, true);
            copy($request->file('fuente')->getRealPath(), $fuenteTemporal);
            $rutaFuente = $fuenteTemporal;
        } elseif (! $request->boolean('quitar_fuente') && ($guardada = $plantillaExistente?->fuentePath())) {
            $rutaFuente = Storage::disk('public')->path($guardada);
        }

        $campos = json_decode((string) $request->input('campos_json', '[]'), true) ?: [];

        try {
            $html = $this->servicioRenderizador->renderizarImagen($imagenDataUri, $orientacion, $campos, $reemplazos, $rutaFuente);
            $salida = Pdf::loadHTML($html)->setPaper('letter', $orientacion)->output();
        } finally {
            if ($fuenteTemporal) {
                @unlink($fuenteTemporal);
            }
        }

        return response($salida, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="vista-previa-diploma.pdf"',
        ]);
    }

    private function resolverEmpresaId(Request $request, ?int $empresaIdSolicitada): ?int
    {
        $administrador = $request->user();

        if (! $administrador->esGeneral()) {
            return $administrador->empresa_id;
        }

        return $empresaIdSolicitada;
    }

    private function validarDatos(Request $request, ?PlantillaDiploma $plantilla = null): array
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            // Un admin de empresa nunca puede dejar esto en blanco de
            // verdad: resolverEmpresaId() fuerza su propia empresa sin
            // importar lo que envíe. Solo el general puede dejarlo vacío a
            // propósito, para crear/mantener la plantilla global.
            'empresa_id' => ['nullable', 'integer', 'exists:empresas,id'],
            'orientacion' => ['required', 'in:landscape,portrait'],
        ]);

        $request->validate([
            'imagen_fondo' => [$plantilla?->imagenFondoPath() ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
            'fuente' => ['nullable', 'file', 'max:5120'],
        ], [
            'imagen_fondo.required' => 'Sube la imagen de fondo del diploma.',
            'imagen_fondo.max' => 'La imagen de fondo pesa más de 15 MB.',
            'imagen_fondo.image' => 'La imagen de fondo debe ser JPG, PNG o WEBP.',
            'imagen_fondo.mimes' => 'La imagen de fondo debe ser JPG, PNG o WEBP.',
            'fuente.max' => 'El archivo de la fuente pesa más de 5 MB.',
        ]);

        if ($request->hasFile('fuente')) {
            $this->recursos->validarFuente($request->file('fuente'));
        }

        $datos['campos'] = $this->validarCampos($request);

        return $datos;
    }

    /**
     * @return array<int, array{token: string, top: float, left: float, tamano: int, color: string, negrita: bool, alineacion: string}>
     */
    private function validarCampos(Request $request): array
    {
        $campos = json_decode((string) $request->input('campos_json', '[]'), true);

        if (! is_array($campos)) {
            throw ValidationException::withMessages(['campos_json' => 'Los campos de la plantilla no tienen un formato válido.']);
        }

        $tokensValidos = array_keys(PlantillaDiploma::TOKENS);

        return array_map(function ($campo) use ($tokensValidos) {
            if (! is_array($campo) || ! in_array($campo['token'] ?? null, $tokensValidos, true)) {
                throw ValidationException::withMessages(['campos_json' => 'Uno de los campos colocados no es un marcador válido.']);
            }

            return [
                'token' => $campo['token'],
                'top' => max(0.0, min(100.0, (float) ($campo['top'] ?? 50))),
                'left' => max(0.0, min(100.0, (float) ($campo['left'] ?? 50))),
                'tamano' => $campo['token'] === PlantillaDiploma::TOKEN_QR
                    ? max(40, min(300, (int) ($campo['tamano'] ?? 90)))
                    : max(8, min(96, (int) ($campo['tamano'] ?? 24))),
                'color' => preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($campo['color'] ?? '')) ? $campo['color'] : '#000000',
                'negrita' => (bool) ($campo['negrita'] ?? false),
                'alineacion' => in_array($campo['alineacion'] ?? 'center', ['left', 'center', 'right'], true) ? $campo['alineacion'] : 'center',
            ];
        }, $campos);
    }

    /**
     * @return array{orientacion: string, modo: string, imagen_fondo_path: ?string, fuente_path: ?string, fuente_nombre: ?string, campos: array}
     */
    private function construirConfiguracion(Request $request, array $datos, ?PlantillaDiploma $plantilla = null): array
    {
        if ($request->hasFile('fuente')) {
            $fuentePath = $this->recursos->guardarFuente($request->file('fuente'));
            $fuenteNombre = $request->file('fuente')->getClientOriginalName();
        } elseif ($request->boolean('quitar_fuente')) {
            $fuentePath = $fuenteNombre = null;
        } else {
            $fuentePath = $plantilla?->fuentePath();
            $fuenteNombre = $plantilla?->fuenteNombre();
        }

        return [
            'orientacion' => $datos['orientacion'],
            'modo' => PlantillaDiploma::MODO_IMAGEN,
            'imagen_fondo_path' => $request->hasFile('imagen_fondo')
                ? $this->recursos->guardarFondo($request->file('imagen_fondo'))
                : $plantilla?->imagenFondoPath(),
            'fuente_path' => $fuentePath,
            'fuente_nombre' => $fuenteNombre,
            'campos' => $datos['campos'],
        ];
    }
}
