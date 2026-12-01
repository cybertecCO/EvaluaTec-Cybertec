@php
    $participanteActual = auth('participante')->user();
    $intentos = $intentosPorEvaluacion->get($evaluacion->id, collect());
    $ultimoIntentoEnCurso = $intentos->firstWhere('estado', 'iniciado');
    $usados = $intentos->whereIn('estado', ['entregado', 'vencido'])->count();
    $maximo = $evaluacion->intentosMaximosPara($participanteActual->empresa_id);
    $intentoAprobado = $intentos->first(fn ($i) => $i->resultado?->aprobado);
    $aprobada = (bool) $intentoAprobado;
    $mejor = $intentos->map(fn ($i) => $i->resultado?->porcentaje)->filter(fn ($p) => $p !== null)->max();
    $ultimoEntregado = $intentos->whereIn('estado', ['entregado', 'vencido'])->sortByDesc('numero_intento')->first();
    $contenidoPendiente = $evaluacion->capacitacion && ! $evaluacion->capacitacion->contenidoObligatorioCompletoPara($participanteActual);

    $estado = match (true) {
        $aprobada => ['Aprobada', 'chip-ok'],
        (bool) $ultimoIntentoEnCurso => ['En curso', 'chip-lit'],
        $contenidoPendiente => ['Bloqueada', 'chip-muted'],
        $usados >= $maximo => ['Sin intentos', 'chip-warn'],
        default => ['Disponible', 'chip-lit'],
    };
    $formatearPct = fn ($p) => rtrim(rtrim(number_format((float) $p, 1), '0'), '.');
@endphp

<article @class(['eval glass', 'is-approved' => $aprobada, 'is-locked' => ! $aprobada && $contenidoPendiente])>
    <span class="eval-icon" aria-hidden="true">
        @if ($aprobada)
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="5"/><path d="M8.5 12.5L7 21l5-2.5L17 21l-1.5-8.5"/></svg>
        @elseif ($contenidoPendiente)
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/></svg>
        @else
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="4" width="12" height="17" rx="2"/><path d="M9 4V3a1 1 0 011-1h4a1 1 0 011 1v1"/><path d="M9 13l2 2 4-4"/></svg>
        @endif
    </span>

    <div class="eval-body">
        <div class="eval-top">
            <h3>{{ $evaluacion->nombre }}</h3>
            <span class="chip {{ $estado[1] }}">{{ $estado[0] }}</span>
        </div>

        <div class="eval-facts">
            {{-- Intentos usados como puntos: llenos = usados. --}}
            <span class="attempts" title="{{ $usados }} de {{ $maximo }} intentos usados">
                @for ($i = 1; $i <= min($maximo, 10); $i++)
                    <span @class(['attempt-dot', 'is-used' => $i <= $usados])></span>
                @endfor
                <small>{{ $usados }}/{{ $maximo }} intentos</small>
            </span>
            @if ($evaluacion->tiempo_limite_minutos)
                <span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 1.5M9 2h6"/></svg>
                    {{ $evaluacion->tiempo_limite_minutos }} min
                </span>
            @endif
            <span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20V11M12 20V4M20 20v-7"/></svg>
                Aprueba con {{ $evaluacion->porcentajeAprobacionPara($participanteActual->empresa_id) }}%
            </span>
            @if ($mejor !== null && $evaluacion->mostrar_puntaje)
                <span class="best">Mejor nota: <strong>{{ $formatearPct($mejor) }}%</strong></span>
            @endif
        </div>

        @if (! $aprobada && $contenidoPendiente)
            <p class="eval-note">
                Primero completa la capacitación
                <a href="{{ route('participante.capacitaciones.show', $evaluacion->capacitacion) }}">{{ $evaluacion->capacitacion->nombre }}</a>.
            </p>
        @elseif ($aprobada && ! $intentoAprobado->certificado)
            <p class="eval-note">Tu diploma se está generando; estará listo en unos minutos.</p>
        @endif
    </div>

    <div class="eval-action">
        @if ($aprobada)
            @if ($intentoAprobado->certificado)
                <a class="btn btn-ghost btn-pill" href="{{ route('participante.certificados.descargar', $intentoAprobado->certificado) }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 19h16"/></svg>
                    Diploma
                </a>
            @endif
            <a class="link-quiet" href="{{ route('participante.intentos.resultado', $intentoAprobado) }}">Ver resultado</a>
        @elseif ($contenidoPendiente)
            <a class="btn btn-ghost btn-pill" href="{{ route('participante.capacitaciones.show', $evaluacion->capacitacion) }}">Ir a la capacitación</a>
        @elseif ($ultimoIntentoEnCurso)
            <a class="btn btn-primary btn-glow" href="{{ route('participante.intentos.mostrar', $ultimoIntentoEnCurso) }}">
                Continuar
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
        @elseif ($usados >= $maximo)
            @if ($ultimoEntregado)
                <a class="link-quiet" href="{{ route('participante.intentos.resultado', $ultimoEntregado) }}">Ver último resultado</a>
            @endif
        @else
            <a class="btn btn-primary btn-glow" href="{{ route('participante.intentos.iniciar', $evaluacion) }}">
                {{ $usados > 0 ? 'Reintentar' : 'Comenzar' }}
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
            @if ($ultimoEntregado)
                <a class="link-quiet" href="{{ route('participante.intentos.resultado', $ultimoEntregado) }}">Ver último resultado</a>
            @endif
        @endif
    </div>
</article>
