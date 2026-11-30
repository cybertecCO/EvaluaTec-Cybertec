@extends('layouts.participante')

@section('titulo', 'Mis evaluaciones')

@section('contenido')
    <h1 class="text-lg font-semibold text-cybertec-acento mb-4">Mis evaluaciones</h1>

    @if ($porArea->isEmpty() && $generales->isEmpty())
        <p class="text-sm text-gray-400 text-center py-10">No tienes evaluaciones disponibles por ahora.</p>
    @else
        @foreach ($porArea as $nombreArea => $evaluacionesDeArea)
            <div class="mb-6">
                <h2 class="text-sm font-semibold text-cybertec-navy mb-2">
                    {{ $nombreArea }} <span class="text-xs text-gray-400 font-normal">({{ $evaluacionesDeArea->count() }})</span>
                </h2>
                <div class="space-y-3">
                    @foreach ($evaluacionesDeArea as $evaluacion)
                        @include('participante.evaluaciones._tarjeta')
                    @endforeach
                </div>
            </div>
        @endforeach

        @if ($generales->isNotEmpty())
            <div class="mb-6">
                <h2 class="text-sm font-semibold text-cybertec-navy mb-2">
                    Generales <span class="text-xs text-gray-400 font-normal">({{ $generales->count() }})</span>
                </h2>
                <div class="space-y-3">
                    @foreach ($generales as $evaluacion)
                        @include('participante.evaluaciones._tarjeta')
                    @endforeach
                </div>
            </div>
        @endif
    @endif
@endsection
