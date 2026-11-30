<?php $__env->startSection('titulo', 'Nueva evaluación'); ?>

<?php $__env->startSection('contenido'); ?>
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-6">Nueva evaluación</h1>

    <?php if($bancos->isEmpty()): ?>
        <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 text-sm rounded-md p-4">
            No hay bancos de preguntas activos todavía.
            <a href="<?php echo e(route('admin.bancos-preguntas.create')); ?>" class="underline">Crea uno primero</a>.
        </div>
    <?php else: ?>
        <form method="POST" action="<?php echo e(route('admin.evaluaciones.store')); ?>"
              class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
            <?php echo csrf_field(); ?>
            <?php echo $__env->make('admin.evaluaciones._form', ['capacitaciones' => $capacitaciones, 'bancos' => $bancos, 'empresas' => $empresas, 'areas' => $areas], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </form>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/evaluaciones/create.blade.php ENDPATH**/ ?>