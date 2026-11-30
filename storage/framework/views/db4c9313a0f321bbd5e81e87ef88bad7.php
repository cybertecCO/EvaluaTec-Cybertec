<?php $__env->startSection('titulo', 'Mis capacitaciones'); ?>

<?php $__env->startSection('contenido'); ?>
    <h1 class="text-lg font-semibold text-cybertec-acento mb-4">Mis capacitaciones</h1>

    <?php if($porArea->isEmpty()): ?>
        <p class="text-sm text-gray-400 text-center py-10">
            <?php if($tieneAreas): ?>
                No tienes capacitaciones asignadas por ahora.
            <?php else: ?>
                Tu cuenta no tiene ningún área asignada, así que todavía no puedes ver capacitaciones. Contacta a tu administrador.
            <?php endif; ?>
        </p>
    <?php else: ?>
        <?php $__currentLoopData = $porArea; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $nombreArea => $capacitaciones): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="mb-6">
                <h2 class="text-sm font-semibold text-cybertec-navy mb-2">
                    <?php echo e($nombreArea); ?> <span class="text-xs text-gray-400 font-normal">(<?php echo e($capacitaciones->count()); ?>)</span>
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <?php $__currentLoopData = $capacitaciones; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $capacitacion): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <a href="<?php echo e(route('participante.capacitaciones.show', $capacitacion)); ?>"
                           class="block bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden hover:border-cybertec-acento transition">
                            <div class="aspect-video bg-gray-100 flex items-center justify-center">
                                <?php if($capacitacion->imagen_portada_path): ?>
                                    <img src="<?php echo e(route('capacitaciones.portada', $capacitacion)); ?>" alt="<?php echo e($capacitacion->nombre); ?>"
                                         class="w-full h-full object-cover">
                                <?php else: ?>
                                    <span class="text-3xl text-gray-300">📚</span>
                                <?php endif; ?>
                            </div>
                            <div class="p-4">
                                <p class="text-sm font-medium"><?php echo e($capacitacion->nombre); ?></p>
                                <p class="text-xs text-gray-500"><?php echo e($capacitacion->categoria ?? 'General'); ?></p>
                            </div>
                        </a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.participante', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/participante/capacitaciones/index.blade.php ENDPATH**/ ?>