@extends('layouts.portal')

@section('titulo', 'Resultado')
@section('kicker', $intento->evaluacion->nombre)

@php
    $resultado = $intento->resultado;
    $evaluacion = $intento->evaluacion;
    $aprobado = (bool) $resultado->aprobado;
    $porcentaje = (float) $resultado->porcentaje;
    $porcentajeTexto = rtrim(rtrim(number_format($porcentaje, 2), '0'), '.');
    $minimo = $evaluacion->porcentajeAprobacionPara($intento->empresa_id_en_momento);

    $segundos = (int) $resultado->duracion_segundos;
    $duracion = $segundos >= 3600
        ? sprintf('%d h %02d min', intdiv($segundos, 3600), intdiv($segundos % 3600, 60))
        : sprintf('%d min %02d s', intdiv($segundos, 60), $segundos % 60);
@endphp

@section('contenido')
    <a class="back-link" href="{{ route('participante.evaluaciones.index') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 18l-6-6 6-6"/></svg>
        Mis evaluaciones
    </a>

    @if ($intento->estado === 'vencido')
        <div class="callout is-warn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 1.5M9 2h6"/></svg>
            <p>Esta evaluación se entregó automáticamente porque se agotó el tiempo disponible.</p>
        </div>
    @endif

    {{-- ============ Resultado principal ============ --}}
    <section @class(['result-hero', 'is-pass' => $aprobado, 'is-fail' => ! $aprobado])>
        @if ($evaluacion->mostrar_puntaje)
            <div class="ring result-ring" role="img" aria-label="Puntaje: {{ $porcentajeTexto }} por ciento">
                <svg viewBox="0 0 120 120">
                    <defs>
                        <linearGradient id="ring-ok" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#1fbf8a"/><stop offset="1" stop-color="#5ce1c0"/></linearGradient>
                        <linearGradient id="ring-ko" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ff6b81"/><stop offset="1" stop-color="#a585ff"/></linearGradient>
                    </defs>
                    <circle class="ring-track" cx="60" cy="60" r="50" pathLength="100"/>
                    @if ($porcentaje > 0)
                        <circle class="ring-fill" cx="60" cy="60" r="50" pathLength="100" stroke="url(#{{ $aprobado ? 'ring-ok' : 'ring-ko' }})" style="--avance: {{ round($porcentaje) }}"/>
                    @endif
                    {{-- Marca del mínimo para aprobar. --}}
                    <circle class="ring-min" cx="60" cy="60" r="50" pathLength="100" style="--min: {{ $minimo }}"/>
                </svg>
                <div class="ring-label">
                    <strong>{{ $porcentajeTexto }}%</strong>
                    <small>mínimo {{ $minimo }}%</small>
                </div>
            </div>
        @else
            <span class="result-icon" aria-hidden="true">
                @if ($aprobado)
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4 4 10-10"/></svg>
                @else
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8v5M12 16h.01"/><circle cx="12" cy="12" r="9"/></svg>
                @endif
            </span>
        @endif

        <div class="result-copy">
            <span @class(['chip', 'chip-ok' => $aprobado, 'chip-bad' => ! $aprobado])>{{ $aprobado ? 'Aprobado' : 'No aprobado' }}</span>
            <h1>{{ $aprobado ? '¡Felicitaciones, aprobaste!' : 'Esta vez no fue suficiente' }}</h1>
            <p>
                @if ($aprobado)
                    Completaste <strong>{{ $evaluacion->nombre }}</strong>. Tu diploma se genera automáticamente y también llega a tu correo.
                @elseif ($puedeReintentar)
                    Repasa la capacitación y vuelve a intentarlo. Te {{ $intentosRestantes === 1 ? 'queda' : 'quedan' }} <strong>{{ $intentosRestantes }} {{ $intentosRestantes === 1 ? 'intento' : 'intentos' }}</strong>.
                @else
                    Ya usaste todos los intentos disponibles. Si necesitas otra oportunidad, consulta con tu administrador.
                @endif
            </p>

            <div class="result-facts">
                @if ($evaluacion->mostrar_puntaje)
                    <span><strong>{{ $resultado->correctas }}</strong> de {{ $resultado->preguntas_totales }} correctas</span>
                @endif
                <span>Intento <strong>#{{ $intento->numero_intento }}</strong></span>
                <span>Tiempo <strong>{{ $duracion }}</strong></span>
            </div>

            <div class="result-actions">
                @if ($aprobado)
                    @if ($intento->certificado)
                        <a class="btn btn-primary btn-glow" href="{{ route('participante.certificados.descargar', $intento->certificado) }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 19h16"/></svg>
                            Descargar diploma
                        </a>
                        <span class="result-code">Código <span class="mono">{{ $intento->certificado->codigo_unico }}</span></span>
                    @else
                        <span class="generating">
                            <span class="spinner" aria-hidden="true"></span>
                            Tu diploma se está generando; en unos minutos estará en <a href="{{ route('participante.certificados.index') }}">Mis diplomas</a>.
                        </span>
                    @endif
                @elseif ($puedeReintentar)
                    @if ($evaluacion->capacitacion_id)
                        <a class="btn btn-ghost btn-pill" href="{{ route('participante.capacitaciones.show', $evaluacion->capacitacion_id) }}">Repasar la capacitación</a>
                    @endif
                    <a class="btn btn-primary btn-glow" href="{{ route('participante.intentos.iniciar', $evaluacion) }}">
                        Reintentar
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- ============ Revisión de respuestas (si la evaluación lo permite) ============ --}}
    @if ($evaluacion->mostrar_respuestas_correctas)
        <section class="review">
            <h2 class="group-title">Revisa tus respuestas</h2>
            @foreach ($intento->preguntas as $intentoPregunta)
                @php($respuesta = $intentoPregunta->respuesta)
                @php($seleccionadas = $respuesta ? $respuesta->idsSeleccionados() : [])
                @php($acerto = (bool) $respuesta?->es_correcta)
                <article @class(['question', 'glass', 'is-review', 'is-right' => $acerto, 'is-wrong' => ! $acerto])>
                    <header class="question-head">
                        <span class="question-num">{{ $loop->iteration }}</span>
                        <span class="question-text">{{ $intentoPregunta->pregunta_texto_congelado }}</span>
                        <span @class(['chip', 'chip-ok' => $acerto, 'chip-bad' => ! $acerto])>{{ $acerto ? 'Correcta' : ($respuesta ? 'Incorrecta' : 'Sin responder') }}</span>
                    </header>
                    <div class="options">
                        @foreach ($intentoPregunta->opciones_congeladas as $opcion)
                            @php($elegida = in_array($opcion['id'], $seleccionadas))
                            <div @class(['option', 'is-static', 'is-correct' => $opcion['es_correcta'], 'is-picked-wrong' => $elegida && ! $opcion['es_correcta'], 'is-picked' => $elegida])>
                                <span class="option-mark" aria-hidden="true"></span>
                                <span class="option-text">{{ $opcion['texto'] }}</span>
                                @if ($elegida)<small>Tu respuesta</small>@endif
                            </div>
                        @endforeach
                    </div>
                </article>
            @endforeach
        </section>
    @endif
@endsection
