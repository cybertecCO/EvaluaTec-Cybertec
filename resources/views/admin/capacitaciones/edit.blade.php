@extends('layouts.admin')

@section('titulo', 'Editar capacitación')

@section('contenido')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">{{ $capacitacion->nombre }}</h1>
        <span @class([
            'px-3 py-1 rounded-full text-xs font-medium',
            'bg-gray-100 text-gray-600' => $capacitacion->estado === 'borrador',
            'bg-green-100 text-green-700' => $capacitacion->estado === 'publicada',
            'bg-yellow-100 text-yellow-700' => $capacitacion->estado === 'pausada',
            'bg-red-100 text-red-700' => in_array($capacitacion->estado, ['cerrada', 'archivada']),
        ])>
            {{ ucfirst($capacitacion->estado) }}
        </span>
    </div>

    @if ($puedeEditar)
        <div class="flex flex-wrap gap-2 mb-6">
            @foreach (\App\Models\Capacitacion::ESTADOS as $estado)
                @if ($estado !== $capacitacion->estado)
                    <form method="POST" action="{{ route('admin.capacitaciones.estado', $capacitacion) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="estado" value="{{ $estado }}">
                        <button type="submit" @class([
                            'text-xs font-medium border rounded-full px-3 py-1.5 transition-colors',
                            'bg-gray-100 text-gray-700 border-gray-300 hover:bg-gray-200' => $estado === 'borrador',
                            'bg-green-100 text-green-700 border-green-300 hover:bg-green-200' => $estado === 'publicada',
                            'bg-yellow-100 text-yellow-700 border-yellow-300 hover:bg-yellow-200' => $estado === 'pausada',
                            'bg-orange-100 text-orange-700 border-orange-300 hover:bg-orange-200' => $estado === 'cerrada',
                            'bg-red-100 text-red-700 border-red-300 hover:bg-red-200' => $estado === 'archivada',
                        ])>
                            Marcar como {{ $estado }}
                        </button>
                    </form>
                @endif
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('admin.capacitaciones.update', $capacitacion) }}" enctype="multipart/form-data"
          class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 mb-6">
        @csrf
        @method('PUT')
        @include('admin.capacitaciones._form', ['capacitacion' => $capacitacion, 'empresas' => $empresas, 'areas' => $areas])
    </form>

    @if ($puedeEditar)
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 mb-6">
            <h2 class="text-sm font-semibold text-gray-700 mb-4">Videos ({{ $capacitacion->videos->count() }})</h2>

            <div class="space-y-2 mb-6">
                @forelse ($capacitacion->videos as $video)
                    <div class="flex items-center justify-between border border-gray-100 rounded-md px-4 py-3">
                        <div>
                            <p class="text-sm font-medium">{{ $video->titulo }}</p>
                            <p class="text-xs text-gray-500">
                                {{ $video->youtube_video_id }} ·
                                {{ $video->obligatorio ? 'Obligatorio' : 'Opcional' }} ·
                                mínimo {{ $video->porcentaje_minimo_reproduccion }}%
                            </p>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <form method="POST" action="{{ route('admin.capacitaciones.videos.orden', [$capacitacion, $video]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="direccion" value="subir">
                                <button type="submit" class="text-gray-500 hover:text-cybertec-blue">↑</button>
                            </form>
                            <form method="POST" action="{{ route('admin.capacitaciones.videos.orden', [$capacitacion, $video]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="direccion" value="bajar">
                                <button type="submit" class="text-gray-500 hover:text-cybertec-blue">↓</button>
                            </form>
                            <form method="POST" action="{{ route('admin.capacitaciones.videos.destroy', [$capacitacion, $video]) }}"
                                  onsubmit="return confirm('¿Quitar este video de la capacitación?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-600 hover:underline">Quitar</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-400">Sin videos agregados todavía.</p>
                @endforelse
            </div>

            <h3 class="text-xs font-semibold text-gray-500 uppercase mb-2">Agregar video de YouTube</h3>
            <form method="POST" action="{{ route('admin.capacitaciones.videos.store', $capacitacion) }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @csrf
                <input type="text" name="titulo" placeholder="Título" required
                    class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                <input type="url" name="youtube_url" placeholder="https://www.youtube.com/watch?v=..." required
                    class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                <input type="number" name="porcentaje_minimo_reproduccion" min="1" max="100" value="80" required
                    placeholder="% mínimo de reproducción"
                    class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                <label class="flex items-center gap-2 text-sm text-gray-600">
                    <input type="checkbox" name="obligatorio" value="1" checked class="rounded border-gray-300">
                    Obligatorio
                </label>
                <div class="sm:col-span-2">
                    <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                        Agregar video
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 mb-6">
            <h2 class="text-sm font-semibold text-gray-700 mb-4">Materiales ({{ $capacitacion->materiales->count() }})</h2>
            <p class="text-xs text-gray-500 mb-4">Documentos, diapositivas y fotografías descargables para el participante.</p>

            <div class="space-y-2 mb-6">
                @forelse ($capacitacion->materiales as $material)
                    <div class="flex items-center justify-between border border-gray-100 rounded-md px-4 py-3">
                        <div>
                            <p class="text-sm font-medium">
                                @switch($material->tipo)
                                    @case('documento') 📄 @break
                                    @case('diapositiva') 📊 @break
                                    @case('foto') 🖼️ @break
                                @endswitch
                                {{ $material->titulo }}
                            </p>
                            <p class="text-xs text-gray-500">
                                {{ $material->nombre_original }} · {{ $material->tamanoLegible() }} ·
                                {{ $material->obligatorio ? 'Obligatorio' : 'Opcional' }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <form method="POST" action="{{ route('admin.capacitaciones.materiales.orden', [$capacitacion, $material]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="direccion" value="subir">
                                <button type="submit" class="text-gray-500 hover:text-cybertec-blue">↑</button>
                            </form>
                            <form method="POST" action="{{ route('admin.capacitaciones.materiales.orden', [$capacitacion, $material]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="direccion" value="bajar">
                                <button type="submit" class="text-gray-500 hover:text-cybertec-blue">↓</button>
                            </form>
                            <form method="POST" action="{{ route('admin.capacitaciones.materiales.destroy', [$capacitacion, $material]) }}"
                                  onsubmit="return confirm('¿Quitar este material de la capacitación?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-600 hover:underline">Quitar</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-400">Sin materiales agregados todavía.</p>
                @endforelse
            </div>

            <h3 class="text-xs font-semibold text-gray-500 uppercase mb-2">Subir documento, diapositiva o fotografía</h3>
            <form method="POST" action="{{ route('admin.capacitaciones.materiales.store', $capacitacion) }}"
                  enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @csrf
                <input type="text" name="titulo" placeholder="Título" required
                    class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                <input type="file" name="archivo" id="material-archivo" required
                    accept=".pdf,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.bmp"
                    class="text-sm border border-gray-300 rounded-md p-1.5">

                {{-- Vista previa del archivo elegido, antes de subirlo. Imagen y PDF
                     se pueden abrir en grande (visor del layout); PowerPoint no se
                     puede dibujar en el navegador, así que solo se muestran sus datos. --}}
                <div id="material-preview" class="sm:col-span-2" hidden>
                    <div class="flex flex-col sm:flex-row gap-4 sm:items-center border border-gray-200 rounded-lg p-3">
                        <div id="material-marco" class="relative shrink-0 w-full sm:w-56 aspect-video rounded-md overflow-hidden"
                             style="background:#f3f4f6">
                            <img id="material-imagen" alt="Vista previa del material" hidden
                                 class="absolute inset-0 w-full h-full object-contain">
                            <div id="material-icono" class="absolute inset-0" hidden>
                                <div class="h-full flex flex-col items-center justify-center gap-1 text-xs font-semibold" style="color:#374151">
                                    <svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/></svg>
                                    <span id="material-extension"></span>
                                </div>
                            </div>
                            <span class="ampliable__lupa" aria-hidden="true" hidden>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.2-4.2M11 8.5v5M8.5 11h5"/></svg>
                            </span>
                        </div>
                        <div class="min-w-0 text-sm">
                            <p id="material-nombre" class="font-medium truncate"></p>
                            <p id="material-detalle" class="text-xs text-gray-500 mt-0.5"></p>
                            <div class="flex flex-wrap gap-3 mt-2 text-xs">
                                <button type="button" id="material-ampliar" class="text-cybertec-blue underline" hidden></button>
                                <button type="button" id="material-quitar" class="text-gray-500 underline">Quitar el archivo elegido</button>
                            </div>
                        </div>
                    </div>
                </div>
                <p id="material-error" class="sm:col-span-2 text-xs" style="color:#f87171" hidden></p>
                <label class="flex items-center gap-2 text-sm text-gray-600 sm:col-span-2">
                    <input type="checkbox" name="obligatorio" value="1" class="rounded border-gray-300">
                    Obligatorio
                </label>
                <div class="sm:col-span-2">
                    <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                        Subir material
                    </button>
                </div>
            </form>
            <p class="text-xs text-gray-400 mt-2">
                Formatos admitidos: PDF, PowerPoint e imágenes (JPG, PNG, GIF, BMP). Máximo 20 MB. Los documentos deben subirse en PDF para poder verse en línea.
            </p>
            <script>
                (function () {
                    const entrada = document.getElementById('material-archivo');
                    const caja = document.getElementById('material-preview');
                    const marco = document.getElementById('material-marco');
                    const imagen = document.getElementById('material-imagen');
                    const icono = document.getElementById('material-icono');
                    const extension = document.getElementById('material-extension');
                    const lupa = marco.querySelector('.ampliable__lupa');
                    const nombre = document.getElementById('material-nombre');
                    const detalle = document.getElementById('material-detalle');
                    const ampliar = document.getElementById('material-ampliar');
                    const quitar = document.getElementById('material-quitar');
                    const error = document.getElementById('material-error');
                    const MAX_BYTES = 20 * 1024 * 1024;
                    const TIPOS = {
                        pdf: ['pdf', 'Documento PDF'],
                        ppt: ['ppt', 'Diapositivas de PowerPoint'], pptx: ['ppt', 'Diapositivas de PowerPoint'],
                        jpg: ['imagen', 'Fotografía'], jpeg: ['imagen', 'Fotografía'], png: ['imagen', 'Fotografía'],
                        gif: ['imagen', 'Fotografía'], bmp: ['imagen', 'Fotografía'],
                    };
                    let url = null;
                    let tipo = null;

                    function peso(bytes) {
                        const kb = bytes / 1024;
                        return kb > 1024 ? (kb / 1024).toFixed(1) + ' MB' : Math.max(1, Math.round(kb)) + ' KB';
                    }

                    function limpiar() {
                        if (url) URL.revokeObjectURL(url);
                        url = null; tipo = null;
                        caja.hidden = true;
                        imagen.hidden = true; imagen.removeAttribute('src');
                        icono.hidden = true; lupa.hidden = true; ampliar.hidden = true;
                        marco.classList.remove('ampliable');
                        marco.removeAttribute('role'); marco.removeAttribute('tabindex'); marco.removeAttribute('aria-label');
                    }

                    entrada.addEventListener('change', function () {
                        limpiar();
                        error.hidden = true;
                        const archivo = entrada.files[0];
                        if (! archivo) return;

                        const ext = (archivo.name.split('.').pop() || '').toLowerCase();
                        const conocido = TIPOS[ext];
                        let problema = null;
                        if (! conocido) problema = 'Ese formato no se admite. Usa PDF, PowerPoint o una imagen (JPG, PNG, GIF, BMP).';
                        else if (archivo.size > MAX_BYTES) problema = 'El archivo pesa ' + peso(archivo.size) + '; el máximo es 20 MB.';
                        if (problema) {
                            entrada.value = '';
                            error.textContent = problema;
                            error.hidden = false;
                            return;
                        }

                        tipo = conocido[0];
                        nombre.textContent = archivo.name;
                        detalle.textContent = conocido[1] + ' · ' + peso(archivo.size);

                        if (tipo === 'ppt') {
                            icono.hidden = false;
                            extension.textContent = ext.toUpperCase();
                            detalle.textContent += ' · no se puede previsualizar aquí; el participante la descarga.';
                        } else {
                            url = URL.createObjectURL(archivo);
                            if (tipo === 'imagen') {
                                imagen.src = url;
                                imagen.hidden = false;
                                ampliar.textContent = 'Ver en grande';
                            } else {
                                icono.hidden = false;
                                extension.textContent = 'PDF';
                                ampliar.textContent = 'Abrir el PDF en grande';
                            }
                            ampliar.hidden = false;
                            lupa.hidden = false;
                            marco.classList.add('ampliable');
                            marco.setAttribute('role', 'button');
                            marco.tabIndex = 0;
                            marco.setAttribute('aria-label', ampliar.textContent);
                        }
                        caja.hidden = false;
                    });

                    function abrir() {
                        if (! url) return;
                        window.abrirVisor({ url, tipo: tipo === 'pdf' ? 'pdf' : 'imagen', titulo: entrada.files[0]?.name || '' });
                    }
                    marco.addEventListener('click', abrir);
                    marco.addEventListener('keydown', (e) => {
                        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); abrir(); }
                    });
                    ampliar.addEventListener('click', abrir);
                    quitar.addEventListener('click', () => { entrada.value = ''; limpiar(); });
                })();
            </script>
        </div>
    @endif
@endsection
