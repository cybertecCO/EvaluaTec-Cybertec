@extends('layouts.participante')

@section('titulo', $capacitacion->nombre)

@section('contenido')
    <a href="{{ route('participante.capacitaciones.index') }}" class="text-xs text-cybertec-acento hover:underline">&larr; Mis capacitaciones</a>

    <h1 class="text-lg font-semibold text-cybertec-acento mt-2 mb-1">{{ $capacitacion->nombre }}</h1>
    <p class="text-sm text-gray-500 mb-2">{{ $capacitacion->descripcion }}</p>

    @if ($capacitacion->instrucciones)
        <div class="bg-cybertec-acento/10 text-sm rounded-md p-3 mb-6">{{ $capacitacion->instrucciones }}</div>
    @endif

    <div id="banner-evaluacion" class="mb-6 rounded-md px-4 py-3 text-sm {{ $evaluacionHabilitada ? 'bg-green-50 text-green-800 border border-green-200' : 'bg-gray-100 text-gray-600' }}">
        @if ($evaluacionHabilitada)
            Completaste los videos y materiales obligatorios.
            @if ($tieneEvaluacion)
                <a href="{{ route('participante.evaluaciones.index') }}" class="font-medium underline">Ir a la evaluación</a>
            @endif
        @else
            Completa y confirma todos los videos, y abre o descarga todos los materiales obligatorios, para habilitar la evaluación.
        @endif
    </div>

    <div class="space-y-8">
        @foreach ($capacitacion->videos as $video)
            @php($progreso = $progresos->get($video->id))
            <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4" data-video-card="{{ $video->id }}">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-sm font-medium">{{ $video->titulo }}</p>
                    <span class="text-xs px-2 py-0.5 rounded-full {{ $video->obligatorio ? 'bg-cybertec-acento text-white' : 'bg-gray-100 text-gray-600' }}">
                        {{ $video->obligatorio ? 'Obligatorio' : 'Opcional' }}
                    </span>
                </div>

                <div class="aspect-video mb-3">
                    <div id="player-{{ $video->id }}" class="w-full h-full"></div>
                </div>

                <div class="flex items-center justify-between text-xs text-gray-500">
                    <span data-progreso-texto="{{ $video->id }}">
                        Progreso reportado: {{ $progreso->porcentaje_maximo_reportado ?? 0 }}% (mínimo {{ $video->porcentaje_minimo_reproduccion }}%)
                    </span>

                    @if ($progreso?->confirmado)
                        <span class="text-green-600 font-medium">✓ Confirmado</span>
                    @else
                        <button type="button"
                            data-boton-confirmar="{{ $video->id }}"
                            data-minimo="{{ $video->porcentaje_minimo_reproduccion }}"
                            disabled
                            class="bg-cybertec-acento text-white px-3 py-1 rounded-md disabled:opacity-40">
                            Confirmo haber visto este video
                        </button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    @if ($capacitacion->materiales->isNotEmpty())
        <div class="space-y-8 mt-8">
            @foreach ($capacitacion->materiales as $material)
                <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4">
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-sm font-medium">
                            @switch($material->tipo)
                                @case('documento') 📄 @break
                                @case('diapositiva') 📊 @break
                                @case('foto') 🖼️ @break
                            @endswitch
                            {{ $material->titulo }}
                        </p>
                        <span class="flex items-center gap-2">
                            <span class="text-xs px-2 py-0.5 rounded-full {{ $material->obligatorio ? 'bg-cybertec-acento text-white' : 'bg-gray-100 text-gray-600' }}">
                                {{ $material->obligatorio ? 'Obligatorio' : 'Opcional' }}
                            </span>
                            @if ($materialesVistos->contains($material->id))
                                <span class="text-xs text-green-600 font-medium">✓ Visto</span>
                            @endif
                        </span>
                    </div>

                    @if ($material->esPrevisualizableEnNavegador())
                        @if ($material->tipo === 'foto')
                            <div id="vista-material-{{ $material->id }}" class="relative rounded-md overflow-hidden bg-gray-50 mb-3 preview-material">
                                <button type="button" data-pantalla-completa="{{ $material->id }}"
                                        class="absolute top-2 right-2 bg-black/50 hover:bg-black/70 text-white rounded-md p-1.5 z-10" title="Ver en pantalla completa">
                                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M8 3H5a2 2 0 00-2 2v3m18 0V5a2 2 0 00-2-2h-3m0 18h3a2 2 0 002-2v-3M3 16v3a2 2 0 002 2h3"/>
                                    </svg>
                                </button>
                                <img src="{{ route('participante.materiales.ver', $material) }}"
                                     alt="{{ $material->titulo }}" class="w-full max-h-[560px] object-contain mx-auto">
                            </div>
                        @else
                            <div id="vista-material-{{ $material->id }}" class="relative mb-3 preview-material">
                                <button type="button" data-pantalla-completa="{{ $material->id }}"
                                        class="absolute top-2 right-2 bg-black/50 hover:bg-black/70 text-white rounded-md p-1.5 z-10" title="Ver en pantalla completa">
                                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M8 3H5a2 2 0 00-2 2v3m18 0V5a2 2 0 00-2-2h-3m0 18h3a2 2 0 002-2v-3M3 16v3a2 2 0 002 2h3"/>
                                    </svg>
                                </button>
                                <iframe src="{{ route('participante.materiales.ver', $material) }}"
                                        class="w-full h-[560px] rounded-md border border-gray-100"></iframe>
                            </div>
                        @endif
                    @else
                        <div class="bg-gray-50 border border-gray-100 rounded-md p-6 text-center text-sm text-gray-500 mb-3">
                            Vista previa no disponible para este tipo de archivo ({{ strtoupper($material->extension) }}).
                            Descárgalo para verlo.
                        </div>
                    @endif

                    <div class="flex items-center justify-between text-xs text-gray-500">
                        <span>{{ $material->nombre_original }} · {{ $material->tamanoLegible() }}</span>
                        @unless ($material->esPrevisualizableEnNavegador())
                            <a href="{{ route('participante.materiales.descargar', $material) }}" class="text-cybertec-blue font-medium hover:underline">
                                Descargar
                            </a>
                        @endunless
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <style>
        .preview-material:fullscreen {
            width: 100vw;
            height: 100vh;
            background: #000;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .preview-material:fullscreen img,
        .preview-material:fullscreen iframe {
            max-width: 100%;
            max-height: 100%;
            width: 100%;
            height: 100%;
        }
    </style>

    <script>
        document.querySelectorAll('[data-pantalla-completa]').forEach(boton => {
            boton.addEventListener('click', () => {
                const contenedor = document.getElementById('vista-material-' + boton.dataset.pantallaCompleta);
                if (!contenedor) return;

                const solicitar = contenedor.requestFullscreen || contenedor.webkitRequestFullscreen;
                if (solicitar) {
                    solicitar.call(contenedor);
                }
            });
        });
    </script>

    <script src="https://www.youtube.com/iframe_api"></script>
    <script>
        const CSRF_TOKEN = @json(csrf_token());
        const VIDEOS = @json($capacitacion->videos->map(fn ($v) => ['id' => $v->id, 'youtubeId' => $v->youtube_video_id])->values());
        const players = {};
        const maximosReportados = {};

        function onYouTubeIframeAPIReady() {
            VIDEOS.forEach(video => {
                players[video.id] = new YT.Player('player-' + video.id, {
                    videoId: video.youtubeId,
                    events: {
                        onReady: () => {
                            setInterval(() => reportarProgreso(video.id), 5000);
                        },
                    },
                });
            });
        }

        function reportarProgreso(videoId) {
            const player = players[videoId];
            if (!player || typeof player.getDuration !== 'function') return;

            const duracion = player.getDuration();
            const actual = player.getCurrentTime();
            if (!duracion) return;

            const porcentaje = Math.min(100, Math.round((actual / duracion) * 100));
            if (porcentaje <= (maximosReportados[videoId] || 0)) return;

            maximosReportados[videoId] = porcentaje;

            fetch(`/panel/videos/${videoId}/progreso`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                body: JSON.stringify({ porcentaje }),
            })
                .then(r => r.json())
                .then(data => {
                    const texto = document.querySelector(`[data-progreso-texto="${videoId}"]`);
                    if (texto) {
                        texto.textContent = `Progreso reportado: ${data.porcentaje_maximo}%`;
                    }

                    const boton = document.querySelector(`[data-boton-confirmar="${videoId}"]`);
                    if (boton && data.porcentaje_maximo >= parseInt(boton.dataset.minimo, 10)) {
                        boton.disabled = false;
                    }
                });
        }

        document.querySelectorAll('[data-boton-confirmar]').forEach(boton => {
            boton.addEventListener('click', () => {
                const videoId = boton.dataset.videoId || boton.getAttribute('data-boton-confirmar');

                fetch(`/panel/videos/${videoId}/confirmar`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                })
                    .then(r => r.json())
                    .then(data => {
                        if (data.ok) {
                            boton.outerHTML = '<span class="text-green-600 font-medium">✓ Confirmado</span>';
                        } else {
                            alert(data.mensaje || 'No fue posible confirmar todavía.');
                        }
                    });
            });
        });
    </script>
@endsection
