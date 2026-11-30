<?php $__env->startSection('titulo', 'Editar participante'); ?>

<?php $__env->startSection('contenido'); ?>
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-6">Editar: <?php echo e($participante->nombre_completo); ?></h1>

    <form method="POST" action="<?php echo e(route('admin.participantes.update', $participante)); ?>" class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
        <?php echo csrf_field(); ?>
        <?php echo method_field('PUT'); ?>
        <?php echo $__env->make('admin.participantes._form', ['participante' => $participante, 'empresas' => $empresas, 'areas' => $areas], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </form>

    <?php if($participante->historial->isNotEmpty()): ?>
        <div class="mt-8">
            <h2 class="text-sm font-semibold text-gray-600 mb-2">Historial de cambios</h2>
            <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden">
                <table class="w-full text-xs">
                    <thead class="bg-gray-50 text-gray-500 text-left">
                        <tr>
                            <th class="px-3 py-2">Fecha</th>
                            <th class="px-3 py-2">Campo</th>
                            <th class="px-3 py-2">Antes</th>
                            <th class="px-3 py-2">Después</th>
                            <th class="px-3 py-2">Origen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php $__currentLoopData = $participante->historial; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cambio): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td class="px-3 py-2 text-gray-500"><?php echo e($cambio->created_at->format('d/m/Y H:i')); ?></td>
                                <td class="px-3 py-2"><?php echo e($cambio->campo); ?></td>
                                <td class="px-3 py-2 text-gray-500"><?php echo e($cambio->valor_anterior); ?></td>
                                <td class="px-3 py-2"><?php echo e($cambio->valor_nuevo); ?></td>
                                <td class="px-3 py-2 text-gray-500"><?php echo e($cambio->origen); ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/participantes/edit.blade.php ENDPATH**/ ?>