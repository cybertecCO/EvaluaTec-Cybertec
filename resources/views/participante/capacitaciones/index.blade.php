@extends('layouts.participante')

@section('titulo', 'Mis capacitaciones')

@section('contenido')
    <h1 class="text-lg font-semibold text-cybertec-acento mb-4">Mis capacitaciones</h1>

    @if ($porArea->isEmpty())
        <p class="text-sm text-gray-400 text-center py-10">
            @if ($tieneAreas)
                No tienes capacitaciones asignadas por ahora.
            @else
                Tu cuenta no tiene ningún área asignada, así que todavía no puedes ver capacitaciones. Contacta a tu administrador.
            @endif
        </p>
    @else
        @foreach ($porArea as $nombreArea => $capacitaciones)
            <div class="mb-6">
                <h2 class="text-sm font-semibold text-cybertec-navy mb-2">
                    {{ $nombreArea }} <span class="text-xs text-gray-400 font-normal">({{ $capacitaciones->count() }})</span>
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ($capacitaciones as $capacitacion)
                        <a href="{{ route('participante.capacitaciones.show', $capacitacion) }}"
                           class="block bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden hover:border-cybertec-acento transition">
                            <div class="aspect-video bg-gray-100 flex items-center justify-center">
                                @if ($capacitacion->imagen_portada_path)
                                    <img src="{{ route('capacitaciones.portada', $capacitacion) }}" alt="{{ $capacitacion->nombre }}"
                                         class="w-full h-full object-cover">
                                @else
                                    <span class="text-3xl text-gray-300">📚</span>
                                @endif
                            </div>
                            <div class="p-4">
                                <p class="text-sm font-medium">{{ $capacitacion->nombre }}</p>
                                <p class="text-xs text-gray-500">{{ $capacitacion->categoria ?? 'General' }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    @endif
@endsection
