<?php $__env->startSection('titulo', $capacitacion->nombre); ?>

<?php $__env->startSection('contenido'); ?>
    <a href="<?php echo e(route('participante.capacitaciones.index')); ?>" class="text-xs text-cybertec-acento hover:underline">&larr; Mis capacitaciones</a>

    <h1 class="text-lg font-semibold text-cybertec-acento mt-2 mb-1"><?php echo e($capacitacion->nombre); ?></h1>
    <p class="text-sm text-gray-500 mb-2"><?php echo e($capacitacion->descripcion); ?></p>

    <?php if($capacitacion->instrucciones): ?>
        <div class="bg-cybertec-acento/10 text-sm rounded-md p-3 mb-6"><?php echo e($capacitacion->instrucciones); ?></div>
    <?php endif; ?>

    <div id="banner-evaluacion" class="mb-6 rounded-md px-4 py-3 text-sm <?php echo e($evaluacionHabilitada ? 'bg-green-50 text-green-800 border border-green-200' : 'bg-gray-100 text-gray-600'); ?>">
        <?php if($evaluacionHabilitada): ?>
            Completaste los videos y materiales obligatorios.
            <?php if($tieneEvaluacion): ?>
                <a href="<?php echo e(route('participante.evaluaciones.index')); ?>" class="font-medium underline">Ir a la evaluación</a>
            <?php endif; ?>
        <?php else: ?>
            Completa y confirma todos los videos, y abre o descarga todos los materiales obligatorios, para habilitar la evaluación.
        <?php endif; ?>
    </div>

    <div class="space-y-8">
        <?php $__currentLoopData = $capacitacion->videos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $video): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php ($progreso = $progresos->get($video->id)); ?>
            <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4" data-video-card="<?php echo e($video->id); ?>">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-sm font-medium"><?php echo e($video->titulo); ?></p>
                    <span class="text-xs px-2 py-0.5 rounded-full <?php echo e($video->obligatorio ? 'bg-cybertec-acento text-white' : 'bg-gray-100 text-gray-600'); ?>">
                        <?php echo e($video->obligatorio ? 'Obligatorio' : 'Opcional'); ?>

                    </span>
                </div>

                <div class="aspect-video mb-3">
                    <div id="player-<?php echo e($video->id); ?>" class="w-full h-full"></div>
                </div>

                <div class="flex items-center justify-between text-xs text-gray-500">
                    <span data-progreso-texto="<?php echo e($video->id); ?>">
                        Progreso reportado: <?php echo e($progreso->porcentaje_maximo_reportado ?? 0); ?>% (mínimo <?php echo e($video->porcentaje_minimo_reproduccion); ?>%)
                    </span>

                    <?php if($progreso?->confirmado): ?>
                        <span class="text-green-600 font-medium">✓ Confirmado</span>
                    <?php else: ?>
                        <button type="button"
                            data-boton-confirmar="<?php echo e($video->id); ?>"
                            data-minimo="<?php echo e($video->porcentaje_minimo_reproduccion); ?>"
                            disabled
                            class="bg-cybertec-acento text-white px-3 py-1 rounded-md disabled:opacity-40">
                            Confirmo haber visto este video
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    <?php if($capacitacion->materiales->isNotEmpty()): ?>
        <div class="space-y-8 mt-8">
            <?php $__currentLoopData = $capacitacion->materiales; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $material): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4">
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-sm font-medium">
                            <?php switch($material->tipo):
                                case ('documento'): ?> 📄 <?php break; ?>
                                <?php case ('diapositiva'): ?> 📊 <?php break; ?>
                                <?php case ('foto'): ?> 🖼️ <?php break; ?>
                            <?php endswitch; ?>
                            <?php echo e($material->titulo); ?>

                        </p>
                        <span class="flex items-center gap-2">
                            <span class="text-xs px-2 py-0.5 rounded-full <?php echo e($material->obligatorio ? 'bg-cybertec-acento text-white' : 'bg-gray-100 text-gray-600'); ?>">
                                <?php echo e($material->obligatorio ? 'Obligatorio' : 'Opcional'); ?>

                            </span>
                            <?php if($materialesVistos->contains($material->id)): ?>
                                <span class="text-xs text-green-600 font-medium">✓ Visto</span>
                            <?php endif; ?>
                        </span>
                    </div>

                    <?php if($material->esPrevisualizableEnNavegador()): ?>
                        <?php if($material->tipo === 'foto'): ?>
                            <div id="vista-material-<?php echo e($material->id); ?>" class="relative rounded-md overflow-hidden bg-gray-50 mb-3 preview-material">
                                <button type="button" data-pantalla-completa="<?php echo e($material->id); ?>"
                                        class="absolute top-2 right-2 bg-black/50 hover:bg-black/70 text-white rounded-md p-1.5 z-10" title="Ver en pantalla completa">
                                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M8 3H5a2 2 0 00-2 2v3m18 0V5a2 2 0 00-2-2h-3m0 18h3a2 2 0 002-2v-3M3 16v3a2 2 0 002 2h3"/>
                                    </svg>
                                </button>
                                <img src="<?php echo e(route('participante.materiales.ver', $material)); ?>"
                                     alt="<?php echo e($material->titulo); ?>" class="w-full max-h-[560px] object-contain mx-auto">
                            </div>
                        <?php else: ?>
                            <div id="vista-material-<?php echo e($material->id); ?>" class="relative mb-3 preview-material">
                                <button type="button" data-pantalla-completa="<?php echo e($material->id); ?>"
                                        class="absolute top-2 right-2 bg-black/50 hover:bg-black/70 text-white rounded-md p-1.5 z-10" title="Ver en pantalla completa">
                                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M8 3H5a2 2 0 00-2 2v3m18 0V5a2 2 0 00-2-2h-3m0 18h3a2 2 0 002-2v-3M3 16v3a2 2 0 002 2h3"/>
                                    </svg>
                                </button>
                                <iframe src="<?php echo e(route('participante.materiales.ver', $material)); ?>"
                                        class="w-full h-[560px] rounded-md border border-gray-100"></iframe>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="bg-gray-50 border border-gray-100 rounded-md p-6 text-center text-sm text-gray-500 mb-3">
                            Vista previa no disponible para este tipo de archivo (<?php echo e(strtoupper($material->extension)); ?>).
                            Descárgalo para verlo.
                        </div>
                    <?php endif; ?>

                    <div class="flex items-center justify-between text-xs text-gray-500">
                        <span><?php echo e($material->nombre_original); ?> · <?php echo e($material->tamanoLegible()); ?></span>
                        <?php if (! ($material->esPrevisualizableEnNavegador())): ?>
                            <a href="<?php echo e(route('participante.materiales.descargar', $material)); ?>" class="text-cybertec-blue font-medium hover:underline">
                                Descargar
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    <?php endif; ?>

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
        const CSRF_TOKEN = <?php echo json_encode(csrf_token(), 15, 512) ?>;
        const VIDEOS = <?php echo json_encode($capacitacion->videos->map(fn ($v) => ['id' => $v->id, 'youtubeId' => $v->youtube_video_id])->values(), 512) ?>;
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
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.participante', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/participante/capacitaciones/show.blade.php ENDPATH**/ ?>