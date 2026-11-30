<?php $__env->startSection('titulo', 'Áreas'); ?>

<?php $__env->startSection('contenido'); ?>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">Áreas</h1>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create', \App\Models\Area::class)): ?>
            <a href="<?php echo e(route('admin.areas.create')); ?>"
               class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                + Nueva área
            </a>
        <?php endif; ?>
    </div>

    <?php if($empresas->isNotEmpty()): ?>
        <form method="GET" class="mb-4">
            <select name="empresa_id" onchange="this.form.submit()"
                class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                <option value="">Todas las empresas</option>
                <?php $__currentLoopData = $empresas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $empresa): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($empresa->id); ?>" <?php if(request('empresa_id') == $empresa->id): echo 'selected'; endif; ?>>
                        <?php echo e($empresa->nombre); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </form>
    <?php endif; ?>

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-left">
                <tr>
                    <th class="px-4 py-3">Nombre</th>
                    <?php if($empresas->isNotEmpty()): ?>
                        <th class="px-4 py-3">Empresa</th>
                    <?php endif; ?>
                    <th class="px-4 py-3">Categoría</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php $__empty_1 = true; $__currentLoopData = $areas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $area): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td class="px-4 py-3"><?php echo e($area->nombre); ?></td>
                        <?php if($empresas->isNotEmpty()): ?>
                            <td class="px-4 py-3 text-gray-500"><?php echo e($area->empresa->nombre); ?></td>
                        <?php endif; ?>
                        <td class="px-4 py-3 text-gray-500"><?php echo e($area->categoria ?? '—'); ?></td>
                        <td class="px-4 py-3">
                            <span class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'px-2 py-1 rounded-full text-xs font-medium',
                                'bg-green-100 text-green-700' => $area->estado === 'activa',
                                'bg-gray-100 text-gray-600' => $area->estado === 'inactiva',
                            ]); ?>">
                                <?php echo e(ucfirst($area->estado)); ?>

                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-3">
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('update', $area)): ?>
                                <a href="<?php echo e(route('admin.areas.edit', $area)); ?>" class="text-cybertec-blue hover:underline">Editar</a>
                                <form action="<?php echo e(route('admin.areas.alternar-estado', $area)); ?>" method="POST" class="inline">
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('PATCH'); ?>
                                    <button type="submit" class="text-cybertec-blue hover:underline">
                                        <?php echo e($area->estado === 'activa' ? 'Desactivar' : 'Activar'); ?>

                                    </button>
                                </form>
                            <?php endif; ?>
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('delete', $area)): ?>
                                <form action="<?php echo e(route('admin.areas.destroy', $area)); ?>" method="POST" class="inline">
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('DELETE'); ?>
                                    <button type="submit" class="text-red-600 hover:underline"
                                        onclick="return confirm('¿Eliminar el área \'<?php echo e($area->nombre); ?>\'? Los participantes, capacitaciones y evaluaciones que la tenían asignada quedarán sin área (no se elimina nada más).')">
                                        Eliminar
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-gray-400">Sin áreas registradas todavía.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        <?php echo e($areas->links()); ?>

    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/areas/index.blade.php ENDPATH**/ ?>