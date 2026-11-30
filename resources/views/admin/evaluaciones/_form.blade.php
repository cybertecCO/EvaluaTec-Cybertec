@php($evaluacion = $evaluacion ?? null)

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium text-gray-700 mb-1">Nombre</label>
        <input type="text" name="nombre" value="{{ old('nombre', $evaluacion?->nombre) }}" required
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>

    @if (isset($empresas) && $empresas->isNotEmpty())
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Empresa</label>
            <select name="empresa_id" required class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
                <option value="">Seleccione una empresa</option>
                @foreach ($empresas as $empresa)
                    <option value="{{ $empresa->id }}" @selected((int) old('empresa_id', $evaluacion?->empresa_id) === $empresa->id)>
                        {{ $empresa->nombre }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif

    @if (isset($areas) && $areas->isNotEmpty())
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Área (opcional)</label>
            <select name="area_id" class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
                <option value="">Toda la empresa</option>
                @foreach ($areas as $area)
                    <option value="{{ $area->id }}" @selected((int) old('area_id', $evaluacion?->area_id) === $area->id)>
                        {{ $area->nombre }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Capacitación relacionada (opcional)</label>
        <select name="capacitacion_id" class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
            <option value="">— Ninguna —</option>
            @foreach ($capacitaciones as $capacitacion)
                <option value="{{ $capacitacion->id }}" @selected(old('capacitacion_id', $evaluacion?->capacitacion_id) == $capacitacion->id)>
                    {{ $capacitacion->nombre }}{{ $capacitacion->relationLoaded('empresa') ? " — {$capacitacion->empresa->nombre}" : '' }}
                </option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Banco de preguntas</label>
        <select name="banco_id" required {{ $evaluacion ? 'disabled' : '' }}
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
            @foreach ($bancos as $banco)
                <option value="{{ $banco->id }}" @selected(old('banco_id', $evaluacion?->banco_id) == $banco->id)>
                    {{ $banco->nombre }}{{ $banco->relationLoaded('empresa') ? " — {$banco->empresa->nombre}" : '' }}
                    ({{ $banco->preguntas_activas_count ?? 0 }} preguntas activas)
                </option>
            @endforeach
        </select>
        @if ($evaluacion)
            <input type="hidden" name="banco_id" value="{{ $evaluacion->banco_id }}">
            <p class="text-xs text-gray-400 mt-1">El banco no se puede cambiar una vez creada la evaluación.</p>
        @endif
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Categoría</label>
        <input type="text" name="categoria" value="{{ old('categoria', $evaluacion?->categoria) }}"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Preguntas mostradas por intento</label>
        <input type="number" name="numero_preguntas_mostradas" min="1" required
            value="{{ old('numero_preguntas_mostradas', $evaluacion?->numero_preguntas_mostradas) }}"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">% de aprobación</label>
        <input type="number" name="porcentaje_aprobacion" min="1" max="100" required
            value="{{ old('porcentaje_aprobacion', $evaluacion?->porcentaje_aprobacion ?? 80) }}"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Intentos máximos</label>
        <input type="number" name="intentos_maximos" min="1" required
            value="{{ old('intentos_maximos', $evaluacion?->intentos_maximos ?? 1) }}"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Tiempo límite (minutos, opcional)</label>
        <input type="number" name="tiempo_limite_minutos" min="1"
            value="{{ old('tiempo_limite_minutos', $evaluacion?->tiempo_limite_minutos) }}"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Fecha de inicio</label>
        <input type="date" name="fecha_inicio" value="{{ old('fecha_inicio', optional($evaluacion?->fecha_inicio)->format('Y-m-d')) }}"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Fecha de fin</label>
        <input type="date" name="fecha_fin" value="{{ old('fecha_fin', optional($evaluacion?->fecha_fin)->format('Y-m-d')) }}"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>

    <div class="sm:col-span-2">
        <label class="block text-sm font-medium text-gray-700 mb-1">Descripción</label>
        <textarea name="descripcion" rows="2" class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">{{ old('descripcion', $evaluacion?->descripcion) }}</textarea>
    </div>

    <div class="sm:col-span-2 grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm">
        <label class="flex items-center gap-2">
            <input type="checkbox" name="orden_preguntas_aleatorio" value="1" class="rounded border-gray-300"
                @checked(old('orden_preguntas_aleatorio', $evaluacion?->orden_preguntas_aleatorio ?? true))>
            Preguntas en orden aleatorio
        </label>
        <label class="flex items-center gap-2">
            <input type="checkbox" name="orden_opciones_aleatorio" value="1" class="rounded border-gray-300"
                @checked(old('orden_opciones_aleatorio', $evaluacion?->orden_opciones_aleatorio ?? true))>
            Opciones en orden aleatorio
        </label>
        <label class="flex items-center gap-2">
            <input type="checkbox" name="permite_regresar" value="1" class="rounded border-gray-300"
                @checked(old('permite_regresar', $evaluacion?->permite_regresar ?? false))>
            Permite regresar a preguntas anteriores
        </label>
        <label class="flex items-center gap-2">
            <input type="checkbox" name="mostrar_puntaje" value="1" class="rounded border-gray-300"
                @checked(old('mostrar_puntaje', $evaluacion?->mostrar_puntaje ?? true))>
            Muestra puntaje al finalizar
        </label>
        <label class="flex items-center gap-2">
            <input type="checkbox" name="mostrar_respuestas_correctas" value="1" class="rounded border-gray-300"
                @checked(old('mostrar_respuestas_correctas', $evaluacion?->mostrar_respuestas_correctas ?? false))>
            Muestra respuestas correctas al finalizar
        </label>
    </div>
</div>

<div class="mt-6">
    <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
        Guardar
    </button>
    <a href="{{ route('admin.evaluaciones.index') }}" class="text-sm text-gray-500 ml-3">Cancelar</a>
</div>
