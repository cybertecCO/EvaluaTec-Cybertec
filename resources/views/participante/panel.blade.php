@extends('layouts.portal')

@section('titulo', 'Mi panel')

@php
    $primerNombre = explode(' ', trim($participante->nombre_completo))[0];
    $hora = (int) now()->format('G');
    $saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');

    $capacitacionesCompletas = $capacitaciones->where('completa', true)->count();
    $evaluacionesAprobadas = $evaluaciones->where('estado', 'aprobada')->count();

    // Anillo de avance: circunferencia normalizada a 100 (pathLength) para que el
    // porcentaje sea directamente el largo del trazo.
    $avance = $avanceGeneral ?? 0;

    $estadosEvaluacion = [
        'aprobada' => ['Aprobada', 'ok'],
        'disponible' => ['Lista para presentar', 'lit'],
        'en_curso' => ['En curso', 'lit'],
        'bloqueada' => ['Completa la capacitación', 'muted'],
        'sin_intentos' => ['Sin intentos', 'warn'],
        'plazo_vencido' => ['Plazo vencido', 'warn'],
    ];
@endphp

@section('contenido')

    {{-- ============ Bienvenida + avance general + siguiente paso ============ --}}
    <section class="hero-card">
        <div class="hero-text">
            <p class="hero-kicker">{{ $saludo }}</p>
            <h1>Hola, <span class="grad">{{ $primerNombre }}</span></h1>
            <p class="hero-sub">Tu espacio de capacitación en <strong>{{ rtrim($participante->empresa->nombre, '.') }}</strong>.</p>

            @if ($siguientePaso)
                <div class="next-step">
                    <span class="next-icon" aria-hidden="true">
                        @if ($siguientePaso['tipo'] === 'evaluacion')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="4" width="12" height="17" rx="2"/><path d="M9 13l2 2 4-4"/></svg>
                        @else
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M10.3 9l4.4 3-4.4 3z" fill="currentColor" stroke="none"/></svg>
                        @endif
                    </span>
                    <span class="next-copy">
                        <small>{{ $siguientePaso['titulo'] }}</small>
                        <strong>{{ $siguientePaso['detalle'] }}</strong>
                    </span>
                    <a class="btn btn-primary btn-glow" href="{{ $siguientePaso['url'] }}">
                        {{ $siguientePaso['accion'] }}
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                </div>
            @elseif ($capacitaciones->isNotEmpty())
                <div class="next-step is-done">
                    <span class="next-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4 4 10-10"/></svg>
                    </span>
                    <span class="next-copy">
                        <small>¡Todo al día!</small>
                        <strong>No tienes contenidos ni evaluaciones pendientes.</strong>
                    </span>
                </div>
            @endif
        </div>

        <div class="ring" role="img" aria-label="Avance general: {{ $avanceGeneral === null ? 'sin capacitaciones asignadas' : $avance.' por ciento' }}">
            <svg viewBox="0 0 120 120">
                <defs>
                    <linearGradient id="ring-grad" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0" stop-color="#4d8dff"/>
                        <stop offset="1" stop-color="#a585ff"/>
                    </linearGradient>
                </defs>
                <circle class="ring-track" cx="60" cy="60" r="50" pathLength="100"/>
                @if ($avance > 0)
                    <circle class="ring-fill" cx="60" cy="60" r="50" pathLength="100" style="--avance: {{ $avance }}"/>
                @endif
            </svg>
            <div class="ring-label">
                <strong>{{ $avanceGeneral === null ? '—' : $avance.'%' }}</strong>
                <small>avance general</small>
            </div>
        </div>
    </section>

    {{-- ============ Indicadores ============ --}}
    <section class="stats" aria-label="Resumen">
        <a class="stat" href="{{ route('participante.capacitaciones.index') }}">
            <span class="stat-icon is-blue" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M10.3 9l4.4 3-4.4 3z" fill="currentColor" stroke="none"/></svg>
            </span>
            <span class="stat-label">Capacitaciones</span>
            <strong class="stat-value">{{ $capacitacionesCompletas }}<small>/ {{ $capacitaciones->count() }}</small></strong>
            <span class="stat-hint">completadas</span>
        </a>
        <a class="stat" href="{{ route('participante.evaluaciones.index') }}">
            <span class="stat-icon is-violet" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="4" width="12" height="17" rx="2"/><path d="M9 13l2 2 4-4"/></svg>
            </span>
            <span class="stat-label">Evaluaciones</span>
            <strong class="stat-value">{{ $evaluacionesAprobadas }}<small>/ {{ $evaluaciones->count() }}</small></strong>
            <span class="stat-hint">aprobadas</span>
        </a>
        <a class="stat" href="{{ route('participante.certificados.index') }}">
            <span class="stat-icon is-green" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="5"/><path d="M8.5 12.5L7 21l5-2.5L17 21l-1.5-8.5"/></svg>
            </span>
            <span class="stat-label">Diplomas</span>
            <strong class="stat-value">{{ $certificados->count() }}</strong>
            <span class="stat-hint">{{ $certificados->count() === 1 ? 'obtenido' : 'obtenidos' }}</span>
        </a>
    </section>

    <div class="panel-grid">

        {{-- ============ Avance por capacitación y evaluaciones ============ --}}
        <section class="glass block">
            <header class="block-head">
                <h2>Tu avance</h2>
                <a href="{{ route('participante.capacitaciones.index') }}">Ver todas</a>
            </header>

            @forelse ($capacitaciones as $item)
                <a class="course" href="{{ route('participante.capacitaciones.show', $item['modelo']) }}">
                    <span class="course-cover" aria-hidden="true">
                        @if ($item['modelo']->imagen_portada_path)
                            <img src="{{ route('capacitaciones.portada', $item['modelo']) }}" alt="" loading="lazy">
                        @else
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/></svg>
                        @endif
                    </span>
                    <span class="course-body">
                        <span class="course-top">
                            <strong>{{ $item['modelo']->nombre }}</strong>
                            <span @class(['course-pct', 'is-done' => $item['completa']])>{{ $item['porcentaje'] }}%</span>
                        </span>
                        <span class="course-meta">
                            {{ $item['modelo']->area?->nombre }}
                            @if ($item['total'] > 0) · {{ $item['hechos'] }} de {{ $item['total'] }} contenidos obligatorios @endif
                        </span>
                        <span class="bar"><span @class(['bar-fill', 'is-done' => $item['completa']]) style="--avance: {{ $item['porcentaje'] }}"></span></span>
                    </span>
                </a>
            @empty
                <div class="empty">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/></svg>
                    <p>
                        @if ($tieneAreas)
                            Aún no tienes capacitaciones asignadas. Cuando tu empresa te asigne una, aparecerá aquí.
                        @else
                            Tu cuenta todavía no tiene un área asignada. Pídele a tu administrador que te asigne una para ver tus capacitaciones.
                        @endif
                    </p>
                </div>
            @endforelse

            @if ($evaluaciones->isNotEmpty())
                <h3 class="block-sub">Evaluaciones</h3>
                <ul class="evals">
                    @foreach ($evaluaciones as $item)
                        @php([$textoEstado, $tono] = $estadosEvaluacion[$item['estado']])
                        <li>
                            <span class="evals-name">{{ $item['modelo']->nombre }}</span>
                            <span class="chip chip-{{ $tono }}">{{ $textoEstado }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <div class="side-col">
            {{-- ============ Mi información ============ --}}
            <section class="glass block">
                <header class="block-head">
                    <h2>Mi información</h2>
                </header>
                <dl class="info">
                    <div>
                        <dt>Nombre</dt>
                        <dd>{{ $participante->nombre_completo }}</dd>
                    </div>
                    <div>
                        <dt>Documento</dt>
                        <dd class="num">{{ $participante->tipo_documento }} {{ $participante->numero_documento }}</dd>
                    </div>
                    <div>
                        <dt>Correo</dt>
                        <dd>{{ $participante->email }}</dd>
                    </div>
                    <div>
                        <dt>Empresa</dt>
                        <dd>{{ $participante->empresa->nombre }}</dd>
                    </div>
                </dl>
            </section>

            {{-- ============ Últimos diplomas ============ --}}
            <section class="glass block">
                <header class="block-head">
                    <h2>Últimos diplomas</h2>
                    @if ($certificados->isNotEmpty())
                        <a href="{{ route('participante.certificados.index') }}">Ver todos</a>
                    @endif
                </header>

                @forelse ($certificados->take(3) as $certificado)
                    <a class="diploma" href="{{ route('participante.certificados.descargar', $certificado) }}">
                        <span class="diploma-seal" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="5"/><path d="M8.5 12.5L7 21l5-2.5L17 21l-1.5-8.5"/></svg>
                        </span>
                        <span class="diploma-body">
                            <strong>{{ $certificado->intento?->evaluacion?->nombre }}</strong>
                            <small>{{ $certificado->generado_at?->locale('es')->isoFormat('D MMM YYYY') }} · <span class="mono">{{ $certificado->codigo_unico }}</span></small>
                        </span>
                        <svg class="diploma-dl" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-label="Descargar"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 19h16"/></svg>
                    </a>
                @empty
                    <div class="empty is-small">
                        <p>Aprueba una evaluación para obtener tu primer diploma. Llega a tu correo y lo puedes descargar aquí.</p>
                    </div>
                @endforelse
            </section>
        </div>
    </div>
@endsection
