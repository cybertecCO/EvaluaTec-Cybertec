@php($empresa = $empresa ?? null)
@php($soloLectura = $soloLectura ?? false)

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Nombre</label>
        <input type="text" name="nombre" value="{{ old('nombre', $empresa?->nombre) }}" required
            {{ $soloLectura ? 'disabled' : '' }}
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm disabled:bg-gray-50">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">NIT</label>
        <input type="text" name="nit" value="{{ old('nit', $empresa?->nit) }}" required
            {{ $soloLectura ? 'disabled' : '' }}
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm disabled:bg-gray-50">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Teléfono</label>
        <input type="text" name="telefono" value="{{ old('telefono', $empresa?->telefono) }}"
            {{ $soloLectura ? 'disabled' : '' }}
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm disabled:bg-gray-50">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Correo de contacto</label>
        <input type="email" name="email_contacto" value="{{ old('email_contacto', $empresa?->email_contacto) }}"
            {{ $soloLectura ? 'disabled' : '' }}
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm disabled:bg-gray-50">
    </div>
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium text-gray-700 mb-1">Dirección</label>
        <input type="text" name="direccion" value="{{ old('direccion', $empresa?->direccion) }}"
            {{ $soloLectura ? 'disabled' : '' }}
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm disabled:bg-gray-50">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Color primario</label>
        <input type="color" name="color_primario" value="{{ old('color_primario', $empresa?->color_primario ?? '#181D5E') }}"
            {{ $soloLectura ? 'disabled' : '' }}
            class="w-16 h-10 rounded-md border-gray-300">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">% Aprobación por defecto</label>
        <input type="number" min="0" max="100" name="porcentaje_aprobacion_default"
            value="{{ old('porcentaje_aprobacion_default', $empresa?->porcentaje_aprobacion_default ?? 80) }}"
            {{ $soloLectura ? 'disabled' : '' }}
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm disabled:bg-gray-50">
    </div>
</div>

@unless ($soloLectura)
    <div class="mt-6">
        <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
            Guardar
        </button>
        <a href="{{ route('admin.empresas.index') }}" class="text-sm text-gray-500 ml-3">Cancelar</a>
    </div>
@endunless
