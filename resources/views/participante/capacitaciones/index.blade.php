@extends('layouts.portal')

@section('titulo', 'Mis capacitaciones')

@php
    $total = $porArea->flatten(1)->count();
    $completas = $avance->where('completa', true)->count();
@endphp

@section('contenido')
    <header class="page-head">
        <div>
            <h1>Mis capacitaciones</h1>
            <p>Mira los videos y materiales de cada capacitación para habilitar su evaluación.</p>
        </div>
        @if ($total > 0)
            <div class="page-head-stat">
                <strong>{{ $completas }}<small>/ {{ $total }}</small></strong>
                <span>completadas</span>
            </div>
        @endif
    </header>

    @if ($porArea->isEmpty())
        <section class="glass block empty-state">
            <span class="empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/></svg>
            </span>
            <h2>{{ $tieneAreas ? 'Aún no tienes capacitaciones' : 'Tu cuenta no tiene un área asignada' }}</h2>
            <p>
                @if ($tieneAreas)
                    Cuando tu empresa te asigne una capacitación, aparecerá aquí.
                @else
                    Pídele a tu administrador que te asigne un área para ver tus capacitaciones.
                @endif
            </p>
        </section>
    @else
        @foreach ($porArea as $nombreArea => $capacitaciones)
            <section class="group">
                <h2 class="group-title">{{ $nombreArea }} <span>{{ $capacitaciones->count() }}</span></h2>

                <div class="course-grid">
                    @foreach ($capacitaciones as $capacitacion)
                        @php($a = $avance[$capacitacion->id])
                        <a class="course-card glass" href="{{ route('participante.capacitaciones.show', $capacitacion) }}">
                            <span class="course-card-cover">
                                @if ($capacitacion->imagen_portada_path)
                                    <img src="{{ route('capacitaciones.portada', $capacitacion) }}" alt="" loading="lazy">
                                @else
                                    <span class="cover-fallback" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/></svg>
                                    </span>
                                @endif
                                <span @class(['chip', 'course-card-chip', 'chip-ok' => $a['completa'], 'chip-lit' => ! $a['completa'] && $a['hechos'] > 0, 'chip-muted' => $a['hechos'] === 0 && ! $a['completa']])>
                                    {{ $a['completa'] ? 'Completada' : ($a['hechos'] > 0 ? 'En progreso' : 'Por empezar') }}
                                </span>
                            </span>
                            <span class="course-card-body">
                                <small>{{ $capacitacion->categoria ?? 'General' }}</small>
                                <strong>{{ $capacitacion->nombre }}</strong>
                                <span class="course-card-meta">
                                    <span>{{ $capacitacion->videos->count() }} {{ $capacitacion->videos->count() === 1 ? 'video' : 'videos' }}</span>
                                    @if ($capacitacion->materiales->isNotEmpty())
                                        <span>{{ $capacitacion->materiales->count() }} {{ $capacitacion->materiales->count() === 1 ? 'material' : 'materiales' }}</span>
                                    @endif
                                </span>
                                <span class="course-card-progress">
                                    <span class="bar"><span @class(['bar-fill', 'is-done' => $a['completa']]) style="--avance: {{ $a['porcentaje'] }}"></span></span>
                                    <span @class(['course-pct', 'is-done' => $a['completa']])>{{ $a['porcentaje'] }}%</span>
                                </span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
    @endif
@endsection
