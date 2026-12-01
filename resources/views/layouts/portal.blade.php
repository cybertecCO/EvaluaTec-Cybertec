@php
    /** @var \App\Models\Participante $participanteActual */
    $participanteActual = auth('participante')->user();
    $partesNombre = preg_split('/\s+/', trim($participanteActual->nombre_completo));
    $iniciales = mb_strtoupper(mb_substr($partesNombre[0] ?? '', 0, 1).mb_substr($partesNombre[1] ?? '', 0, 1));

    $navegacion = [
        ['ruta' => 'participante.panel', 'href' => route('participante.panel'), 'etiqueta' => 'Inicio',
         'icono' => '<path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>'],
        ['ruta' => 'participante.capacitaciones.*', 'href' => route('participante.capacitaciones.index'), 'etiqueta' => 'Mis capacitaciones',
         'icono' => '<circle cx="12" cy="12" r="9"/><path d="M10.3 9l4.4 3-4.4 3z" fill="currentColor" stroke="none"/>'],
        ['ruta' => 'participante.evaluaciones.*', 'href' => route('participante.evaluaciones.index'), 'etiqueta' => 'Mis evaluaciones',
         'icono' => '<rect x="6" y="4" width="12" height="17" rx="2"/><path d="M9 4V3a1 1 0 011-1h4a1 1 0 011 1v1"/><path d="M9 13l2 2 4-4"/>'],
        ['ruta' => 'participante.certificados.*', 'href' => route('participante.certificados.index'), 'etiqueta' => 'Mis diplomas',
         'icono' => '<circle cx="12" cy="8" r="5"/><path d="M8.5 12.5L7 21l5-2.5L17 21l-1.5-8.5"/>'],
    ];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="dark">
    <title>@yield('titulo', 'Mi panel') · EVALUA-TEC</title>
    <link rel="icon" href="{{ asset('assets/img/favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('assets/fonts/archivo-variable.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/css/tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/base.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/components.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/portal.css') }}">
</head>
<body>

@include('partials.fondo-noche')

<input type="checkbox" id="menu-portal" class="menu-check" aria-hidden="true">

<div class="portal-app">
    <aside class="side" aria-label="Menú del participante">
        <a class="brand" href="{{ route('participante.panel') }}" aria-label="EVALUA-TEC, inicio">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 12.5l4 4 8-9"/></svg>
            </span>
            <span class="brand-name">EVALUA<span>-TEC</span></span>
        </a>
        <p class="side-label">Portal del participante</p>

        <nav class="side-nav">
            @foreach ($navegacion as $item)
                <a href="{{ $item['href'] }}" @class(['is-active' => request()->routeIs($item['ruta'])])
                   @if (request()->routeIs($item['ruta'])) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $item['icono'] !!}</svg>
                    <span>{{ $item['etiqueta'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="side-user">
            <span class="avatar" aria-hidden="true">{{ $iniciales }}</span>
            <span class="side-user-info">
                <strong>{{ $participanteActual->nombre_completo }}</strong>
                <small>{{ $participanteActual->empresa?->nombre }}</small>
            </span>
            <form method="POST" action="{{ route('participante.salir') }}">
                @csrf
                <button type="submit" class="icon-btn" title="Cerrar sesión" aria-label="Cerrar sesión">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
                </button>
            </form>
        </div>

        <p class="side-foot">© {{ date('Y') }} Cybertec SAS</p>
    </aside>

    <label for="menu-portal" class="menu-scrim" aria-hidden="true"></label>

    <div class="main">
        <header class="top">
            <label for="menu-portal" class="icon-btn menu-toggle" aria-label="Abrir menú">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </label>
            <div class="top-title">
                <span class="top-kicker">@yield('kicker', 'Portal del participante')</span>
                <strong>@yield('titulo', 'Mi panel')</strong>
            </div>
            <span class="top-date">{{ now()->locale('es')->isoFormat('dddd D [de] MMMM') }}</span>
        </header>

        <main class="content">
            @if (session('exito'))
                <div class="flash flash-ok" role="status">{{ session('exito') }}</div>
            @endif
            @if (session('error'))
                <div class="flash flash-error" role="alert">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="flash flash-error" role="alert">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            @yield('contenido')
        </main>
    </div>
</div>
</body>
</html>
