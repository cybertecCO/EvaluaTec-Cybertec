@php($capacitacion = $capacitacion ?? null)
@php($sinAreasDisponibles = (! isset($areas) || $areas->isEmpty()) && (! isset($empresas) || $empresas->isEmpty()))

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium text-gray-700 mb-1">Nombre</label>
        <input type="text" name="nombre" value="{{ old('nombre', $capacitacion?->nombre) }}" required
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Categoría</label>
        <input type="text" name="categoria" value="{{ old('categoria', $capacitacion?->categoria) }}"
            placeholder="Solo informativo, texto libre"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>

    @if (isset($empresas) && $empresas->isNotEmpty())
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Empresa</label>
            <select name="empresa_id" id="selector-empresa" required class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
                <option value="">Seleccione una empresa</option>
                @foreach ($empresas as $empresa)
                    <option value="{{ $empresa->id }}" @selected((int) old('empresa_id', $capacitacion?->empresa_id) === $empresa->id)>
                        {{ $empresa->nombre }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif

    @if (! $sinAreasDisponibles)
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Área</label>
            <select name="area_id" id="selector-area" required class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
                <option value="">Seleccione un área</option>
                @foreach (($areas ?? collect()) as $area)
                    <option value="{{ $area->id }}" @selected((int) old('area_id', $capacitacion?->area_id) === $area->id)>
                        {{ $area->nombre }}
                    </option>
                @endforeach
            </select>
        </div>

        @if (isset($empresas) && $empresas->isNotEmpty())
            <script>
                // El súper admin elige la empresa en este mismo formulario, así
                // que sus áreas (ya cargadas de antemano por empresa) se
                // recargan aquí en el navegador en vez de necesitar una
                // petición nueva o mostrar un selector de área vacío/fijo.
                (function () {
                    const AREAS_POR_EMPRESA = @json($empresas->mapWithKeys(fn ($empresa) => [
                        $empresa->id => $empresa->areas->map(fn ($area) => ['id' => $area->id, 'nombre' => $area->nombre])->values(),
                    ]));
                    const areaSeleccionadaInicial = {{ (int) old('area_id', $capacitacion?->area_id ?? 0) }};
                    const selectorEmpresa = document.getElementById('selector-empresa');
                    const selectorArea = document.getElementById('selector-area');

                    function actualizarAreas() {
                        const areas = AREAS_POR_EMPRESA[selectorEmpresa.value] || [];
                        selectorArea.innerHTML = '<option value="">Seleccione un área</option>';
                        areas.forEach((area) => {
                            const opcion = document.createElement('option');
                            opcion.value = area.id;
                            opcion.textContent = area.nombre;
                            opcion.selected = area.id === areaSeleccionadaInicial;
                            selectorArea.appendChild(opcion);
                        });
                    }

                    selectorEmpresa.addEventListener('change', actualizarAreas);

                    if (selectorEmpresa.value) {
                        actualizarAreas();
                    }
                })();
            </script>
        @endif
    @else
        <div class="sm:col-span-2 bg-yellow-50 border border-yellow-200 rounded-md p-4 text-sm text-yellow-800">
            Todavía no has creado ninguna área para tu empresa.
            <a href="{{ route('admin.areas.create') }}" class="underline font-medium">Crea una primero</a>
            — toda capacitación debe pertenecer a un área.
        </div>
    @endif
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium text-gray-700 mb-1">Descripción</label>
        <textarea name="descripcion" rows="2" class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">{{ old('descripcion', $capacitacion?->descripcion) }}</textarea>
    </div>
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium text-gray-700 mb-1">Instrucciones</label>
        <textarea name="instrucciones" rows="2" class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">{{ old('instrucciones', $capacitacion?->instrucciones) }}</textarea>
    </div>
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium text-gray-700 mb-1">Miniatura (imagen alusiva al curso)</label>
        @php($urlPortadaActual = $capacitacion?->imagen_portada_path ? route('capacitaciones.portada', $capacitacion) : null)
        <div class="flex flex-col sm:flex-row gap-4 sm:items-start">
            {{-- Vista previa fiel a la miniatura final: 16:9, la imagen completa
                 centrada y los bordes sobrantes en gris claro (igual que
                 ServicioMiniaturas::generarMiniatura). --}}
            <figure class="shrink-0 w-full sm:w-64">
                <div id="portada-marco" class="relative aspect-video rounded-lg overflow-hidden border border-gray-200 {{ $urlPortadaActual ? 'ampliable' : '' }}"
                     @if ($urlPortadaActual) role="button" tabindex="0" aria-label="Ver la miniatura en grande" @endif
                     style="background:{{ $urlPortadaActual ? '#f3f4f6' : 'transparent' }}">
                    <img id="portada-preview" alt="Vista previa de la miniatura"
                         src="{{ $urlPortadaActual }}" @if (! $urlPortadaActual) hidden @endif
                         class="absolute inset-0 w-full h-full object-contain">
                    <span class="ampliable__lupa" aria-hidden="true" @if (! $urlPortadaActual) hidden @endif>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.2-4.2M11 8.5v5M8.5 11h5"/></svg>
                    </span>
                    {{-- [hidden] va en un contenedor sin display propio; con la
                         clase flex en el mismo elemento no se ocultaría. --}}
                    <div id="portada-vacia" @if ($urlPortadaActual) hidden @endif class="absolute inset-0">
                      <div class="h-full flex flex-col items-center justify-center gap-1 text-xs text-gray-400 border-2 border-dashed border-gray-300 rounded-lg">
                        <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10" r="1.5"/><path d="M21 16l-5-5-8 8"/></svg>
                        Sin miniatura
                      </div>
                    </div>
                </div>
                <figcaption id="portada-estado" class="text-xs text-gray-400 mt-1.5">
                    {{ $urlPortadaActual ? 'Miniatura actual' : 'Así se verá en la tarjeta del curso' }}
                </figcaption>
            </figure>

            <div class="flex-1 min-w-0">
                <input type="file" name="imagen_portada" id="portada-archivo" accept=".jpg,.jpeg,.png,.webp"
                    class="w-full text-sm border border-gray-300 rounded-md p-1.5">
                <p class="text-xs text-gray-400 mt-1">
                    JPG, PNG o WEBP, máx. 5 MB. Se ajusta a formato 16:9; si la imagen tiene otra proporción, los bordes sobrantes quedan en gris claro.
                </p>
                <p id="portada-error" class="text-xs mt-1" style="color:#f87171" hidden></p>
                <button type="button" id="portada-quitar" hidden class="text-xs text-gray-500 underline mt-2">
                    Quitar la imagen elegida
                </button>
            </div>
        </div>

        <script>
            (function () {
                const entrada = document.getElementById('portada-archivo');
                const imagen = document.getElementById('portada-preview');
                const vacia = document.getElementById('portada-vacia');
                const marco = document.getElementById('portada-marco');
                const estado = document.getElementById('portada-estado');
                const error = document.getElementById('portada-error');
                const quitar = document.getElementById('portada-quitar');
                const urlActual = @json($urlPortadaActual);
                const MAX_BYTES = 5 * 1024 * 1024;
                const TIPOS = ['image/jpeg', 'image/png', 'image/webp'];
                let urlTemporal = null;

                function mostrar(url, texto) {
                    if (urlTemporal && urlTemporal !== url) { URL.revokeObjectURL(urlTemporal); urlTemporal = null; }
                    imagen.hidden = ! url;
                    vacia.hidden = !! url;
                    // Gris claro solo con imagen: es el relleno real de la miniatura.
                    marco.style.background = url ? '#f3f4f6' : 'transparent';
                    // Con imagen el recuadro se puede ampliar (clic o Enter).
                    marco.classList.toggle('ampliable', !! url);
                    marco.querySelector('.ampliable__lupa').hidden = ! url;
                    if (url) {
                        marco.setAttribute('role', 'button');
                        marco.tabIndex = 0;
                        marco.setAttribute('aria-label', 'Ver la miniatura en grande');
                    } else {
                        marco.removeAttribute('role');
                        marco.removeAttribute('tabindex');
                        marco.removeAttribute('aria-label');
                    }
                    if (url) imagen.src = url; else imagen.removeAttribute('src');
                    estado.textContent = texto;
                }

                function restaurar() {
                    entrada.value = '';
                    quitar.hidden = true;
                    mostrar(urlActual, urlActual ? 'Miniatura actual' : 'Así se verá en la tarjeta del curso');
                }

                entrada.addEventListener('change', function () {
                    const archivo = entrada.files[0];
                    error.hidden = true;
                    if (! archivo) { restaurar(); return; }

                    let problema = null;
                    if (! TIPOS.includes(archivo.type)) problema = 'Ese archivo no es una imagen JPG, PNG o WEBP.';
                    else if (archivo.size > MAX_BYTES) problema = 'La imagen pesa ' + (archivo.size / 1048576).toFixed(1) + ' MB; el máximo es 5 MB.';

                    if (problema) {
                        error.textContent = problema;
                        error.hidden = false;
                        restaurar();
                        return;
                    }

                    urlTemporal = URL.createObjectURL(archivo);
                    const kb = archivo.size / 1024;
                    mostrar(urlTemporal, 'Nueva miniatura · ' + (kb > 1024 ? (kb / 1024).toFixed(1) + ' MB' : Math.round(kb) + ' KB') + ' · se guarda al darle Guardar');
                    quitar.hidden = false;
                });

                quitar.addEventListener('click', restaurar);

                function ampliar() {
                    if (! imagen.hidden && imagen.src) window.abrirVisor({ url: imagen.src, titulo: 'Miniatura del curso' });
                }
                marco.addEventListener('click', ampliar);
                marco.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); ampliar(); }
                });
            })();
        </script>
    </div>
</div>

@if ($puedeEditar ?? true)
    <div class="mt-6">
        @include('admin.capacitaciones._contenido', ['capacitacion' => $capacitacion ?? null])
    </div>
@endif

<div class="mt-6">
    <button type="submit" @disabled($sinAreasDisponibles)
        class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md disabled:opacity-40 disabled:cursor-not-allowed">
        Guardar
    </button>
    <a href="{{ route('admin.capacitaciones.index') }}" class="text-sm text-gray-500 ml-3">Cancelar</a>
</div>
