@extends('layouts.admin')

@section('titulo', 'Editar participante')

@section('contenido')
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-6">Editar: {{ $participante->nombre_completo }}</h1>

    <form method="POST" action="{{ route('admin.participantes.update', $participante) }}" class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
        @csrf
        @method('PUT')
        @include('admin.participantes._form', ['participante' => $participante, 'empresas' => $empresas, 'areas' => $areas])
    </form>

    @if ($participante->historial->isNotEmpty())
        <div class="mt-8">
            <h2 class="text-sm font-semibold text-gray-600 mb-2">Historial de cambios</h2>
            <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden">
                <table class="w-full text-xs">
                    <thead class="bg-gray-50 text-gray-500 text-left">
                        <tr>
                            <th class="px-3 py-2">Fecha</th>
                            <th class="px-3 py-2">Campo</th>
                            <th class="px-3 py-2">Antes</th>
                            <th class="px-3 py-2">Después</th>
                            <th class="px-3 py-2">Origen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($participante->historial as $cambio)
                            <tr>
                                <td class="px-3 py-2 text-gray-500">{{ $cambio->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-3 py-2">{{ $cambio->campo }}</td>
                                <td class="px-3 py-2 text-gray-500">{{ $cambio->valor_anterior }}</td>
                                <td class="px-3 py-2">{{ $cambio->valor_nuevo }}</td>
                                <td class="px-3 py-2 text-gray-500">{{ $cambio->origen }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
