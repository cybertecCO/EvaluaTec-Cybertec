<?php $__env->startSection('titulo', 'Plantillas de diploma'); ?>

<?php $__env->startSection('contenido'); ?>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">Plantillas de diploma</h1>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create', \App\Models\PlantillaDiploma::class)): ?>
            <a href="<?php echo e(route('admin.plantillas-diploma.create')); ?>"
               class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                + Nueva plantilla
            </a>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-left">
                <tr>
                    <th class="px-4 py-3">Nombre</th>
                    <th class="px-4 py-3">Ámbito</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php $__empty_1 = true; $__currentLoopData = $plantillas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $plantilla): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td class="px-4 py-3"><?php echo e($plantilla->nombre); ?></td>
                        <td class="px-4 py-3 text-gray-500">
                            <?php echo e($plantilla->empresa?->nombre ?? 'Global (Cybertec)'); ?>

                            <?php if($plantilla->empresa_id && $plantilla->empresa?->plantilla_diploma_default_id === $plantilla->id): ?>
                                <span class="ml-1 px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700">Predeterminada</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <span class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'px-2 py-1 rounded-full text-xs font-medium',
                                'bg-green-100 text-green-700' => $plantilla->activa,
                                'bg-gray-100 text-gray-600' => ! $plantilla->activa,
                            ]); ?>">
                                <?php echo e($plantilla->activa ? 'Activa' : 'Inactiva'); ?>

                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="<?php echo e(route('admin.plantillas-diploma.edit', $plantilla)); ?>" class="text-cybertec-blue hover:underline">Editar</a>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="4" class="px-4 py-6 text-center text-gray-400">Sin plantillas todavía.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        <?php echo e($plantillas->links()); ?>

    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/plantillas-diploma/index.blade.php ENDPATH**/ ?>