@extends('layouts.admin')

@section('titulo', 'Vista previa de importación')

@section('contenido')
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-4">Vista previa de importación — {{ $banco->nombre }}</h1>

    <div class="grid grid-cols-3 gap-3 mb-6">
        <div class="bg-white rounded-lg border border-gray-100 p-4 text-center">
            <p class="text-2xl font-semibold text-cybertec-navy">{{ $resumen['total'] }}</p>
            <p class="text-xs text-gray-500">Filas leídas</p>
        </div>
        <div class="bg-white rounded-lg border border-gray-100 p-4 text-center">
            <p class="text-2xl font-semibold text-green-600">{{ $resumen['crear'] }}</p>
            <p class="text-xs text-gray-500">Se crearán</p>
        </div>
        <div class="bg-white rounded-lg border border-gray-100 p-4 text-center">
            <p class="text-2xl font-semibold text-red-600">{{ $resumen['error'] }}</p>
            <p class="text-xs text-gray-500">Con errores (se omiten)</p>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden mb-6">
        <table class="w-full text-xs">
            <thead class="bg-gray-50 text-gray-500 text-left">
                <tr>
                    <th class="px-3 py-2">Fila</th>
                    <th class="px-3 py-2">Tipo</th>
                    <th class="px-3 py-2">Enunciado</th>
                    <th class="px-3 py-2">Opciones</th>
                    <th class="px-3 py-2">Acción</th>
                    <th class="px-3 py-2">Notas</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($filas as $fila)
                    <tr>
                        <td class="px-3 py-2 text-gray-500">{{ $fila['fila'] }}</td>
                        <td class="px-3 py-2 text-gray-500">{{ str_replace('_', ' ', $fila['datos']['tipo'] ?? '—') }}</td>
                        <td class="px-3 py-2">{{ $fila['datos']['enunciado'] }}</td>
                        <td class="px-3 py-2 text-gray-500">
                            <ul class="list-disc pl-4">
                                @foreach ($fila['datos']['opciones'] as $opcion)
                                    <li class="{{ $opcion['es_correcta'] ? 'text-green-700 font-medium' : '' }}">
                                        {{ $opcion['texto'] }} @if ($opcion['es_correcta']) (correcta) @endif
                                    </li>
                                @endforeach
                            </ul>
                        </td>
                        <td class="px-3 py-2">
                            <span @class([
                                'px-2 py-0.5 rounded-full font-medium',
                                'bg-green-100 text-green-700' => $fila['accion'] === 'crear',
                                'bg-red-100 text-red-700' => $fila['accion'] === 'error',
                            ])>
                                {{ ucfirst($fila['accion']) }}
                            </span>
                        </td>
                        <td class="px-3 py-2 text-gray-500">
                            @foreach ($fila['errores'] as $error)
                                <div class="text-red-600">{{ $error }}</div>
                            @endforeach
                            @foreach ($fila['advertencias'] as $advertencia)
                                <div class="text-yellow-600">{{ $advertencia }}</div>
                            @endforeach
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <form method="POST" action="{{ route('admin.bancos-preguntas.preguntas.importar.confirmar', $banco) }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="extension" value="{{ $extension }}">
        <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md"
            @if ($resumen['crear'] === 0) disabled @endif>
            Confirmar importación ({{ $resumen['crear'] }} pregunta{{ $resumen['crear'] === 1 ? '' : 's' }})
        </button>
        <a href="{{ route('admin.bancos-preguntas.preguntas.importar.formulario', $banco) }}" class="text-sm text-gray-500 ml-3">Cancelar y subir otro archivo</a>
    </form>
@endsection
