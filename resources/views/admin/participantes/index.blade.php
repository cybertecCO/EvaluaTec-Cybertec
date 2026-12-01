@extends('layouts.admin')

@section('titulo', 'Participantes')

@section('contenido')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">Participantes</h1>
        <div class="space-x-2">
            @can('importar', \App\Models\Participante::class)
                <a href="{{ route('admin.participantes.importar.formulario') }}"
                   class="border border-cybertec-navy text-cybertec-navy text-sm px-4 py-2 rounded-md hover:bg-gray-50">
                    Importar
                </a>
            @endcan
            @can('create', \App\Models\Participante::class)
                <a href="{{ route('admin.participantes.create') }}"
                   class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                    + Nuevo participante
                </a>
            @endcan
        </div>
    </div>

    <form method="GET" class="flex flex-wrap items-end gap-3 mb-4">
        <div>
            <label class="block text-xs text-gray-500 mb-1">Buscar</label>
            <input type="text" name="buscar" value="{{ request('buscar') }}" placeholder="Nombre, documento o correo"
                class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
        </div>
        @if ($empresas->isNotEmpty())
            <div>
                <label class="block text-xs text-gray-500 mb-1">Empresa</label>
                <select name="empresa_id" class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                    <option value="">Todas</option>
                    @foreach ($empresas as $empresa)
                        <option value="{{ $empresa->id }}" @selected(request('empresa_id') == $empresa->id)>{{ $empresa->nombre }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        @if (request()->boolean('sin_area'))
            <input type="hidden" name="sin_area" value="1">
        @endif
        <button type="submit" class="text-sm bg-gray-100 hover:bg-gray-200 px-4 py-2 rounded-md">Filtrar</button>
    </form>

    @if (request()->boolean('sin_area'))
        <div class="mb-4 flex flex-wrap items-center gap-3 rounded-lg bg-yellow-50 border border-yellow-200 text-yellow-800 px-4 py-3 text-sm">
            <span>Mostrando solo participantes <strong>sin área asignada</strong>: no ven ninguna capacitación hasta que se les asigne una.</span>
            <a href="{{ route('admin.participantes.index', request()->except('sin_area', 'page')) }}" class="underline">Quitar filtro</a>
        </div>
    @endif

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-left">
                <tr>
                    <th class="px-4 py-3">Nombre</th>
                    <th class="px-4 py-3">Documento</th>
                    <th class="px-4 py-3">Empresa</th>
                    <th class="px-4 py-3">Áreas</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($participantes as $participante)
                    <tr>
                        <td class="px-4 py-3">{{ $participante->nombre_completo }}</td>
                        <td class="px-4 py-3 text-gray-500">{{ $participante->tipo_documento }} {{ $participante->numero_documento }}</td>
                        <td class="px-4 py-3">{{ $participante->empresa->nombre }}</td>
                        <td class="px-4 py-3 text-gray-500">
                            {{ $participante->areas->pluck('nombre')->implode(', ') ?: '—' }}
                        </td>
                        <td class="px-4 py-3">
                            <span @class([
                                'px-2 py-1 rounded-full text-xs font-medium',
                                'bg-green-100 text-green-700' => $participante->estado === 'activo',
                                'bg-gray-100 text-gray-600' => $participante->estado === 'inactivo',
                            ])>
                                {{ ucfirst($participante->estado) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-3">
                            @can('update', $participante)
                                <a href="{{ route('admin.participantes.edit', $participante) }}" class="text-cybertec-blue hover:underline">Editar</a>
                                <form action="{{ route('admin.participantes.alternar-estado', $participante) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-gray-500 hover:underline">
                                        {{ $participante->estado === 'activo' ? 'Desactivar' : 'Activar' }}
                                    </button>
                                </form>
                            @else
                                <span class="text-gray-300 text-xs">Solo lectura</span>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-gray-400">Sin participantes registrados todavía.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $participantes->links() }}
    </div>
@endsection
