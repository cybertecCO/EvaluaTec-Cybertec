<?php $__env->startSection('titulo', $intento->evaluacion->nombre); ?>

<?php $__env->startSection('contenido'); ?>
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-lg font-semibold text-cybertec-acento"><?php echo e($intento->evaluacion->nombre); ?></h1>
        <?php if($intento->evaluacion->tiempo_limite_minutos): ?>
            <span id="cronometro" data-segundos="<?php echo e($intento->segundosRestantes()); ?>"
                class="text-sm font-mono bg-gray-100 rounded-full px-3 py-1"></span>
        <?php endif; ?>
    </div>

    <p class="text-xs text-gray-500 mb-6">
        Intento <?php echo e($intento->numero_intento); ?> · <?php echo e($intento->preguntas->count()); ?> pregunta(s)
        <?php if (! ($intento->evaluacion->permite_regresar)): ?>
            · No podrás cambiar una respuesta después de guardarla.
        <?php endif; ?>
    </p>

    <form method="POST" action="<?php echo e(route('participante.intentos.entregar', $intento)); ?>" id="form-entregar"
          onsubmit="return confirm('¿Entregar la evaluación? No podrás seguir respondiendo después.')">
        <?php echo csrf_field(); ?>

        <div class="space-y-6 mb-6">
            <?php $__currentLoopData = $intento->preguntas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $intentoPregunta): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php ($respuesta = $intentoPregunta->respuesta); ?>
                <?php ($multiple = $intentoPregunta->tipo_congelado === 'multiple'); ?>
                <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4" data-pregunta-card="<?php echo e($intentoPregunta->id); ?>">
                    <p class="text-sm font-medium mb-3"><?php echo e($loop->iteration); ?>. <?php echo e($intentoPregunta->pregunta_texto_congelado); ?></p>

                    <div class="space-y-2">
                        <?php $__currentLoopData = $intentoPregunta->opciones_congeladas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $opcion): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <label class="flex items-center gap-2 text-sm">
                                <input type="<?php echo e($multiple ? 'checkbox' : 'radio'); ?>"
                                    name="opcion-<?php echo e($intentoPregunta->id); ?>"
                                    value="<?php echo e($opcion['id']); ?>"
                                    data-intento-pregunta="<?php echo e($intentoPregunta->id); ?>"
                                    class="respuesta-input rounded border-gray-300"
                                    <?php if($respuesta && in_array($opcion['id'], $respuesta->idsSeleccionados())): echo 'checked'; endif; ?>
                                    <?php if($respuesta && ! $intento->evaluacion->permite_regresar): echo 'disabled'; endif; ?>>
                                <?php echo e($opcion['texto']); ?>

                            </label>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>

                    <p class="text-xs mt-2" data-estado-pregunta="<?php echo e($intentoPregunta->id); ?>">
                        <?php if($respuesta): ?>
                            <span class="text-green-600">Respuesta guardada.</span>
                        <?php endif; ?>
                    </p>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>

        <button type="submit" class="bg-cybertec-acento hover:bg-cybertec-navy text-white text-sm px-6 py-2 rounded-md">
            Entregar evaluación
        </button>
    </form>

    <script>
        const CSRF_TOKEN = <?php echo json_encode(csrf_token(), 15, 512) ?>;
        const URL_RESPONDER_BASE = <?php echo json_encode(route('participante.intentos.mostrar', $intento), 512) ?> + '/preguntas/';

        function guardarRespuesta(intentoPreguntaId, valores) {
            fetch(`${URL_RESPONDER_BASE}${intentoPreguntaId}/responder`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                body: JSON.stringify({ opciones: valores }),
            })
                .then(r => r.json())
                .then(data => {
                    const estado = document.querySelector(`[data-estado-pregunta="${intentoPreguntaId}"]`);
                    if (!estado) return;
                    estado.innerHTML = data.ok
                        ? '<span class="text-green-600">Respuesta guardada.</span>'
                        : `<span class="text-red-600">${data.mensaje || 'No se pudo guardar.'}</span>`;
                });
        }

        document.querySelectorAll('.respuesta-input').forEach(input => {
            input.addEventListener('change', () => {
                const intentoPreguntaId = input.dataset.intentoPregunta;
                const seleccionados = Array.from(
                    document.querySelectorAll(`.respuesta-input[data-intento-pregunta="${intentoPreguntaId}"]:checked`)
                ).map(el => parseInt(el.value, 10));

                guardarRespuesta(intentoPreguntaId, seleccionados);
            });
        });

        <?php if($intento->evaluacion->tiempo_limite_minutos): ?>
            (function () {
                const span = document.getElementById('cronometro');
                let restante = parseInt(span.dataset.segundos, 10);

                function formatear(segundos) {
                    const m = Math.floor(segundos / 60).toString().padStart(2, '0');
                    const s = (segundos % 60).toString().padStart(2, '0');
                    return `${m}:${s}`;
                }

                span.textContent = formatear(Math.max(0, restante));

                const intervalo = setInterval(() => {
                    restante -= 1;
                    span.textContent = formatear(Math.max(0, restante));

                    if (restante <= 0) {
                        clearInterval(intervalo);
                        document.getElementById('form-entregar').submit();
                    }
                }, 1000);
            })();
        <?php endif; ?>
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.participante', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/participante/intentos/mostrar.blade.php ENDPATH**/ ?>