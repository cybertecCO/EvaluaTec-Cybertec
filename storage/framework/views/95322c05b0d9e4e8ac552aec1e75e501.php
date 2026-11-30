<?php $__env->startSection('titulo', 'Editar plantilla de diploma'); ?>

<?php $__env->startSection('contenido'); ?>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy"><?php echo e($plantilla->nombre); ?></h1>

        <?php if($plantilla->empresa_id): ?>
            <?php if($plantilla->empresa?->plantilla_diploma_default_id === $plantilla->id): ?>
                <span class="px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-700">Predeterminada de tu empresa</span>
            <?php elseif($puedeEditar): ?>
                <form method="POST" action="<?php echo e(route('admin.plantillas-diploma.predeterminada', $plantilla)); ?>">
                    <?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?>
                    <button type="submit" class="text-xs text-cybertec-blue hover:underline">Usar como predeterminada de mi empresa</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <form method="POST" action="<?php echo e(route('admin.plantillas-diploma.update', $plantilla)); ?>" enctype="multipart/form-data"
          class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
        <?php echo csrf_field(); ?>
        <?php echo method_field('PUT'); ?>
        <?php echo $__env->make('admin.plantillas-diploma._form', ['plantilla' => $plantilla], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/plantillas-diploma/edit.blade.php ENDPATH**/ ?>