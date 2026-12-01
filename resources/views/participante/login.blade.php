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
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="dark">
    {{-- Marca temprana: con JS, la portada espera a la fuente y entra en secuencia
         (ver login.js). Sin JS, todo se ve de inmediato como siempre. --}}
    <script>document.documentElement.classList.add('js');</script>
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

@include('partials.login.paisaje')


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
