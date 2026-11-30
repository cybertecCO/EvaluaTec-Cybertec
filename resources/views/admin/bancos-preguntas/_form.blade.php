@php($banco = $banco ?? null)

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Nombre</label>
        <input type="text" name="nombre" value="{{ old('nombre', $banco?->nombre) }}" required
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Capacitación relacionada (opcional)</label>
        <select name="capacitacion_id" class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
            <option value="">— Ninguna —</option>
            @foreach ($capacitaciones as $capacitacion)
                <option value="{{ $capacitacion->id }}" @selected(old('capacitacion_id', $banco?->capacitacion_id) == $capacitacion->id)>
                    {{ $capacitacion->nombre }}{{ $capacitacion->relationLoaded('empresa') ? " — {$capacitacion->empresa->nombre}" : '' }}
                </option>
            @endforeach
        </select>
    </div>

    @if (isset($empresas) && $empresas->isNotEmpty())
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Empresa</label>
            <select name="empresa_id" required class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
                <option value="">Seleccione una empresa</option>
                @foreach ($empresas as $empresa)
                    <option value="{{ $empresa->id }}" @selected((int) old('empresa_id', $banco?->empresa_id) === $empresa->id)>
                        {{ $empresa->nombre }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif
</div>

<div class="mt-6">
    <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
        Guardar
    </button>
    <a href="{{ route('admin.bancos-preguntas.index') }}" class="text-sm text-gray-500 ml-3">Cancelar</a>
</div>
