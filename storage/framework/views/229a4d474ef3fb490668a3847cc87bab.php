<?php $__env->startSection('titulo', 'Mis diplomas'); ?>

<?php $__env->startSection('contenido'); ?>
    <h1 class="text-lg font-semibold text-cybertec-acento mb-4">Mis diplomas</h1>

    <div class="space-y-3">
        <?php $__empty_1 = true; $__currentLoopData = $certificados; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $certificado): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 flex items-center gap-4">
                <span class="shrink-0 w-6 text-sm font-semibold text-gray-400 text-center"><?php echo e($loop->iteration); ?></span>

                <div class="relative shrink-0 w-28 h-20 rounded-md border border-gray-200 overflow-hidden bg-gray-50">
                    <iframe src="<?php echo e(route('participante.certificados.previsualizar', $certificado)); ?>#toolbar=0&navpanes=0&scrollbar=0&view=FitH"
                        class="absolute top-0 left-0 origin-top-left pointer-events-none"
                        style="width: 400%; height: 400%; transform: scale(0.25);"
                        tabindex="-1" loading="lazy" title="Miniatura del diploma"></iframe>
                </div>

                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium truncate"><?php echo e($certificado->intento->evaluacion->nombre); ?></p>
                    <p class="text-xs text-gray-500 truncate">
                        <?php echo e($certificado->intento->evaluacion->capacitacion->nombre ?? ''); ?>

                        · Emitido el <?php echo e($certificado->generado_at?->format('d/m/Y')); ?>

                    </p>
                    <p class="text-xs text-gray-400 mt-1">Código: <?php echo e($certificado->codigo_unico); ?></p>
                </div>

                <a href="<?php echo e(route('participante.certificados.descargar', $certificado)); ?>"
                    class="shrink-0 inline-flex items-center gap-1.5 bg-cybertec-acento hover:bg-cybertec-navy text-white text-sm px-4 py-2 rounded-md">
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3v12m0 0l-4-4m4 4l4-4M4 19h16"/>
                    </svg>
                    Descargar
                </a>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="text-sm text-gray-400">Aún no tienes diplomas. Aprueba una evaluación para obtener el primero.</p>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.participante', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/participante/certificados/index.blade.php ENDPATH**/ ?>