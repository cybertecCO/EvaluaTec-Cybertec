@extends('layouts.admin')

@section('titulo', 'Evaluaciones')

@section('contenido')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">Evaluaciones</h1>
        @can('create', \App\Models\Evaluacion::class)
            <a href="{{ route('admin.evaluaciones.create') }}"
               class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                + Nueva evaluación
            </a>
        @endcan
    </div>

    @if ($areas->isNotEmpty() || $empresas->isNotEmpty())
        <form method="GET" class="mb-4 flex flex-wrap gap-3">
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

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-left">
                <tr>
                    <th class="px-4 py-3">Nombre</th>
                    @if ($empresas->isNotEmpty())
                        <th class="px-4 py-3">Empresa</th>
                    @endif
                    <th class="px-4 py-3">Banco</th>
                    <th class="px-4 py-3">% aprobación</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($evaluaciones as $evaluacion)
                    <tr>
                        <td class="px-4 py-3">{{ $evaluacion->nombre }}</td>
                        @if ($empresas->isNotEmpty())
                            <td class="px-4 py-3 text-gray-500">{{ $evaluacion->empresa->nombre }}</td>
                        @endif
                        <td class="px-4 py-3 text-gray-500">{{ $evaluacion->banco?->nombre }}</td>
                        <td class="px-4 py-3 text-gray-500">{{ $evaluacion->porcentaje_aprobacion }}%</td>
                        <td class="px-4 py-3">
                            <span @class([
                                'px-2 py-1 rounded-full text-xs font-medium',
                                'bg-gray-100 text-gray-600' => $evaluacion->estado === 'borrador',
                                'bg-green-100 text-green-700' => $evaluacion->estado === 'publicada',
                                'bg-yellow-100 text-yellow-700' => $evaluacion->estado === 'pausada',
                                'bg-red-100 text-red-700' => in_array($evaluacion->estado, ['cerrada', 'archivada']),
                            ])>
                                {{ ucfirst($evaluacion->estado) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.evaluaciones.edit', $evaluacion) }}" class="text-cybertec-blue hover:underline">Ver / Editar</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-gray-400">Sin evaluaciones todavía.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $evaluaciones->links() }}
    </div>
@endsection
