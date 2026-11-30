<?php $__env->startSection('titulo', 'Empresas'); ?>

<?php $__env->startSection('contenido'); ?>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">Empresas</h1>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create', \App\Models\Empresa::class)): ?>
            <a href="<?php echo e(route('admin.empresas.create')); ?>"
               class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                + Nueva empresa
            </a>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-left">
                <tr>
                    <th class="px-4 py-3">Nombre</th>
                    <th class="px-4 py-3">NIT</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php $__empty_1 = true; $__currentLoopData = $empresas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $empresa): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td class="px-4 py-3"><?php echo e($empresa->nombre); ?></td>
                        <td class="px-4 py-3 text-gray-500"><?php echo e($empresa->nit); ?></td>
                        <td class="px-4 py-3">
                            <span class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'px-2 py-1 rounded-full text-xs font-medium',
                                'bg-green-100 text-green-700' => $empresa->estado === 'activa',
                                'bg-gray-100 text-gray-600' => $empresa->estado === 'inactiva',
                                'bg-yellow-100 text-yellow-700' => $empresa->estado === 'archivada',
                            ]); ?>">
                                <?php echo e(ucfirst($empresa->estado)); ?>

                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-3">
                            <a href="<?php echo e(route('admin.empresas.show', $empresa)); ?>" class="text-cybertec-blue hover:underline">Ver</a>
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('update', $empresa)): ?>
                                <a href="<?php echo e(route('admin.empresas.edit', $empresa)); ?>" class="text-cybertec-blue hover:underline">Editar</a>
                            <?php endif; ?>
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('gestionarCorreo', $empresa)): ?>
                                <a href="<?php echo e(route('admin.empresas.correo.edit', $empresa)); ?>" class="text-cybertec-blue hover:underline">Correo</a>
                            <?php endif; ?>
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('archivar', $empresa)): ?>
                                <?php if($empresa->estado !== 'archivada'): ?>
                                    <form action="<?php echo e(route('admin.empresas.archivar', $empresa)); ?>" method="POST" class="inline">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('PATCH'); ?>
                                        <button type="submit" class="text-red-600 hover:underline"
                                            onclick="return confirm('¿Archivar esta empresa? No se elimina, solo queda archivada.')">
                                            Archivar
                                        </button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('delete', $empresa)): ?>
                                <form action="<?php echo e(route('admin.empresas.destroy', $empresa)); ?>" method="POST" class="inline">
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('DELETE'); ?>
                                    <button type="submit" class="text-red-600 hover:underline"
                                        onclick="return confirm('¿Eliminar la empresa \'<?php echo e($empresa->nombre); ?>\' definitivamente? Solo es posible porque todavía no tiene participantes ni usuarios administrativos.')">
                                        Eliminar
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="4" class="px-4 py-6 text-center text-gray-400">Sin empresas registradas todavía.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        <?php echo e($empresas->links()); ?>

    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/empresas/index.blade.php ENDPATH**/ ?>