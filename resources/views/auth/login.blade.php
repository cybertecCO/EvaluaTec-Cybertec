@php
    $mensajesError = collect($errors->all());
    if (session('error')) {
        $mensajesError->prepend(session('error'));
    }
    $hayError = $mensajesError->isNotEmpty();

    // Mismas escenas que la portada del participante, contadas desde el lado de quien administra.
    $pasos = [
        ['titulo' => 'Publica capacitaciones', 'texto' => 'Videos y materiales por área, con avance medido para cada persona.'],
        ['titulo' => 'Evalúa a tus equipos', 'texto' => 'Bancos de preguntas, intentos y tiempos configurables por evaluación.'],
        ['titulo' => 'Diplomas verificables', 'texto' => 'Se generan y envían solos al aprobar, con código de verificación pública.'],
    ];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="dark">
    {{-- Marca temprana: con JS, la portada espera a la fuente y entra en secuencia (ver login.js). --}}
    <script>document.documentElement.classList.add('js');</script>
    <title>Panel administrativo · EVALUA-TEC</title>
    <link rel="icon" href="{{ asset('assets/img/favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('assets/fonts/archivo-variable.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/css/tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/base.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/components.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/login.css') }}">
    <script src="{{ asset('assets/js/login.js') }}" defer></script>
</head>
<body>

@include('partials.login.paisaje')

<main class="page">
    <div class="login-card">

        {{-- ============ Lado izquierdo: acceso ============ --}}
        <section class="login-form-side" aria-labelledby="titulo-acceso">
            <a class="brand" href="{{ route('admin.login') }}" aria-label="EVALUA-TEC, panel administrativo">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 12.5l4 4 8-9"/></svg>
                </span>
                <span class="brand-name">EVALUA<span>-TEC</span></span>
            </a>

            <div class="login-body stagger">
                <span class="login-kicker">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l7 3v6c0 5-3.5 7.5-7 9-3.5-1.5-7-4-7-9V6z"/><path d="M9.5 12l1.8 1.8L15 10"/></svg>
                    Panel administrativo
                </span>
                <h1 id="titulo-acceso">Bienvenido</h1>
                <p class="login-sub">Gestiona empresas, participantes, evaluaciones y diplomas desde un solo lugar.</p>

                <form method="POST" action="{{ route('admin.login.intento') }}" novalidate
                      class="login-form auth-form {{ $hayError ? 'is-shaking' : '' }}" data-login-form>
                    @csrf

                    <div class="field">
                        <label class="label" for="email">Correo</label>
                        <div class="input-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>
                            </svg>
                            <input class="input" id="email" name="email" type="email" autocomplete="username" required autofocus
                                   placeholder="tucorreo@empresa.com" value="{{ old('email') }}" @if ($hayError) aria-invalid="true" @endif>
                        </div>
                    </div>

                    <div class="field">
                        <label class="label" for="password">Contraseña</label>
                        <div class="input-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/>
                            </svg>
                            <input class="input has-action" id="password" name="password" type="password"
                                   autocomplete="current-password" required placeholder="Escribe tu contraseña"
                                   @if ($hayError) aria-invalid="true" @endif>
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
                            Ingresar al panel
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </button>
                    </div>
                </form>

                <p class="login-alt">
                    ¿Eres participante?<br>
                    <a href="{{ route('inicio') }}">Ingresa al portal del participante</a>
                </p>
            </div>

            <div class="login-foot">
                <span>© {{ date('Y') }} Cybertec SAS</span>
                <a href="{{ route('diplomas.verificar.buscar') }}">Verificar un diploma</a>
            </div>
        </section>

        {{-- ============ Lado derecho: matriz de puntos + escenas animadas ============ --}}
        <section class="login-visual" data-carousel aria-label="Qué puedes hacer en EVALUA-TEC">
            <div class="carousel">
                <div class="carousel-stage">
@include('partials.login.escenas')
                </div>

                <div class="carousel-captions" aria-live="polite">
                    @foreach ($pasos as $paso)
                        <div class="carousel-caption {{ $loop->first ? 'is-active' : '' }}" @unless ($loop->first) aria-hidden="true" @endunless>
                            <strong>{{ $paso['titulo'] }}</strong>
                            <p>{{ $paso['texto'] }}</p>
                        </div>
                    @endforeach
                </div>

                <div class="carousel-dots" role="tablist" aria-label="Funciones del panel">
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
