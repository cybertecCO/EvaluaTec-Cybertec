<?php $__env->startSection('titulo', 'Mis evaluaciones'); ?>

<?php $__env->startSection('contenido'); ?>
    <h1 class="text-lg font-semibold text-cybertec-acento mb-4">Mis evaluaciones</h1>

    <?php if($porArea->isEmpty() && $generales->isEmpty()): ?>
        <p class="text-sm text-gray-400 text-center py-10">No tienes evaluaciones disponibles por ahora.</p>
    <?php else: ?>
        <?php $__currentLoopData = $porArea; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $nombreArea => $evaluacionesDeArea): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="mb-6">
                <h2 class="text-sm font-semibold text-cybertec-navy mb-2">
                    <?php echo e($nombreArea); ?> <span class="text-xs text-gray-400 font-normal">(<?php echo e($evaluacionesDeArea->count()); ?>)</span>
                </h2>
                <div class="space-y-3">
                    <?php $__currentLoopData = $evaluacionesDeArea; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $evaluacion): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php echo $__env->make('participante.evaluaciones._tarjeta', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

        <?php if($generales->isNotEmpty()): ?>
            <div class="mb-6">
                <h2 class="text-sm font-semibold text-cybertec-navy mb-2">
                    Generales <span class="text-xs text-gray-400 font-normal">(<?php echo e($generales->count()); ?>)</span>
                </h2>
                <div class="space-y-3">
                    <?php $__currentLoopData = $generales; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $evaluacion): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php echo $__env->make('participante.evaluaciones._tarjeta', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.participante', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/participante/evaluaciones/index.blade.php ENDPATH**/ ?>