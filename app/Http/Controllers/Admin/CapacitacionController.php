<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Auditoria;
use App\Models\Capacitacion;
use App\Models\Empresa;
use App\Models\Material;
use App\Models\Video;
use App\Services\Capacitaciones\ServicioContenido;
use App\Services\Imagenes\ServicioMiniaturas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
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

    public function store(Request $request, ServicioMiniaturas $miniaturas, ServicioContenido $contenido): RedirectResponse
    {
        $this->authorize('create', Capacitacion::class);

        $datos = $this->validarDatos($request);
        $datos['empresa_id'] = $this->resolverEmpresaId($request, $datos['empresa_id'] ?? null);
        $this->verificarAreaPerteneceAEmpresa($datos['area_id'], $datos['empresa_id']);

        unset($datos['imagen_portada']);

        if ($request->hasFile('imagen_portada')) {
            $datos['imagen_portada_path'] = $miniaturas->generarMiniatura($request->file('imagen_portada'), 'portadas-capacitaciones');
        }

        $nuevos = $this->contenidoNuevo($request);

        $capacitacion = DB::transaction(function () use ($datos, $nuevos, $contenido) {
            $capacitacion = Capacitacion::create($datos + ['estado' => Capacitacion::ESTADO_BORRADOR]);
            Auditoria::registrar('crear', 'capacitacion', $capacitacion->id, null, $capacitacion->toArray());
            $this->guardarContenidoNuevo($capacitacion, $nuevos, $contenido);

            return $capacitacion;
        });

        return redirect()
            ->route('admin.capacitaciones.edit', $capacitacion)
            ->with('exito', 'Capacitación creada'.$this->resumenContenido($nuevos).'.');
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

    public function update(Request $request, Capacitacion $capacitacion, ServicioMiniaturas $miniaturas, ServicioContenido $contenido): RedirectResponse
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

        $nuevos = $this->contenidoNuevo($request);

        DB::transaction(function () use ($capacitacion, $datos, $datosPrevios, $nuevos, $contenido) {
            $capacitacion->update($datos);
            Auditoria::registrar('actualizar', 'capacitacion', $capacitacion->id, $datosPrevios, $capacitacion->toArray());
            $this->guardarContenidoNuevo($capacitacion, $nuevos, $contenido);
        });

        return redirect()
            ->route('admin.capacitaciones.edit', $capacitacion)
            ->with('exito', 'Capacitación guardada'.$this->resumenContenido($nuevos).'.');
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

    /**
     * Videos y materiales nuevos que llegan en el mismo envío que los datos de
     * la capacitación (formulario único: nada escrito se pierde por recargar
     * la página entre una cosa y otra). Las filas totalmente vacías se ignoran.
     * Todo se valida ANTES de guardar nada, así un enlace de YouTube malo no
     * deja la capacitación a medio guardar.
     *
     * @return array{videos: array<int, array<string, mixed>>, materiales: array<int, array<string, mixed>>}
     */
    private function contenidoNuevo(Request $request): array
    {
        $request->validate([
            'videos_nuevos' => ['nullable', 'array', 'max:30'],
            'videos_nuevos.*.titulo' => ['nullable', 'string', 'max:255', 'required_with:videos_nuevos.*.youtube_url'],
            'videos_nuevos.*.youtube_url' => ['nullable', 'string', 'max:255', 'required_with:videos_nuevos.*.titulo'],
            'videos_nuevos.*.porcentaje' => ['nullable', 'integer', 'min:1', 'max:100'],
            'videos_nuevos.*.obligatorio' => ['nullable', 'boolean'],
            'materiales_nuevos' => ['nullable', 'array', 'max:20'],
            'materiales_nuevos.*.titulo' => ['nullable', 'string', 'max:255'],
            'materiales_nuevos.*.archivo' => ['nullable', 'file', 'max:20480', 'mimes:'.implode(',', Material::extensionesAceptadas())],
            'materiales_nuevos.*.obligatorio' => ['nullable', 'boolean'],
        ], [
            'videos_nuevos.*.titulo.required_with' => 'Video nuevo #:position: falta el título.',
            'videos_nuevos.*.youtube_url.required_with' => 'Video nuevo #:position: falta el enlace de YouTube.',
            'videos_nuevos.*.porcentaje.*' => 'Video nuevo #:position: el porcentaje mínimo debe estar entre 1 y 100.',
            'materiales_nuevos.*.archivo.max' => 'Material nuevo #:position: pesa más de 20 MB.',
            'materiales_nuevos.*.archivo.mimes' => 'Material nuevo #:position: formato no admitido (usa PDF, PowerPoint o imagen).',
            'materiales_nuevos.*.archivo.*' => 'Material nuevo #:position: el archivo no se pudo subir. Vuelve a elegirlo.',
            'videos_nuevos.max' => 'Puedes agregar hasta 30 videos por vez.',
            'materiales_nuevos.max' => 'Puedes agregar hasta 20 materiales por vez.',
        ]);

        $videos = [];
        $errores = [];
        foreach (array_values($request->input('videos_nuevos', [])) as $i => $fila) {
            $url = trim((string) ($fila['youtube_url'] ?? ''));
            if ($url === '' && trim((string) ($fila['titulo'] ?? '')) === '') {
                continue;
            }
            $id = Video::extraerIdDeUrl($url);
            if (! $id) {
                $errores['videos_nuevos.'.$i.'.youtube_url'] = 'Video nuevo #'.($i + 1).': no se reconoce un video de YouTube en ese enlace.';
                continue;
            }
            $videos[] = [
                'titulo' => trim($fila['titulo']),
                'youtube_url' => $url,
                'youtube_video_id' => $id,
                'obligatorio' => filter_var($fila['obligatorio'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'porcentaje_minimo_reproduccion' => (int) ($fila['porcentaje'] ?? 80) ?: 80,
            ];
        }

        $materiales = [];
        foreach ((array) $request->input('materiales_nuevos', []) as $clave => $fila) {
            $archivo = $request->file("materiales_nuevos.{$clave}.archivo");
            if (! $archivo) {
                // Sin archivo (fila vacía, o se perdió al volver con un error): se ignora.
                continue;
            }
            $titulo = trim((string) ($fila['titulo'] ?? ''));
            $materiales[] = [
                'archivo' => $archivo,
                'titulo' => $titulo !== '' ? $titulo : ServicioContenido::tituloDesdeArchivo($archivo),
                'obligatorio' => filter_var($fila['obligatorio'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ];
        }
        // Una fila con solo archivo no aparece en input() (los archivos van aparte).
        foreach ((array) $request->file('materiales_nuevos', []) as $clave => $fila) {
            if (! isset($request->input('materiales_nuevos', [])[$clave]) && ($fila['archivo'] ?? null)) {
                $materiales[] = [
                    'archivo' => $fila['archivo'],
                    'titulo' => ServicioContenido::tituloDesdeArchivo($fila['archivo']),
                    'obligatorio' => false,
                ];
            }
        }

        if ($errores) {
            throw ValidationException::withMessages($errores);
        }

        return ['videos' => $videos, 'materiales' => $materiales];
    }

    private function guardarContenidoNuevo(Capacitacion $capacitacion, array $nuevos, ServicioContenido $contenido): void
    {
        foreach ($nuevos['videos'] as $video) {
            $contenido->agregarVideo($capacitacion, $video);
        }
        foreach ($nuevos['materiales'] as $material) {
            $contenido->agregarMaterial($capacitacion, $material['archivo'], $material['titulo'], $material['obligatorio']);
        }
    }

    /** ", 2 videos y 3 materiales agregados" (vacío si no se agregó nada). */
    private function resumenContenido(array $nuevos): string
    {
        $partes = array_filter([
            ($v = count($nuevos['videos'])) ? $v.' '.($v === 1 ? 'video' : 'videos') : null,
            ($m = count($nuevos['materiales'])) ? $m.' '.($m === 1 ? 'material' : 'materiales') : null,
        ]);

        return $partes ? ' con '.implode(' y ', $partes).' '.(($v + $m) === 1 ? 'agregado' : 'agregados') : '';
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
