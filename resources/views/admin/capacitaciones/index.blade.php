@extends('layouts.admin')

@section('titulo', 'Capacitaciones')

@section('contenido')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">Capacitaciones</h1>
        @can('create', \App\Models\Capacitacion::class)
            <a href="{{ route('admin.capacitaciones.create') }}"
               class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                + Nueva capacitación
            </a>
        @endcan
    </div>

    @if ($areas->isNotEmpty() || $empresas->isNotEmpty())
        <form method="GET" class="mb-6 flex flex-wrap gap-3">
            @if ($empresas->isNotEmpty())
                <select name="empresa_id" onchange="this.form.submit()"
                    class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                    <option value="">Todas las empresas</option>
                    @foreach ($empresas as $empresa)
                        <option value="{{ $empresa->id }}" @selected(request('empresa_id') == $empresa->id)>
                            {{ $empresa->nombre }}
                        </option>
                    @endforeach
                </select>
            @endif
            @if ($areas->isNotEmpty())
                <select name="area_id" onchange="this.form.submit()"
                    class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                    <option value="">Todas las áreas</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected(request('area_id') == $area->id)>
                            {{ $area->nombre }}
                        </option>
                    @endforeach
                </select>
            @endif
        </form>
    @endif

    @forelse ($porArea as $area => $items)
        <div class="mb-6">
            <h2 class="text-sm font-semibold text-cybertec-navy mb-2">
                {{ $area }} <span class="text-xs text-gray-400 font-normal">({{ $items->count() }})</span>
            </h2>
            <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600 text-left">
                        <tr>
                            <th class="px-4 py-3">Nombre</th>
                            @if ($empresas->isNotEmpty())
                                <th class="px-4 py-3">Empresa</th>
                            @endif
                            <th class="px-4 py-3">Categoría</th>
                            <th class="px-4 py-3">Vigencia</th>
                            <th class="px-4 py-3">Estado</th>
                            <th class="px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($items as $capacitacion)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-12 aspect-video rounded bg-gray-100 flex items-center justify-center overflow-hidden shrink-0">
                                            @if ($capacitacion->imagen_portada_path)
                                                <img src="{{ route('capacitaciones.portada', $capacitacion) }}" alt="" class="w-full h-full object-cover">
                                            @else
                                                <span class="text-gray-300 text-xs">📚</span>
                                            @endif
                                        </div>
                                        <span>{{ $capacitacion->nombre }}</span>
                                    </div>
                                </td>
                                @if ($empresas->isNotEmpty())
                                    <td class="px-4 py-3 text-gray-500">{{ $capacitacion->empresa->nombre }}</td>
                                @endif
                                <td class="px-4 py-3 text-gray-500">{{ $capacitacion->categoria ?? '—' }}</td>
                                <td class="px-4 py-3 text-gray-500 text-xs">
                                    {{ optional($capacitacion->fecha_inicio)->format('d/m/Y') ?? 'Sin inicio' }}
                                    —
                                    {{ optional($capacitacion->fecha_fin)->format('d/m/Y') ?? 'Sin fin' }}
                                </td>
                                <td class="px-4 py-3">
                                    <span @class([
                                        'px-2 py-1 rounded-full text-xs font-medium',
                                        'bg-gray-100 text-gray-600' => $capacitacion->estado === 'borrador',
                                        'bg-green-100 text-green-700' => $capacitacion->estado === 'publicada',
                                        'bg-yellow-100 text-yellow-700' => $capacitacion->estado === 'pausada',
                                        'bg-red-100 text-red-700' => in_array($capacitacion->estado, ['cerrada', 'archivada']),
                                    ])>
                                        {{ ucfirst($capacitacion->estado) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.capacitaciones.edit', $capacitacion) }}" class="text-cybertec-blue hover:underline">Ver / Editar</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 px-4 py-6 text-center text-gray-400">
            Sin capacitaciones todavía.
        </div>
    @endforelse
@endsection
