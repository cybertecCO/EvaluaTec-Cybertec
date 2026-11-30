@extends('layouts.admin')

@section('titulo', 'Informes')

@section('contenido')
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-6">Informes</h1>

    <form method="GET" action="{{ route('admin.informes.index') }}"
          class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-6 grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-6 gap-3 items-end">
        @if ($empresas->isNotEmpty())
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Empresa</label>
                <select name="empresa_id" class="w-full rounded-md border-gray-300 text-sm">
                    <option value="">Todas</option>
                    @foreach ($empresas as $empresa)
                        <option value="{{ $empresa->id }}" @selected(request('empresa_id') == $empresa->id)>{{ $empresa->nombre }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        @if ($areas->isNotEmpty())
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Área</label>
                <select name="area_id" class="w-full rounded-md border-gray-300 text-sm">
                    <option value="">Todas</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected(request('area_id') == $area->id)>{{ $area->nombre }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Evaluación</label>
            <select name="evaluacion_id" class="w-full rounded-md border-gray-300 text-sm">
                <option value="">Todas</option>
                @foreach ($evaluaciones as $evaluacion)
                    <option value="{{ $evaluacion->id }}" @selected(request('evaluacion_id') == $evaluacion->id)>{{ $evaluacion->nombre }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Capacitación</label>
            <select name="capacitacion_id" class="w-full rounded-md border-gray-300 text-sm">
                <option value="">Todas</option>
                @foreach ($capacitaciones as $capacitacion)
                    <option value="{{ $capacitacion->id }}" @selected(request('capacitacion_id') == $capacitacion->id)>{{ $capacitacion->nombre }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Estado</label>
            <select name="aprobado" class="w-full rounded-md border-gray-300 text-sm">
                <option value="">Todos</option>
                <option value="1" @selected(request('aprobado') === '1')>Aprobados</option>
                <option value="0" @selected(request('aprobado') === '0')>No aprobados</option>
            </select>
        </div>

        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Desde</label>
            <input type="date" name="fecha_desde" value="{{ request('fecha_desde') }}" class="w-full rounded-md border-gray-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Hasta</label>
            <input type="date" name="fecha_hasta" value="{{ request('fecha_hasta') }}" class="w-full rounded-md border-gray-300 text-sm">
        </div>

        <div class="sm:col-span-3 lg:col-span-6 flex flex-wrap gap-2">
            <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                Filtrar
            </button>
            <a href="{{ route('admin.informes.index') }}" class="text-sm text-gray-500 px-2 py-2">Limpiar</a>

            <div class="ml-auto flex flex-wrap gap-2">
                <a href="{{ route('admin.informes.exportar.excel', request()->query()) }}"
                    class="border border-gray-300 hover:border-cybertec-blue text-sm px-4 py-2 rounded-md">Exportar Excel</a>
                <a href="{{ route('admin.informes.exportar.csv', request()->query()) }}"
                    class="border border-gray-300 hover:border-cybertec-blue text-sm px-4 py-2 rounded-md">Exportar CSV</a>
                <a href="{{ route('admin.informes.exportar.pdf', request()->query()) }}"
                    class="border border-gray-300 hover:border-cybertec-blue text-sm px-4 py-2 rounded-md">Exportar PDF</a>
                <a href="{{ route('admin.informes.exportar.diplomas', request()->query()) }}"
                    class="border border-gray-300 hover:border-cybertec-blue text-sm px-4 py-2 rounded-md">ZIP de diplomas</a>
            </div>
        </div>
    </form>

    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-6">
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 text-center">
            <p class="text-2xl font-bold text-cybertec-navy">{{ $indicadores['total'] }}</p>
            <p class="text-xs text-gray-500">Intentos entregados</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 text-center">
            <p class="text-2xl font-bold text-green-600">{{ $indicadores['aprobados'] }}</p>
            <p class="text-xs text-gray-500">Aprobados</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 text-center">
            <p class="text-2xl font-bold text-red-600">{{ $indicadores['no_aprobados'] }}</p>
            <p class="text-xs text-gray-500">No aprobados</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 text-center">
            <p class="text-2xl font-bold text-cybertec-blue">{{ $indicadores['porcentaje_promedio'] }}%</p>
            <p class="text-xs text-gray-500">Puntaje promedio</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 text-center">
            <p class="text-2xl font-bold text-cybertec-navy">{{ $indicadores['participantes_unicos'] }}</p>
            <p class="text-xs text-gray-500">Participantes únicos</p>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-left">
                <tr>
                    <th class="px-4 py-3">Participante</th>
                    <th class="px-4 py-3">Empresa</th>
                    <th class="px-4 py-3">Evaluación</th>
                    <th class="px-4 py-3">Intento</th>
                    <th class="px-4 py-3">%</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3">Entregado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($resultados as $resultado)
                    @php($intento = $resultado->intento)
                    <tr>
                        <td class="px-4 py-3">{{ $intento->participante->nombre_completo }}</td>
                        <td class="px-4 py-3 text-gray-500">{{ $intento->empresaEnMomento->nombre }}</td>
                        <td class="px-4 py-3 text-gray-500">{{ $intento->evaluacion->nombre }}</td>
                        <td class="px-4 py-3 text-gray-500">#{{ $intento->numero_intento }}</td>
                        <td class="px-4 py-3">{{ rtrim(rtrim(number_format((float) $resultado->porcentaje, 2), '0'), '.') }}%</td>
                        <td class="px-4 py-3">
                            <span @class([
                                'px-2 py-1 rounded-full text-xs font-medium',
                                'bg-green-100 text-green-700' => $resultado->aprobado,
                                'bg-red-100 text-red-700' => ! $resultado->aprobado,
                            ])>
                                {{ $resultado->aprobado ? 'Aprobado' : 'No aprobado' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-500 text-xs">{{ optional($intento->entregado_at)->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-gray-400">Sin resultados para estos filtros.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $resultados->links() }}
    </div>
@endsection
