<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="dark">
    <title>@yield('titulo', 'Panel administrativo') · EVALUA-TEC</title>
    <link rel="icon" href="{{ asset('assets/img/favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('assets/fonts/archivo-variable.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/css/tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/base.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/components.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}">

    {{-- Las vistas internas del panel están escritas con utilidades de Tailwind (vía CDN,
         ver README). Aquí su paleta se redefine para fondo oscuro: así todas las páginas
         toman el tema sin reescribir su lógica. Antes de producción conviene compilar
         Tailwind localmente con esta misma configuración. --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            corePlugins: { preflight: true },
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Archivo', 'Segoe UI', 'system-ui', 'sans-serif'],
                        display: ['Archivo', 'Segoe UI', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        'cybertec-navy': '#181D5E',
                        'cybertec-blue': '#7ea4ff',
                        'cybertec-graphite': '#f4f7ff',
                        'cybertec-amber': '#ffc25c',
                        'cybertec-acento': '#2bd9a0',
                        'cybertec-acento-claro': '#5ce1c0',
                        // Escalas invertidas: los "claros" (50–300) son fondos y bordes
                        // oscuros; los "oscuros" (500–900) son textos claros.
                        gray: { 50: '#15122f', 100: '#1d1940', 200: '#2a2555', 300: '#3a3470', 400: '#6d6a96', 500: '#908db6', 600: '#aeabd0', 700: '#c9c6e6', 800: '#e0def5', 900: '#f3f2ff' },
                        green: { 50: '#0c2620', 100: '#10342b', 200: '#185040', 300: '#22705a', 400: '#27b588', 500: '#2bd9a0', 600: '#3ee0aa', 700: '#5ee8b9', 800: '#8cf0cf', 900: '#c2f7e4' },
                        red: { 50: '#2a0d17', 100: '#3a1220', 200: '#5a1d31', 300: '#7a2843', 400: '#d9566c', 500: '#ff6b81', 600: '#ff7d91', 700: '#ff97a7', 800: '#ffb3be', 900: '#ffd6dc' },
                        yellow: { 50: '#2a210b', 100: '#382c0e', 200: '#574416', 300: '#77601f', 400: '#d9a24a', 500: '#ffc25c', 600: '#ffc25c', 700: '#ffcd73', 800: '#ffd98f', 900: '#ffe9c2' },
                        orange: { 50: '#2c1a0b', 100: '#3b230e', 200: '#5c3616', 300: '#7c4b1f', 400: '#e08a45', 500: '#ffa25c', 600: '#ffa25c', 700: '#ffb478', 800: '#ffc796', 900: '#ffe0c7' },
                        blue: { 50: '#0f1a3a', 100: '#132250', 200: '#1d3270', 300: '#2a4590', 400: '#5b84f0', 500: '#6e93ff', 600: '#7ea4ff', 700: '#9cb9ff', 800: '#bcd0ff', 900: '#dfe8ff' },
                    },
                },
            },
        };
    </script>
</head>
<body>

@include('partials.fondo-noche')

@auth
    @php
        $administrador = auth()->user();
        $partesNombre = preg_split('/\s+/', trim($administrador->nombre));
        $iniciales = mb_strtoupper(mb_substr($partesNombre[0] ?? '', 0, 1).mb_substr($partesNombre[1] ?? '', 0, 1));

        // Mismo orden lógico de trabajo del menú anterior, ahora agrupado: primero se
        // arma la organización, luego el contenido que se le asigna y al final los
        // resultados. 'puede' = null significa visible para cualquier administrador.
        $secciones = [
            'General' => [
                ['ruta' => 'admin.dashboard', 'href' => route('admin.dashboard'), 'etiqueta' => 'Dashboard', 'puede' => null,
                 'icono' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>'],
            ],
            'Organización' => [
                ['ruta' => 'admin.empresas.*', 'href' => route('admin.empresas.index'), 'etiqueta' => 'Empresas', 'puede' => null,
                 'icono' => '<path d="M4 21V7l8-4 8 4v14"/><path d="M9 21v-6h6v6"/><path d="M9 10h.01M15 10h.01"/>'],
                ['ruta' => 'admin.areas.*', 'href' => route('admin.areas.index'), 'etiqueta' => 'Áreas', 'puede' => null,
                 'icono' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'],
                ['ruta' => 'admin.participantes.*', 'href' => route('admin.participantes.index'), 'etiqueta' => 'Participantes', 'puede' => null,
                 'icono' => '<circle cx="9" cy="8" r="3"/><circle cx="17" cy="9.5" r="2.3"/><path d="M3 20c0-3.1 2.6-5.3 6-5.3s6 2.2 6 5.3"/><path d="M14.8 15c2.5.3 4.2 2 4.2 4.6"/>'],
            ],
            'Contenido' => [
                ['ruta' => 'admin.capacitaciones.*', 'href' => route('admin.capacitaciones.index'), 'etiqueta' => 'Capacitaciones', 'puede' => null,
                 'icono' => '<circle cx="12" cy="12" r="9"/><path d="M10.3 9l4.4 3-4.4 3z" fill="currentColor" stroke="none"/>'],
                ['ruta' => 'admin.bancos-preguntas.*', 'href' => route('admin.bancos-preguntas.index'), 'etiqueta' => 'Bancos de preguntas', 'puede' => \App\Models\BancoPreguntas::class,
                 'icono' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9.5 9a2.5 2.5 0 115 .5c0 1.5-2.5 1.8-2.5 3.5"/><circle cx="12" cy="16.8" r="0.6" fill="currentColor" stroke="none"/>'],
                ['ruta' => 'admin.evaluaciones.*', 'href' => route('admin.evaluaciones.index'), 'etiqueta' => 'Evaluaciones', 'puede' => null,
                 'icono' => '<rect x="6" y="4" width="12" height="17" rx="2"/><path d="M9 4V3a1 1 0 011-1h4a1 1 0 011 1v1"/><path d="M9 13l2 2 4-4"/>'],
                ['ruta' => 'admin.plantillas-diploma.*', 'href' => route('admin.plantillas-diploma.index'), 'etiqueta' => 'Plantillas de diploma', 'puede' => \App\Models\PlantillaDiploma::class,
                 'icono' => '<circle cx="12" cy="9" r="5"/><path d="M9 13.5L7 21l5-3 5 3-2-7.5"/>'],
            ],
            'Resultados' => [
                ['ruta' => 'admin.informes.*', 'href' => route('admin.informes.index'), 'etiqueta' => 'Informes', 'puede' => null,
                 'icono' => '<path d="M4 20V11M12 20V4M20 20v-7"/>'],
                ['ruta' => 'admin.administradores.*', 'href' => route('admin.administradores.index'), 'etiqueta' => 'Usuarios', 'puede' => \App\Models\Administrador::class,
                 'icono' => '<path d="M12 3l7 3v6c0 5-3.5 7.5-7 9-3.5-1.5-7-4-7-9V6z"/><path d="M9.5 12l1.8 1.8L15 10"/>'],
            ],
        ];
    @endphp

    <input type="checkbox" id="menu-portal" class="menu-check" aria-hidden="true">

    <div class="portal-app admin-app">
        <aside class="side" aria-label="Menú del panel administrativo">
            <a class="brand" href="{{ route('admin.dashboard') }}" aria-label="EVALUA-TEC, dashboard">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 12.5l4 4 8-9"/></svg>
                </span>
                <span class="brand-name">EVALUA<span>-TEC</span></span>
            </a>
            <p class="side-label">Panel administrativo</p>

            <nav class="side-nav">
                @foreach ($secciones as $titulo => $items)
                    @php($visibles = collect($items)->filter(fn ($i) => $i['puede'] === null || auth()->user()->can('viewAny', $i['puede'])))
                    @if ($visibles->isNotEmpty())
                        <p class="side-section">{{ $titulo }}</p>
                        @foreach ($visibles as $item)
                            <a href="{{ $item['href'] }}" @class(['is-active' => request()->routeIs($item['ruta'])])
                               @if (request()->routeIs($item['ruta'])) aria-current="page" @endif>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $item['icono'] !!}</svg>
                                <span>{{ $item['etiqueta'] }}</span>
                            </a>
                        @endforeach
                    @endif
                @endforeach
            </nav>

            <div class="side-user">
                <span class="avatar" aria-hidden="true">{{ $iniciales }}</span>
                <span class="side-user-info">
                    <strong>{{ $administrador->nombre }}</strong>
                    <small><span class="side-role">{{ $administrador->rolVisible() }}</span>{{ $administrador->empresa ? ' · '.$administrador->empresa->nombre : '' }}</small>
                </span>
                <form method="POST" action="{{ route('admin.logout') }}">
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
                    <span class="top-kicker">@yield('kicker', 'Panel administrativo')</span>
                    <strong>@yield('titulo', 'Panel administrativo')</strong>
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

    {{-- Visor ampliado compartido por todo el panel (ver admin.css › Visor). --}}
    <dialog id="visor" class="visor" aria-labelledby="visor-titulo">
        <div class="visor__barra">
            <p id="visor-titulo" class="visor__titulo"></p>
            <button type="button" class="visor__cerrar" data-cerrar-visor aria-label="Cerrar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
        <div class="visor__cuerpo" id="visor-cuerpo"></div>
    </dialog>
    <script>
        (function () {
            const visor = document.getElementById('visor');
            const cuerpo = document.getElementById('visor-cuerpo');
            const titulo = document.getElementById('visor-titulo');

            window.abrirVisor = function ({ url, tipo = 'imagen', titulo: texto = '' }) {
                cuerpo.replaceChildren();
                const el = document.createElement(tipo === 'pdf' ? 'iframe' : 'img');
                el.src = url;
                if (tipo === 'pdf') el.title = texto || 'Documento'; else el.alt = texto || 'Imagen ampliada';
                cuerpo.appendChild(el);
                titulo.textContent = texto;
                visor.showModal();
            };

            visor.addEventListener('close', () => cuerpo.replaceChildren());
            visor.querySelector('[data-cerrar-visor]').addEventListener('click', () => visor.close());
            // Clic fuera del contenido (en el fondo oscuro) también cierra.
            visor.addEventListener('click', (e) => { if (e.target === visor) visor.close(); });
        })();
    </script>
@endauth

@guest
    <main class="content" style="margin: 0 auto;">
        @yield('contenido')
    </main>
@endguest
</body>
</html>
