@extends('layouts.admin')

@section('titulo', 'Áreas')

@section('contenido')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">Áreas</h1>

        @can('create', \App\Models\Area::class)
            <a href="{{ route('admin.areas.create') }}"
               class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                + Nueva área
            </a>
        @endcan
    </div>

    @if ($empresas->isNotEmpty())
        <form method="GET" class="mb-4">
            <select name="empresa_id" onchange="this.form.submit()"
                class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                <option value="">Todas las empresas</option>
                @foreach ($empresas as $empresa)
                    <option value="{{ $empresa->id }}" @selected(request('empresa_id') == $empresa->id)>
                        {{ $empresa->nombre }}
                    </option>
                @endforeach
            </select>
        </form>
    @endif

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-left">
                <tr>
                    <th class="px-4 py-3">Nombre</th>
                    @if ($empresas->isNotEmpty())
                        <th class="px-4 py-3">Empresa</th>
                    @endif
                    <th class="px-4 py-3">Categoría</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($areas as $area)
                    <tr>
                        <td class="px-4 py-3">{{ $area->nombre }}</td>
                        @if ($empresas->isNotEmpty())
                            <td class="px-4 py-3 text-gray-500">{{ $area->empresa->nombre }}</td>
                        @endif
                        <td class="px-4 py-3 text-gray-500">{{ $area->categoria ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span @class([
                                'px-2 py-1 rounded-full text-xs font-medium',
                                'bg-green-100 text-green-700' => $area->estado === 'activa',
                                'bg-gray-100 text-gray-600' => $area->estado === 'inactiva',
                            ])>
                                {{ ucfirst($area->estado) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-3">
                            @can('update', $area)
                                <a href="{{ route('admin.areas.edit', $area) }}" class="text-cybertec-blue hover:underline">Editar</a>
                                <form action="{{ route('admin.areas.alternar-estado', $area) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-cybertec-blue hover:underline">
                                        {{ $area->estado === 'activa' ? 'Desactivar' : 'Activar' }}
                                    </button>
                                </form>
                            @endcan
                            @can('delete', $area)
                                <form action="{{ route('admin.areas.destroy', $area) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline"
                                        onclick="return confirm('¿Eliminar el área \'{{ $area->nombre }}\'? Los participantes, capacitaciones y evaluaciones que la tenían asignada quedarán sin área (no se elimina nada más).')">
                                        Eliminar
                                    </button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-gray-400">Sin áreas registradas todavía.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $areas->links() }}
    </div>
@endsection
