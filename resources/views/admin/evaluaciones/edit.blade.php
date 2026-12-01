@extends('layouts.admin')

@section('titulo', 'Editar evaluación')

@section('contenido')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">{{ $evaluacion->nombre }}</h1>
        <span @class([
            'px-3 py-1 rounded-full text-xs font-medium',
            'bg-gray-100 text-gray-600' => $evaluacion->estado === 'borrador',
            'bg-green-100 text-green-700' => $evaluacion->estado === 'publicada',
            'bg-yellow-100 text-yellow-700' => $evaluacion->estado === 'pausada',
            'bg-red-100 text-red-700' => in_array($evaluacion->estado, ['cerrada', 'archivada']),
        ])>
            {{ ucfirst($evaluacion->estado) }}
        </span>
    </div>

    @if ($puedeEditar)
        <div class="flex flex-wrap gap-2 mb-6">
            @foreach (\App\Models\Evaluacion::ESTADOS as $estado)
                @if ($estado !== $evaluacion->estado)
                    <form method="POST" action="{{ route('admin.evaluaciones.estado', $evaluacion) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="estado" value="{{ $estado }}">
                        <button type="submit" @class([
                            'text-xs font-medium border rounded-full px-3 py-1.5 transition-colors',
                            'bg-gray-100 text-gray-700 border-gray-300 hover:bg-gray-200' => $estado === 'borrador',
                            'bg-green-100 text-green-700 border-green-300 hover:bg-green-200' => $estado === 'publicada',
                            'bg-yellow-100 text-yellow-700 border-yellow-300 hover:bg-yellow-200' => $estado === 'pausada',
                            'bg-orange-100 text-orange-700 border-orange-300 hover:bg-orange-200' => $estado === 'cerrada',
                            'bg-red-100 text-red-700 border-red-300 hover:bg-red-200' => $estado === 'archivada',
                        ])>
                            Marcar como {{ $estado }}
                        </button>
                    </form>
                @endif
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('admin.evaluaciones.update', $evaluacion) }}"
          class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 mb-6">
        @csrf
        @method('PUT')
        @include('admin.evaluaciones._form', ['evaluacion' => $evaluacion, 'capacitaciones' => $capacitaciones, 'bancos' => $bancos, 'empresas' => $empresas, 'areas' => $areas])
    </form>

    @if ($puedeEditar)
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 mb-6">
            <h2 class="text-sm font-semibold text-gray-700 mb-4">Banco de preguntas</h2>
            <p class="text-sm text-gray-600">
                <a href="{{ route('admin.bancos-preguntas.edit', $evaluacion->banco) }}" class="text-cybertec-blue hover:underline">
                    {{ $evaluacion->banco->nombre }}
                </a>
                — {{ $evaluacion->banco->preguntasActivas->count() }} pregunta(s) activa(s) disponibles,
                se muestran {{ $evaluacion->numero_preguntas_mostradas }} por intento.
            </p>
        </div>
    @endif
@endsection
