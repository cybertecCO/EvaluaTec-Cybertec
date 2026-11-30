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
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Fecha de inicio</label>
        <input type="date" name="fecha_inicio" value="{{ old('fecha_inicio', optional($capacitacion?->fecha_inicio)->format('Y-m-d')) }}"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Fecha de fin</label>
        <input type="date" name="fecha_fin" value="{{ old('fecha_fin', optional($capacitacion?->fecha_fin)->format('Y-m-d')) }}"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>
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
        @if ($capacitacion?->imagen_portada_path)
            <img src="{{ route('capacitaciones.portada', $capacitacion) }}" alt="Miniatura actual"
                 class="w-40 aspect-video object-cover rounded-md border border-gray-200 mb-2">
        @endif
        <input type="file" name="imagen_portada" accept=".jpg,.jpeg,.png,.webp"
            class="w-full text-sm border border-gray-300 rounded-md p-1.5">
        <p class="text-xs text-gray-400 mt-1">JPG, PNG o WEBP, máx. 5 MB. Se recorta y ajusta automáticamente a una miniatura 16:9.</p>
    </div>
</div>

<div class="mt-6">
    <button type="submit" @disabled($sinAreasDisponibles)
        class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md disabled:opacity-40 disabled:cursor-not-allowed">
        Guardar
    </button>
    <a href="{{ route('admin.capacitaciones.index') }}" class="text-sm text-gray-500 ml-3">Cancelar</a>
</div>
