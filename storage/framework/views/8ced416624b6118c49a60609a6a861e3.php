<?php $__env->startSection('titulo', 'Editar usuario administrativo'); ?>

<?php $__env->startSection('contenido'); ?>
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-6">Editar: <?php echo e($usuario->nombre); ?></h1>

    <form method="POST" action="<?php echo e(route('admin.administradores.update', $usuario)); ?>" class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
        <?php echo csrf_field(); ?>
        <?php echo method_field('PUT'); ?>
        <?php echo $__env->make('admin.administradores._form', ['usuario' => $usuario, 'roles' => $roles, 'empresas' => $empresas, 'areas' => $areas], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/administradores/edit.blade.php ENDPATH**/ ?>