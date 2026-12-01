@extends('layouts.portal')

@section('titulo', $capacitacion->nombre)
@section('kicker', 'Mis capacitaciones')

@php
    $iconoMaterial = [
        'documento' => '<path d="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>',
        'diapositiva' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4M8 12l3-3 2 2 3-3"/>',
        'foto' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-8 8"/>',
    ];
@endphp

@section('contenido')
    <a class="back-link" href="{{ route('participante.capacitaciones.index') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 18l-6-6 6-6"/></svg>
        Mis capacitaciones
    </a>

    {{-- ============ Encabezado ============ --}}
    <section class="course-hero">
        @if ($capacitacion->imagen_portada_path)
            <img class="course-hero-bg" src="{{ route('capacitaciones.portada', $capacitacion) }}" alt="" aria-hidden="true">
        @endif
        <div class="course-hero-body">
            <span class="kicker-chip">{{ $capacitacion->categoria ?? 'Capacitación' }}</span>
            <h1>{{ $capacitacion->nombre }}</h1>
            @if ($capacitacion->descripcion)
                <p>{{ $capacitacion->descripcion }}</p>
            @endif
            <div class="course-hero-meta">
                <span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M10.3 9l4.4 3-4.4 3z" fill="currentColor" stroke="none"/></svg>
                    {{ $capacitacion->videos->count() }} {{ $capacitacion->videos->count() === 1 ? 'video' : 'videos' }}
                </span>
                @if ($capacitacion->materiales->isNotEmpty())
                    <span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $iconoMaterial['documento'] !!}</svg>
                        {{ $capacitacion->materiales->count() }} {{ $capacitacion->materiales->count() === 1 ? 'material' : 'materiales' }}
                    </span>
                @endif
            </div>
        </div>

        <div class="course-hero-progress">
            <span class="course-hero-pct" data-resumen-pct>{{ $avance['porcentaje'] }}%</span>
            <span class="bar"><span @class(['bar-fill', 'is-done' => $avance['completa']]) data-resumen-bar style="--avance: {{ $avance['porcentaje'] }}"></span></span>
            <small data-resumen-texto>{{ $avance['hechos'] }} de {{ $avance['total'] }} contenidos obligatorios</small>
        </div>
    </section>

    @if ($capacitacion->instrucciones)
        <div class="callout">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
            <p>{{ $capacitacion->instrucciones }}</p>
        </div>
    @endif

    <div class="course-layout">

        {{-- ============ Contenidos ============ --}}
        <div class="lessons">
            @foreach ($capacitacion->videos as $video)
                @php($progreso = $progresos->get($video->id))
                @php($pct = (int) ($progreso->porcentaje_maximo_reportado ?? 0))
                @php($confirmado = (bool) $progreso?->confirmado)
                <article class="lesson glass" id="video-{{ $video->id }}">
                    <header class="lesson-head">
                        <span class="lesson-num">{{ $loop->iteration }}</span>
                        <div class="lesson-title">
                            <small>Video {{ $loop->iteration }} de {{ $loop->count }}</small>
                            <h2>{{ $video->titulo }}</h2>
                        </div>
                        <span @class(['chip', 'chip-lit' => $video->obligatorio, 'chip-muted' => ! $video->obligatorio])>{{ $video->obligatorio ? 'Obligatorio' : 'Opcional' }}</span>
                    </header>

                    <div class="player">
                        <div id="player-{{ $video->id }}"></div>
                    </div>

                    <footer class="lesson-foot">
                        <div class="watch">
                            <span class="watch-text">
                                Visto: <strong data-progreso-pct="{{ $video->id }}">{{ $pct }}%</strong>
                                <span class="watch-min">· mínimo {{ $video->porcentaje_minimo_reproduccion }}%</span>
                            </span>
                            <span class="bar watch-bar" style="--min: {{ $video->porcentaje_minimo_reproduccion }}">
                                <span class="bar-fill" data-progreso-bar="{{ $video->id }}" style="--avance: {{ $pct }}"></span>
                            </span>
                        </div>

                        @if ($confirmado)
                            <span class="done-badge">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4 4 10-10"/></svg>
                                Confirmado
                            </span>
                        @else
                            {{-- Habilitado desde el servidor si ya había alcanzado el mínimo en una visita anterior. --}}
                            <button type="button" class="btn btn-primary btn-pill"
                                data-boton-confirmar="{{ $video->id }}"
                                data-minimo="{{ $video->porcentaje_minimo_reproduccion }}"
                                @disabled($pct < $video->porcentaje_minimo_reproduccion)>
                                Confirmo que vi este video
                            </button>
                        @endif
                    </footer>
                </article>
            @endforeach

            @foreach ($capacitacion->materiales as $material)
                @php($visto = $materialesVistos->contains($material->id))
                <article class="lesson glass" id="material-{{ $material->id }}">
                    <header class="lesson-head">
                        <span class="lesson-num is-material" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $iconoMaterial[$material->tipo] ?? $iconoMaterial['documento'] !!}</svg>
                        </span>
                        <div class="lesson-title">
                            <small>Material · {{ strtoupper($material->extension) }} · {{ $material->tamanoLegible() }}</small>
                            <h2>{{ $material->titulo }}</h2>
                        </div>
                        <span @class(['chip', 'chip-lit' => $material->obligatorio, 'chip-muted' => ! $material->obligatorio])>{{ $material->obligatorio ? 'Obligatorio' : 'Opcional' }}</span>
                    </header>

                    @if ($material->esPrevisualizableEnNavegador())
                        <div class="preview-material" id="vista-material-{{ $material->id }}">
                            <button type="button" class="icon-btn preview-full" data-pantalla-completa="{{ $material->id }}" title="Ver en pantalla completa" aria-label="Ver en pantalla completa">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H5a2 2 0 00-2 2v3m18 0V5a2 2 0 00-2-2h-3m0 18h3a2 2 0 002-2v-3M3 16v3a2 2 0 002 2h3"/></svg>
                            </button>
                            @if ($material->tipo === 'foto')
                                <img src="{{ route('participante.materiales.ver', $material) }}" alt="{{ $material->titulo }}" loading="lazy" decoding="async" data-material-vista="{{ $material->id }}">
                            @else
                                <iframe src="{{ route('participante.materiales.ver', $material) }}" title="{{ $material->titulo }}" loading="lazy" data-material-vista="{{ $material->id }}"></iframe>
                            @endif
                        </div>
                    @else
                        <div class="preview-none">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $iconoMaterial[$material->tipo] ?? $iconoMaterial['documento'] !!}</svg>
                            <p>Este archivo ({{ strtoupper($material->extension) }}) no se puede ver en el navegador. Descárgalo para abrirlo.</p>
                        </div>
                    @endif

                    <footer class="lesson-foot">
                        <span class="watch-text">{{ $material->nombre_original }}</span>
                        <span class="lesson-actions">
                            <span @class(['done-badge', 'is-hidden' => ! $visto]) data-material-badge="{{ $material->id }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4 4 10-10"/></svg>
                                Visto
                            </span>
                            <a class="btn btn-ghost btn-pill" href="{{ route('participante.materiales.descargar', $material) }}" data-material-descarga="{{ $material->id }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 19h16"/></svg>
                                Descargar
                            </a>
                        </span>
                    </footer>
                </article>
            @endforeach

            @if ($capacitacion->videos->isEmpty() && $capacitacion->materiales->isEmpty())
                <section class="glass block empty-state">
                    <h2>Esta capacitación aún no tiene contenido</h2>
                    <p>Vuelve más tarde: tu empresa está preparando los videos y materiales.</p>
                </section>
            @endif
        </div>

        {{-- ============ Índice lateral + evaluación ============ --}}
        <aside class="course-aside">
            <section class="glass block">
                <header class="block-head"><h2>Contenido</h2></header>
                <ol class="checklist">
                    @foreach ($capacitacion->videos as $video)
                        @php($p = $progresos->get($video->id))
                        @php($hecho = $p && $p->confirmado && $p->porcentaje_maximo_reportado >= $video->porcentaje_minimo_reproduccion)
                        <li @class(['is-done' => $hecho])
                            data-item="video-{{ $video->id }}" data-obligatorio="{{ $video->obligatorio ? 1 : 0 }}" data-hecho="{{ $hecho ? 1 : 0 }}">
                            <a href="#video-{{ $video->id }}">
                                <span class="check-dot" aria-hidden="true"></span>
                                <span class="checklist-name">{{ $video->titulo }}</span>
                                @unless ($video->obligatorio)<small>opcional</small>@endunless
                            </a>
                        </li>
                    @endforeach
                    @foreach ($capacitacion->materiales as $material)
                        @php($hecho = $materialesVistos->contains($material->id))
                        <li @class(['is-done' => $hecho])
                            data-item="material-{{ $material->id }}" data-obligatorio="{{ $material->obligatorio ? 1 : 0 }}" data-hecho="{{ $hecho ? 1 : 0 }}">
                            <a href="#material-{{ $material->id }}">
                                <span class="check-dot" aria-hidden="true"></span>
                                <span class="checklist-name">{{ $material->titulo }}</span>
                                @unless ($material->obligatorio)<small>opcional</small>@endunless
                            </a>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section @class(['glass', 'block', 'eval-card', 'is-ready' => $evaluacionHabilitada]) data-eval-card>
                <span class="eval-card-icon" aria-hidden="true">
                    <svg class="icon-lock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/></svg>
                    <svg class="icon-ready" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="4" width="12" height="17" rx="2"/><path d="M9 13l2 2 4-4"/></svg>
                </span>
                <div class="eval-card-copy">
                    <strong class="when-locked">Evaluación bloqueada</strong>
                    <strong class="when-ready">¡Contenido completo!</strong>
                    <p class="when-locked">Completa y confirma los videos, y abre los materiales obligatorios para habilitarla.</p>
                    <p class="when-ready">{{ $tieneEvaluacion ? 'Ya puedes presentar la evaluación de esta capacitación.' : 'Terminaste todos los contenidos obligatorios.' }}</p>
                </div>
                @if ($tieneEvaluacion)
                    <a class="btn btn-primary btn-glow when-ready" href="{{ route('participante.evaluaciones.index') }}">
                        Ir a la evaluación
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                @endif
            </section>
        </aside>
    </div>

    <div class="toast-zone" aria-live="polite" data-toasts></div>

    <script>
        (function () {
            const CSRF_TOKEN = @json(csrf_token());
            const URL_PROGRESO = @json(url('/panel/videos')) + '/';
            const VIDEOS = @json($capacitacion->videos->map(fn ($v) => ['id' => $v->id, 'youtubeId' => $v->youtube_video_id])->values());
            const players = {};
            const maximos = {};

            // ---------- Avisos breves ----------
            const zonaAvisos = document.querySelector('[data-toasts]');
            function avisar(texto, tipo = 'ok') {
                const aviso = document.createElement('div');
                aviso.className = 'toast-msg is-' + tipo;
                aviso.textContent = texto;
                zonaAvisos.append(aviso);
                setTimeout(() => aviso.classList.add('is-leaving'), 3200);
                setTimeout(() => aviso.remove(), 3700);
            }

            // ---------- Resumen y desbloqueo de la evaluación, en vivo ----------
            function marcarHecho(item) {
                const li = document.querySelector(`[data-item="${item}"]`);
                if (!li || li.dataset.hecho === '1') return;
                li.dataset.hecho = '1';
                li.classList.add('is-done');
                recalcular();
            }

            function recalcular() {
                const obligatorios = [...document.querySelectorAll('[data-item][data-obligatorio="1"]')];
                const hechos = obligatorios.filter((li) => li.dataset.hecho === '1').length;
                const total = obligatorios.length;
                const pct = total ? Math.round(hechos / total * 100) : 100;

                document.querySelector('[data-resumen-pct]').textContent = pct + '%';
                const barra = document.querySelector('[data-resumen-bar]');
                barra.style.setProperty('--avance', pct);
                barra.classList.toggle('is-done', hechos >= total);
                document.querySelector('[data-resumen-texto]').textContent = `${hechos} de ${total} contenidos obligatorios`;

                const tarjeta = document.querySelector('[data-eval-card]');
                if (hechos >= total && !tarjeta.classList.contains('is-ready')) {
                    tarjeta.classList.add('is-ready');
                    avisar('¡Completaste el contenido obligatorio!');
                }
            }

            // ---------- Materiales ----------
            // Abrir la vista previa (o descargar) ya cuenta como visto en el servidor.
            function materialVisto(id) {
                const badge = document.querySelector(`[data-material-badge="${id}"]`);
                if (badge) badge.classList.remove('is-hidden');
                marcarHecho('material-' + id);
            }
            document.querySelectorAll('[data-material-vista]').forEach((el) => {
                const id = el.dataset.materialVista;
                if (el.complete) materialVisto(id);
                el.addEventListener('load', () => materialVisto(id));
            });
            document.querySelectorAll('[data-material-descarga]').forEach((a) => {
                a.addEventListener('click', () => materialVisto(a.dataset.materialDescarga));
            });

            document.querySelectorAll('[data-pantalla-completa]').forEach((boton) => {
                boton.addEventListener('click', () => {
                    const contenedor = document.getElementById('vista-material-' + boton.dataset.pantallaCompleta);
                    const pedir = contenedor && (contenedor.requestFullscreen || contenedor.webkitRequestFullscreen);
                    if (pedir) pedir.call(contenedor);
                });
            });

            // ---------- Videos: progreso y confirmación ----------
            function pintarProgreso(videoId, pct) {
                const texto = document.querySelector(`[data-progreso-pct="${videoId}"]`);
                const barra = document.querySelector(`[data-progreso-bar="${videoId}"]`);
                if (texto) texto.textContent = pct + '%';
                if (barra) barra.style.setProperty('--avance', pct);

                const boton = document.querySelector(`[data-boton-confirmar="${videoId}"]`);
                if (boton && boton.disabled && pct >= parseInt(boton.dataset.minimo, 10)) {
                    boton.disabled = false;
                    boton.classList.add('is-pulse');
                }
            }

            function reportarProgreso(videoId) {
                const player = players[videoId];
                if (!player || typeof player.getDuration !== 'function') return;
                const duracion = player.getDuration();
                if (!duracion) return;

                const pct = Math.min(100, Math.round(player.getCurrentTime() / duracion * 100));
                if (pct <= (maximos[videoId] || 0)) return;
                maximos[videoId] = pct;

                fetch(`${URL_PROGRESO}${videoId}/progreso`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                    body: JSON.stringify({ porcentaje: pct }),
                })
                    .then((r) => r.ok ? r.json() : Promise.reject(r))
                    .then((data) => pintarProgreso(videoId, data.porcentaje_maximo))
                    .catch(() => { maximos[videoId] = 0; }); // se reintenta en el siguiente reporte
            }

            document.querySelectorAll('[data-boton-confirmar]').forEach((boton) => {
                boton.addEventListener('click', () => {
                    const videoId = boton.dataset.botonConfirmar;
                    boton.disabled = true;
                    fetch(`${URL_PROGRESO}${videoId}/confirmar`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                    })
                        .then((r) => r.json().then((data) => ({ ok: r.ok && data.ok, data })))
                        .then(({ ok, data }) => {
                            if (ok) {
                                const badge = document.createElement('span');
                                badge.className = 'done-badge is-new';
                                badge.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4 4 10-10"/></svg>Confirmado';
                                boton.replaceWith(badge);
                                marcarHecho('video-' + videoId);
                            } else {
                                boton.disabled = false;
                                avisar(data.mensaje || 'Aún no se puede confirmar este video.', 'error');
                            }
                        })
                        .catch(() => {
                            boton.disabled = false;
                            avisar('No hay conexión. Intenta de nuevo en un momento.', 'error');
                        });
                });
            });

            // Cada reproductor de YouTube pesa bastante: se crea solo cuando su tarjeta se
            // acerca a la pantalla (y la API de YouTube se descarga recién con el primero).
            function crearReproductor(video) {
                if (players[video.id]) return;
                players[video.id] = 'pendiente';
                players[video.id] = new YT.Player('player-' + video.id, {
                    videoId: video.youtubeId,
                    playerVars: { rel: 0, modestbranding: 1 },
                    events: {
                        onReady: () => setInterval(() => reportarProgreso(video.id), 5000),
                    },
                });
            }

            let apiLista = null;
            function cargarApiYouTube() {
                if (apiLista) return apiLista;
                apiLista = new Promise((resolver) => {
                    window.onYouTubeIframeAPIReady = resolver;
                    const s = document.createElement('script');
                    s.src = 'https://www.youtube.com/iframe_api';
                    document.head.append(s);
                });
                return apiLista;
            }

            const observador = 'IntersectionObserver' in window
                ? new IntersectionObserver((entradas) => {
                    entradas.forEach((entrada) => {
                        if (!entrada.isIntersecting) return;
                        observador.unobserve(entrada.target);
                        const video = VIDEOS.find((v) => 'video-' + v.id === entrada.target.id);
                        if (video) cargarApiYouTube().then(() => crearReproductor(video));
                    });
                }, { rootMargin: '400px 0px' })
                : null;

            VIDEOS.forEach((video) => {
                const tarjeta = document.getElementById('video-' + video.id);
                if (observador && tarjeta) observador.observe(tarjeta);
                else cargarApiYouTube().then(() => crearReproductor(video));
            });
        })();
    </script>
@endsection
