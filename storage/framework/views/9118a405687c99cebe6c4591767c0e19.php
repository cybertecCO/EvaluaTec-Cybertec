<?php $__env->startSection('titulo', $soloLectura ? 'Ver empresa' : 'Editar empresa'); ?>

<?php $__env->startSection('contenido'); ?>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">
            <?php echo e($soloLectura ? 'Empresa' : 'Editar empresa'); ?>: <?php echo e($empresa->nombre); ?>

        </h1>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('gestionarCorreo', $empresa)): ?>
            <a href="<?php echo e(route('admin.empresas.correo.edit', $empresa)); ?>"
               class="border border-cybertec-navy text-cybertec-navy text-sm px-4 py-2 rounded-md hover:bg-gray-50">
                Configurar correo
            </a>
        <?php endif; ?>
    </div>

    <form method="POST" action="<?php echo e(route('admin.empresas.update', $empresa)); ?>" class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
        <?php echo csrf_field(); ?>
        <?php if (! ($soloLectura)): ?>
            <?php echo method_field('PUT'); ?>
        <?php endif; ?>
        <?php echo $__env->make('admin.empresas._form', ['empresa' => $empresa, 'soloLectura' => $soloLectura], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/empresas/edit.blade.php ENDPATH**/ ?>