@extends('layouts.portal')

@section('titulo', 'Mis evaluaciones')

@php
    $todas = $porArea->flatten(1)->concat($generales);
    $aprobadas = $todas->filter(fn ($e) => $intentosPorEvaluacion->get($e->id, collect())->contains(fn ($i) => $i->resultado?->aprobado))->count();
@endphp

@section('contenido')
    <header class="page-head">
        <div>
            <h1>Mis evaluaciones</h1>
            <p>Cada respuesta se guarda al instante. Al entregar verás tu resultado y, si apruebas, recibirás tu diploma.</p>
        </div>
        @if ($todas->isNotEmpty())
            <div class="page-head-stat">
                <strong>{{ $aprobadas }}<small>/ {{ $todas->count() }}</small></strong>
                <span>aprobadas</span>
            </div>
        @endif
    </header>

    @if ($todas->isEmpty())
        <section class="glass block empty-state">
            <span class="empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="4" width="12" height="17" rx="2"/><path d="M9 4V3a1 1 0 011-1h4a1 1 0 011 1v1"/><path d="M9 13l2 2 4-4"/></svg>
            </span>
            <h2>No tienes evaluaciones por ahora</h2>
            <p>Cuando tu empresa publique una evaluación para ti, aparecerá aquí.</p>
        </section>
    @else
        @foreach ($porArea as $nombreArea => $evaluacionesDeArea)
            <section class="group">
                <h2 class="group-title">{{ $nombreArea }} <span>{{ $evaluacionesDeArea->count() }}</span></h2>
                <div class="eval-list">
                    @foreach ($evaluacionesDeArea as $evaluacion)
                        @include('participante.evaluaciones._tarjeta')
                    @endforeach
                </div>
            </section>
        @endforeach

        @if ($generales->isNotEmpty())
            <section class="group">
                <h2 class="group-title">Generales <span>{{ $generales->count() }}</span></h2>
                <div class="eval-list">
                    @foreach ($generales as $evaluacion)
                        @include('participante.evaluaciones._tarjeta')
                    @endforeach
                </div>
            </section>
        @endif
    @endif
@endsection
