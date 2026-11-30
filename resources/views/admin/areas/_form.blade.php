@php($area = $area ?? null)

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    @if (isset($empresas) && $empresas->isNotEmpty())
        <div class="sm:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1">Empresa</label>
            <select name="empresa_id" required class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
                <option value="">Seleccione una empresa</option>
                @foreach ($empresas as $empresa)
                    <option value="{{ $empresa->id }}" @selected((int) old('empresa_id', $area?->empresa_id) === $empresa->id)>
                        {{ $empresa->nombre }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Nombre del área</label>
        <input type="text" name="nombre" value="{{ old('nombre', $area?->nombre) }}" required
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Categoría (opcional)</label>
        <input type="text" name="categoria" value="{{ old('categoria', $area?->categoria) }}"
            placeholder="p. ej. Operativa, Administrativa, Seguridad"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>
</div>

<div class="mt-6">
    <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
        Guardar
    </button>
    <a href="{{ route('admin.areas.index') }}" class="text-sm text-gray-500 ml-3">Cancelar</a>
</div>
