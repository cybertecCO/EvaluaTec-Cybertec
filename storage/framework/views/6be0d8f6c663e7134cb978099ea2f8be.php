<?php $__env->startSection('titulo', 'Resultado'); ?>

<?php $__env->startSection('contenido'); ?>
    <?php ($resultado = $intento->resultado); ?>

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 mb-6 text-center">
        <h1 class="text-lg font-semibold text-cybertec-acento mb-2"><?php echo e($intento->evaluacion->nombre); ?></h1>

        <?php if($intento->estado === 'vencido'): ?>
            <p class="text-xs text-yellow-700 bg-yellow-50 border border-yellow-200 rounded-md px-3 py-2 inline-block mb-4">
                Esta evaluación se entregó automáticamente porque se agotó el tiempo disponible.
            </p>
        <?php endif; ?>

        <?php if($intento->evaluacion->mostrar_puntaje): ?>
            <p class="text-4xl font-bold <?php echo e($resultado->aprobado ? 'text-green-600' : 'text-red-600'); ?> mb-1">
                <?php echo e(rtrim(rtrim(number_format((float) $resultado->porcentaje, 2), '0'), '.')); ?>%
            </p>
            <p class="text-sm text-gray-500 mb-4">
                <?php echo e($resultado->correctas); ?> de <?php echo e($resultado->preguntas_totales); ?> correctas
            </p>
        <?php endif; ?>

        <span class="<?php echo \Illuminate\Support\Arr::toCssClasses([
            'px-4 py-1.5 rounded-full text-sm font-medium',
            'bg-green-100 text-green-700' => $resultado->aprobado,
            'bg-red-100 text-red-700' => ! $resultado->aprobado,
        ]); ?>">
            <?php echo e($resultado->aprobado ? 'Aprobado' : 'No aprobado'); ?>

        </span>

        <?php if($resultado->aprobado): ?>
            <?php if($intento->certificado): ?>
                <div class="mt-4">
                    <a href="<?php echo e(route('participante.certificados.descargar', $intento->certificado)); ?>"
                        class="inline-block bg-cybertec-acento hover:bg-cybertec-navy text-white text-sm px-4 py-2 rounded-md">
                        Descargar diploma (PDF)
                    </a>
                    <p class="text-xs text-gray-400 mt-2">
                        También lo enviamos a tu correo. Código de verificación: <?php echo e($intento->certificado->codigo_unico); ?>

                    </p>
                </div>
            <?php else: ?>
                <p class="text-xs text-gray-500 mt-4">
                    Tu diploma se está generando y llegará por correo en unos minutos.
                </p>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php if($intento->evaluacion->mostrar_respuestas_correctas): ?>
        <div class="space-y-4">
            <?php $__currentLoopData = $intento->preguntas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $intentoPregunta): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php ($respuesta = $intentoPregunta->respuesta); ?>
                <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4">
                    <p class="text-sm font-medium mb-2"><?php echo e($loop->iteration); ?>. <?php echo e($intentoPregunta->pregunta_texto_congelado); ?></p>
                    <ul class="text-xs space-y-1">
                        <?php $__currentLoopData = $intentoPregunta->opciones_congeladas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $opcion): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php ($fueSeleccionada = $respuesta && in_array($opcion['id'], $respuesta->idsSeleccionados())); ?>
                            <li class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'text-green-700 font-medium' => $opcion['es_correcta'],
                                'text-red-600' => $fueSeleccionada && ! $opcion['es_correcta'],
                            ]); ?>">
                                <?php echo e($opcion['texto']); ?>

                                <?php if($opcion['es_correcta']): ?> (correcta) <?php endif; ?>
                                <?php if($fueSeleccionada): ?> — tu respuesta <?php endif; ?>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    <?php endif; ?>

    <div class="mt-6">
        <a href="<?php echo e(route('participante.evaluaciones.index')); ?>" class="text-sm text-cybertec-acento hover:underline">
            &larr; Volver a mis evaluaciones
        </a>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.participante', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/participante/intentos/resultado.blade.php ENDPATH**/ ?>