<?php $__env->startSection('titulo', 'Evaluaciones'); ?>

<?php $__env->startSection('contenido'); ?>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">Evaluaciones</h1>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create', \App\Models\Evaluacion::class)): ?>
            <a href="<?php echo e(route('admin.evaluaciones.create')); ?>"
               class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                + Nueva evaluación
            </a>
        <?php endif; ?>
    </div>

    <?php if($areas->isNotEmpty() || $empresas->isNotEmpty()): ?>
        <form method="GET" class="mb-4 flex flex-wrap gap-3">
            <?php if($empresas->isNotEmpty()): ?>
                <select name="empresa_id" onchange="this.form.submit()"
                    class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                    <option value="">Todas las empresas</option>
                    <?php $__currentLoopData = $empresas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $empresa): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($empresa->id); ?>" <?php if(request('empresa_id') == $empresa->id): echo 'selected'; endif; ?>>
                            <?php echo e($empresa->nombre); ?>

                        </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            <?php endif; ?>
            <?php if($areas->isNotEmpty()): ?>
                <select name="area_id" onchange="this.form.submit()"
                    class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                    <option value="">Todas las áreas</option>
                    <?php $__currentLoopData = $areas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $area): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($area->id); ?>" <?php if(request('area_id') == $area->id): echo 'selected'; endif; ?>>
                            <?php echo e($area->nombre); ?>

                        </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            <?php endif; ?>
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
                    <th class="px-4 py-3">Banco</th>
                    <th class="px-4 py-3">% aprobación</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php $__empty_1 = true; $__currentLoopData = $evaluaciones; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $evaluacion): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td class="px-4 py-3"><?php echo e($evaluacion->nombre); ?></td>
                        <?php if($empresas->isNotEmpty()): ?>
                            <td class="px-4 py-3 text-gray-500"><?php echo e($evaluacion->empresa->nombre); ?></td>
                        <?php endif; ?>
                        <td class="px-4 py-3 text-gray-500"><?php echo e($evaluacion->banco?->nombre); ?></td>
                        <td class="px-4 py-3 text-gray-500"><?php echo e($evaluacion->porcentaje_aprobacion); ?>%</td>
                        <td class="px-4 py-3">
                            <span class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'px-2 py-1 rounded-full text-xs font-medium',
                                'bg-gray-100 text-gray-600' => $evaluacion->estado === 'borrador',
                                'bg-green-100 text-green-700' => $evaluacion->estado === 'publicada',
                                'bg-yellow-100 text-yellow-700' => $evaluacion->estado === 'pausada',
                                'bg-red-100 text-red-700' => in_array($evaluacion->estado, ['cerrada', 'archivada']),
                            ]); ?>">
                                <?php echo e(ucfirst($evaluacion->estado)); ?>

                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="<?php echo e(route('admin.evaluaciones.edit', $evaluacion)); ?>" class="text-cybertec-blue hover:underline">Ver / Editar</a>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-gray-400">Sin evaluaciones todavía.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        <?php echo e($evaluaciones->links()); ?>

    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/evaluaciones/index.blade.php ENDPATH**/ ?>