@php
    $mensajesError = collect($errors->all());
    if (session('error')) {
        $mensajesError->prepend(session('error'));
    }
    $hayError = $mensajesError->isNotEmpty();

    $pasos = [
        ['titulo' => 'Mira tus capacitaciones', 'texto' => 'Videos y materiales en un solo lugar; tu avance se guarda solo.'],
        ['titulo' => 'Presenta tu evaluación', 'texto' => 'Cada respuesta se guarda al momento y ves tu resultado al terminar.'],
        ['titulo' => 'Recibe tu diploma', 'texto' => 'Llega a tu correo con un código que cualquiera puede verificar.'],
    ];

    // Paisaje de fondo: crestas de montaña generadas con una suma de senos (siempre
    // iguales, sin azar), de la más lejana (clara) a la más cercana (oscura).
    $cresta = function (float $base, float $altura, float $semilla): string {
        $puntos = [];
        for ($x = -40; $x <= 1640; $x += 16) {
            $y = $base - $altura * (
                0.55 * sin($x * 0.0042 + $semilla)
                + 0.28 * sin($x * 0.0115 + $semilla * 2.3)
                + 0.12 * sin($x * 0.029 + $semilla * 4.1)
                + 0.05 * sin($x * 0.083 + $semilla * 6.7)
            );
            $puntos[] = $x.' '.round($y, 1);
        }

        return 'M'.implode(' L', $puntos).' L1640 900 L-40 900 Z';
    };

    $capas = [
        ['base' => 470, 'alto' => 95, 'semilla' => 1.3, 'arriba' => '#5b509e', 'abajo' => '#2c2662'],
        ['base' => 548, 'alto' => 88, 'semilla' => 2.7, 'arriba' => '#3e3782', 'abajo' => '#1e1a4c'],
        ['base' => 628, 'alto' => 78, 'semilla' => 4.1, 'arriba' => '#29256a', 'abajo' => '#14123b'],
        ['base' => 712, 'alto' => 66, 'semilla' => 5.9, 'arriba' => '#1a184c', 'abajo' => '#0c0b29'],
        ['base' => 800, 'alto' => 52, 'semilla' => 7.4, 'arriba' => '#0f0e31', 'abajo' => '#07061a'],
    ];

    // Estrellas: posiciones fijas (pseudoaleatorias con semilla) solo en el cielo.
    // Cada una titila con su propio ritmo (t) y desfase (d); una de cada siete es
    // "brillante" y además dibuja un destello de cuatro puntas.
    $estrellas = [];
    for ($i = 0; $i < 70; $i++) {
        $estrellas[] = [
            'x' => (int) (fmod($i * 347.3 + 41, 1600)),
            'y' => (int) (fmod($i * 131.7, 400)) + 10,
            'r' => [0.9, 1.2, 1.6, 1.1][$i % 4],
            't' => round(2 + fmod($i * 0.73, 4), 2),
            'd' => -round(fmod($i * 1.37, 6), 2),
            'brillante' => $i % 7 === 3,
        ];
    }
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="dark">
    <title>Ingresar · EVALUA-TEC</title>
    <link rel="icon" href="{{ asset('assets/img/favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('assets/fonts/archivo-variable.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/css/tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/base.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/components.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/login.css') }}">
    <script src="{{ asset('assets/js/login.js') }}" defer></script>
</head>
<body>

{{-- ============ Paisaje nocturno: cielo, luna, estrellas, montañas y neblina ============ --}}
<div class="landscape" aria-hidden="true">
    <svg viewBox="0 0 1600 900" preserveAspectRatio="xMidYMid slice">
        <defs>
            <linearGradient id="ls-cielo" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#090822"/>
                <stop offset="0.45" stop-color="#17133e"/>
                <stop offset="0.62" stop-color="#2f2867"/>
                <stop offset="1" stop-color="#2f2867"/>
            </linearGradient>
            <radialGradient id="ls-horizonte" cx="0.7" cy="0.55" r="0.5">
                <stop offset="0" stop-color="#8a6dff" stop-opacity="0.45"/>
                <stop offset="0.5" stop-color="#4d6bff" stop-opacity="0.14"/>
                <stop offset="1" stop-color="#4d6bff" stop-opacity="0"/>
            </radialGradient>
            <radialGradient id="ls-luna-halo">
                <stop offset="0" stop-color="#e9e3ff" stop-opacity="0.45"/>
                <stop offset="1" stop-color="#e9e3ff" stop-opacity="0"/>
            </radialGradient>
            <linearGradient id="ls-niebla" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#cfc4ff" stop-opacity="0"/>
                <stop offset="0.5" stop-color="#cfc4ff" stop-opacity="0.16"/>
                <stop offset="1" stop-color="#cfc4ff" stop-opacity="0"/>
            </linearGradient>
            @foreach ($capas as $i => $capa)
                <linearGradient id="ls-capa{{ $i }}" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="{{ $capa['arriba'] }}"/>
                    <stop offset="1" stop-color="{{ $capa['abajo'] }}"/>
                </linearGradient>
            @endforeach
        </defs>

        <rect width="1600" height="900" fill="url(#ls-cielo)"/>
        <rect width="1600" height="900" fill="url(#ls-horizonte)"/>

        @foreach ($estrellas as $e)
            @if ($e['brillante'])
                <g class="star is-bright" style="--t: {{ $e['t'] + 1 }}s; --d: {{ $e['d'] }}s">
                    <path d="M{{ $e['x'] }} {{ $e['y'] - 7 }} L{{ $e['x'] + 1.3 }} {{ $e['y'] - 1.3 }} L{{ $e['x'] + 7 }} {{ $e['y'] }} L{{ $e['x'] + 1.3 }} {{ $e['y'] + 1.3 }} L{{ $e['x'] }} {{ $e['y'] + 7 }} L{{ $e['x'] - 1.3 }} {{ $e['y'] + 1.3 }} L{{ $e['x'] - 7 }} {{ $e['y'] }} L{{ $e['x'] - 1.3 }} {{ $e['y'] - 1.3 }} Z" fill="#efeaff"/>
                    <circle cx="{{ $e['x'] }}" cy="{{ $e['y'] }}" r="1.8" fill="#ffffff"/>
                </g>
            @else
                <circle class="star" cx="{{ $e['x'] }}" cy="{{ $e['y'] }}" r="{{ $e['r'] }}" fill="#e6e0ff"
                        style="--t: {{ $e['t'] }}s; --d: {{ $e['d'] }}s"/>
            @endif
        @endforeach

        <circle cx="1230" cy="200" r="110" fill="url(#ls-luna-halo)"/>
        <circle cx="1230" cy="200" r="30" fill="#ece7ff" opacity="0.9"/>

        @foreach ($capas as $i => $capa)
            <path d="{{ $cresta($capa['base'], $capa['alto'], $capa['semilla']) }}" fill="url(#ls-capa{{ $i }})"/>
            @if ($i < 3)
                {{-- Neblina que se asienta en el valle detrás de la siguiente cresta. --}}
                <rect class="fog f{{ $i + 1 }}" x="-100" y="{{ $capa['base'] - 10 }}" width="1800" height="150" fill="url(#ls-niebla)"/>
            @endif
        @endforeach
    </svg>
    <div class="landscape-grain"></div>
</div>

<main class="page">
    <div class="login-card">

        {{-- ============ Lado izquierdo: acceso ============ --}}
        <section class="login-form-side" aria-labelledby="titulo-acceso">
            <a class="brand" href="{{ route('inicio') }}" aria-label="EVALUA-TEC, inicio">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 12.5l4 4 8-9"/></svg>
                </span>
                <span class="brand-name">EVALUA<span>-TEC</span></span>
            </a>

            <div class="login-body stagger">
                <h1 id="titulo-acceso">Ingresar</h1>
                <p class="login-sub">Continúa para ver tus capacitaciones, evaluaciones y diplomas.</p>

                <form method="POST" action="{{ route('participante.login.intento') }}" novalidate
                      class="login-form auth-form {{ $hayError ? 'is-shaking' : '' }}" data-login-form>
                    @csrf

                    <div class="field">
                        <label class="label" for="numero_documento">Número de documento</label>
                        <div class="input-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6.5 16c.4-1.4 1.4-2.2 2.5-2.2s2.1.8 2.5 2.2M14 10h4M14 13.5h3"/>
                            </svg>
                            <input class="input" id="numero_documento" name="numero_documento" type="text" inputmode="numeric"
                                   autocomplete="username" required autofocus placeholder="Escribe tu documento"
                                   value="{{ old('numero_documento') }}" @if ($hayError) aria-invalid="true" @endif>
                        </div>
                    </div>

                    <div class="field">
                        <div class="label-row">
                            <label class="label" for="password">Contraseña</label>
                            <span class="label-hint" id="pista-password">Primera vez: tu mismo documento</span>
                        </div>
                        <div class="input-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/>
                            </svg>
                            <input class="input has-action" id="password" name="password" type="password"
                                   autocomplete="current-password" required placeholder="Escribe tu contraseña"
                                   aria-describedby="pista-password" @if ($hayError) aria-invalid="true" @endif>
                            <button type="button" class="input-action" data-toggle-password aria-pressed="false" aria-label="Mostrar contraseña">
                                <svg class="eye-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A10.6 10.6 0 0112 5c6.5 0 10 7 10 7a17.7 17.7 0 01-3.2 4.2M6.6 6.6C3.9 8.4 2 12 2 12s3.5 7 10 7a9.7 9.7 0 005.4-1.6M9.9 9.9a3 3 0 004.2 4.2"/></svg>
                            </button>
                        </div>
                    </div>

                    <label class="check">
                        <input type="checkbox" name="recordar" value="1" @checked(old('recordar'))>
                        Recordarme en este equipo
                    </label>

                    @if ($hayError)
                        <div class="form-error" role="alert">
                            @foreach ($mensajesError as $mensaje)
                                <div>{{ $mensaje }}</div>
                            @endforeach
                        </div>
                    @endif

                    <div class="form-actions">
                        <button class="btn btn-primary btn-block" type="submit">
                            Ingresar
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </button>
                    </div>
                </form>

                <p class="login-alt">
                    ¿Eres administrador?<br>
                    <a href="{{ route('admin.login') }}">Ingresa al panel administrativo</a>
                </p>
            </div>

            <div class="login-foot">
                <span>© {{ date('Y') }} Cybertec SAS</span>
                <a href="{{ route('diplomas.verificar.buscar') }}">Verificar un diploma</a>
            </div>
        </section>

        {{-- ============ Lado derecho: matriz de puntos + escenas animadas ============ --}}
        <section class="login-visual" data-carousel aria-label="Cómo funciona EVALUA-TEC">
            <div class="carousel">
                <div class="carousel-stage">
                {{-- 1. La capacitación: el video se reproduce y los pendientes se completan. --}}
                <div class="carousel-slide is-active" role="group" aria-roledescription="diapositiva" aria-label="1 de 3: Mira tus capacitaciones">
                    <svg class="scene" viewBox="0 0 300 420" role="img" aria-label="Ilustración: un video de capacitación se reproduce y los contenidos quedan completados">
                        <defs>
                            <linearGradient id="vd-screen" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0" stop-color="#16233f" stop-opacity="0.95"/>
                                <stop offset="1" stop-color="#070c18" stop-opacity="0.95"/>
                            </linearGradient>
                        </defs>

                        <rect class="vd-screen" x="10" y="10" width="280" height="158" rx="14"/>
                        <g class="vd-wave">
                            <rect x="120" y="74" width="8" height="34" rx="3"/>
                            <rect x="134" y="60" width="8" height="48" rx="3"/>
                            <rect x="148" y="68" width="8" height="40" rx="3"/>
                            <rect x="162" y="52" width="8" height="56" rx="3"/>
                            <rect x="176" y="78" width="8" height="30" rx="3"/>
                        </g>
                        <g class="vd-play">
                            <circle cx="150" cy="89" r="28"/>
                            <path d="M142 75 L164 89 L142 103 Z"/>
                        </g>
                        <rect class="vd-track" x="26" y="146" width="248" height="4" rx="2"/>
                        <rect class="vd-fill" x="26" y="146" width="248" height="4" rx="2"/>

                        <text class="vd-title" x="12" y="202">Inducción SST</text>
                        <text class="sc-text sc-muted" x="12" y="222">3 videos · 1 material</text>

                        @foreach ([['y' => 240, 't' => 'Bienvenida', 'd' => '1.6s'], ['y' => 286, 't' => 'Uso de EPP', 'd' => '2.4s'], ['y' => 332, 't' => 'Plan de emergencias', 'd' => '3.2s']] as $item)
                            <rect class="vd-item" x="10" y="{{ $item['y'] }}" width="280" height="38" rx="10"/>
                            <circle class="vd-dot" cx="34" cy="{{ $item['y'] + 19 }}" r="9"/>
                            <g class="vd-ok" style="--d: {{ $item['d'] }}">
                                <circle cx="34" cy="{{ $item['y'] + 19 }}" r="9"/>
                                <path d="M29.5 {{ $item['y'] + 19 }} l3 3 6-6.5"/>
                            </g>
                            <text class="sc-text" x="54" y="{{ $item['y'] + 24 }}">{{ $item['t'] }}</text>
                            <text class="vd-pct vd-pct-wait" x="274" y="{{ $item['y'] + 24 }}" text-anchor="end" style="--d: {{ $item['d'] }}">0 %</text>
                            <text class="vd-pct vd-pct-done" x="274" y="{{ $item['y'] + 24 }}" text-anchor="end" style="--d: {{ $item['d'] }}">100 %</text>
                        @endforeach

                        <g class="sc-stamp" style="--d: 3.7s">
                            <rect x="10" y="382" width="186" height="30" rx="15"/>
                            <path d="M24 397 l5 5 9-10"/>
                            <text x="44" y="402">Evaluación habilitada</text>
                        </g>
                    </svg>
                </div>

                {{-- 2. La evaluación: el puntero elige la respuesta y se guarda al instante. --}}
                <div class="carousel-slide" role="group" aria-roledescription="diapositiva" aria-label="2 de 3: Presenta tu evaluación" aria-hidden="true">
                    <svg class="scene" viewBox="0 0 300 420" role="img" aria-label="Ilustración: se elige una respuesta en la evaluación y queda guardada">
                        <text class="qz-kicker" x="12" y="28">Pregunta 3 de 5</text>
                        <g class="qz-timer">
                            <rect x="206" y="10" width="84" height="28" rx="14"/>
                            <circle cx="224" cy="24" r="7"/>
                            <path d="M224 20 v4 l3 2"/>
                            <text x="238" y="28">08:42</text>
                        </g>
                        <rect class="qz-track" x="10" y="50" width="280" height="4" rx="2"/>
                        <rect class="qz-fill" x="10" y="50" width="280" height="4" rx="2"/>

                        <text class="qz-q" x="12" y="94">¿Qué haces primero ante un</text>
                        <text class="qz-q" x="12" y="116">accidente de trabajo?</text>

                        @foreach ([['y' => 140, 't' => 'Seguir trabajando sin avisar'], ['y' => 194, 't' => 'Asegurar la zona y reportar'], ['y' => 248, 't' => 'Esperar al día siguiente']] as $opcion)
                            <g class="qz-opt">
                                <rect x="10" y="{{ $opcion['y'] }}" width="280" height="44" rx="10"/>
                                <circle cx="36" cy="{{ $opcion['y'] + 22 }}" r="8"/>
                                <text class="sc-text" x="56" y="{{ $opcion['y'] + 27 }}">{{ $opcion['t'] }}</text>
                            </g>
                            @if ($loop->index === 1)
                                <g class="qz-opt qz-lit">
                                    <rect x="10" y="{{ $opcion['y'] }}" width="280" height="44" rx="10"/>
                                    <circle cx="36" cy="{{ $opcion['y'] + 22 }}" r="7"/>
                                    <text class="sc-text" x="56" y="{{ $opcion['y'] + 27 }}">{{ $opcion['t'] }}</text>
                                </g>
                            @endif
                        @endforeach

                        <circle class="qz-click" cx="240" cy="214" r="10"/>
                        <g transform="translate(240 214)">
                            <g class="qz-cursor">
                                <path d="M0 0 L0 18 L5 13.5 L9 21 L12 19.5 L8 12.5 L14.5 12.5 Z"/>
                            </g>
                        </g>

                        <g class="sc-stamp" style="--d: 2s">
                            <rect x="10" y="306" width="170" height="30" rx="15"/>
                            <path d="M24 321 l5 5 9-10"/>
                            <text x="44" y="326">Respuesta guardada</text>
                        </g>

                        <g class="qz-btn">
                            <rect x="10" y="362" width="280" height="46" rx="10"/>
                            <text x="150" y="390" text-anchor="middle">Siguiente pregunta →</text>
                        </g>
                    </svg>
                </div>

                {{-- 3. El diploma: un haz lo escanea, se sella y queda verificable. --}}
                <div class="carousel-slide" role="group" aria-roledescription="diapositiva" aria-label="3 de 3: Recibe tu diploma" aria-hidden="true">
                    <svg class="scene" viewBox="0 0 300 420" role="img" aria-label="Ilustración: el diploma se genera, se sella y queda verificado">
                        <defs>
                            <linearGradient id="dp-paper" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0" stop-color="#16233f" stop-opacity="0.95"/>
                                <stop offset="1" stop-color="#0a1122" stop-opacity="0.92"/>
                            </linearGradient>
                            <linearGradient id="dp-trail" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0" stop-color="#4d8dff" stop-opacity="0"/>
                                <stop offset="1" stop-color="#4d8dff" stop-opacity="0.38"/>
                            </linearGradient>
                            <filter id="dp-blur" x="-50%" y="-200%" width="200%" height="500%">
                                <feGaussianBlur stdDeviation="7"/>
                            </filter>
                        </defs>

                        <rect class="dp-paper" x="10" y="40" width="280" height="214" rx="12"/>
                        <rect class="dp-frame" x="20" y="50" width="260" height="194" rx="8"/>
                        <text class="dp-kicker" x="154" y="84" text-anchor="middle">DIPLOMA</text>

                        {{-- Cada dato aparece cuando el haz pasa por su renglón: 0,4 + (y − 40) / 120 s. --}}
                        <g class="rv" style="--d: 0.98s">
                            <rect class="rv-ph" x="115" y="101" width="70" height="10" rx="3"/>
                            <text class="rv-val sc-text sc-muted" x="150" y="110" text-anchor="middle">Otorgado a</text>
                        </g>
                        <g class="rv" style="--d: 1.25s">
                            <rect class="rv-ph" x="80" y="127" width="140" height="17" rx="4"/>
                            <text class="rv-val dp-name" x="150" y="142" text-anchor="middle">Laura Gómez</text>
                        </g>
                        <g class="rv" style="--d: 1.48s">
                            <rect class="rv-ph" x="95" y="161" width="110" height="11" rx="3"/>
                            <text class="rv-val dp-course" x="150" y="170" text-anchor="middle">Inducción en SST</text>
                        </g>
                        <g class="rv" style="--d: 1.7s">
                            <rect class="rv-ph" x="90" y="187" width="120" height="10" rx="3"/>
                            <text class="rv-val sc-text sc-muted" x="150" y="196" text-anchor="middle">Aprobado con 92 %</text>
                        </g>

                        <circle class="dp-seal-ring" cx="250" cy="216" r="16" pathLength="1"/>
                        <g class="dp-seal-core">
                            <circle cx="250" cy="216" r="11"/>
                            <path d="M250 209 L251.76 213.57 L256.66 213.84 L252.85 216.93 L254.11 221.66 L250 219 L245.89 221.66 L247.15 216.93 L243.34 213.84 L248.24 213.57 Z"/>
                        </g>

                        <g class="dp-beam">
                            <rect class="dp-beam-trail" x="6" y="16" width="288" height="24"/>
                            <rect x="2" y="37" width="296" height="8" fill="#4d8dff" filter="url(#dp-blur)"/>
                            <rect class="dp-beam-line" x="6" y="40" width="288" height="2" rx="1"/>
                        </g>

                        <rect class="dp-card" x="10" y="276" width="280" height="62" rx="12"/>
                        <g class="dp-qr">
                            <rect x="24" y="288" width="12" height="12" rx="2"/>
                            <rect x="50" y="288" width="12" height="12" rx="2"/>
                            <rect x="24" y="314" width="12" height="12" rx="2"/>
                            <rect x="40" y="304" width="6" height="6" rx="1"/>
                            <rect x="50" y="314" width="5" height="5" rx="1"/>
                            <rect x="57" y="321" width="5" height="5" rx="1"/>
                            <rect x="40" y="292" width="5" height="5" rx="1"/>
                        </g>
                        <text class="dp-code" x="74" y="303">EVT-7KQ4M9XT</text>
                        <text class="sc-text sc-muted" x="74" y="323">Verificable en línea</text>
                        <g class="sc-stamp" style="--d: 2.8s">
                            <rect x="184" y="293" width="96" height="28" rx="14"/>
                            <path d="M195 307 l4 4 8-9"/>
                            <text x="211" y="312">Verificado</text>
                        </g>

                        <g class="dp-mail">
                            <rect x="10" y="358" width="186" height="32" rx="16"/>
                            <rect x="24" y="368" width="17" height="12" rx="2"/>
                            <path d="M24 369.5 l8.5 6 8.5-6"/>
                            <text class="sc-text" x="50" y="379">Enviado a tu correo</text>
                        </g>
                    </svg>
                </div>
                </div>

                <div class="carousel-captions" aria-live="polite">
                    @foreach ($pasos as $paso)
                        <div class="carousel-caption {{ $loop->first ? 'is-active' : '' }}" @unless ($loop->first) aria-hidden="true" @endunless>
                            <strong>{{ $paso['titulo'] }}</strong>
                            <p>{{ $paso['texto'] }}</p>
                        </div>
                    @endforeach
                </div>

                <div class="carousel-dots" role="tablist" aria-label="Pasos de EVALUA-TEC">
                    @foreach ($pasos as $paso)
                        <button class="carousel-dot {{ $loop->first ? 'is-active' : '' }}" type="button" role="tab"
                                aria-selected="{{ $loop->first ? 'true' : 'false' }}" aria-label="{{ $paso['titulo'] }}">
                            <span class="carousel-bar"><span class="carousel-progress"></span></span>
                        </button>
                    @endforeach
                </div>
            </div>
        </section>
    </div>
</main>
</body>
</html>
