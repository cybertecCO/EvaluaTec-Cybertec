<?php $__env->startSection('titulo', 'Capacitaciones'); ?>

<?php $__env->startSection('contenido'); ?>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">Capacitaciones</h1>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create', \App\Models\Capacitacion::class)): ?>
            <a href="<?php echo e(route('admin.capacitaciones.create')); ?>"
               class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                + Nueva capacitación
            </a>
        <?php endif; ?>
    </div>

    <?php if($areas->isNotEmpty() || $empresas->isNotEmpty()): ?>
        <form method="GET" class="mb-6 flex flex-wrap gap-3">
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

    <?php $__empty_1 = true; $__currentLoopData = $porArea; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $area => $items): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <div class="mb-6">
            <h2 class="text-sm font-semibold text-cybertec-navy mb-2">
                <?php echo e($area); ?> <span class="text-xs text-gray-400 font-normal">(<?php echo e($items->count()); ?>)</span>
            </h2>
            <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600 text-left">
                        <tr>
                            <th class="px-4 py-3">Nombre</th>
                            <?php if($empresas->isNotEmpty()): ?>
                                <th class="px-4 py-3">Empresa</th>
                            <?php endif; ?>
                            <th class="px-4 py-3">Categoría</th>
                            <th class="px-4 py-3">Vigencia</th>
                            <th class="px-4 py-3">Estado</th>
                            <th class="px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $capacitacion): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-12 aspect-video rounded bg-gray-100 flex items-center justify-center overflow-hidden shrink-0">
                                            <?php if($capacitacion->imagen_portada_path): ?>
                                                <img src="<?php echo e(route('capacitaciones.portada', $capacitacion)); ?>" alt="" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <span class="text-gray-300 text-xs">📚</span>
                                            <?php endif; ?>
                                        </div>
                                        <span><?php echo e($capacitacion->nombre); ?></span>
                                    </div>
                                </td>
                                <?php if($empresas->isNotEmpty()): ?>
                                    <td class="px-4 py-3 text-gray-500"><?php echo e($capacitacion->empresa->nombre); ?></td>
                                <?php endif; ?>
                                <td class="px-4 py-3 text-gray-500"><?php echo e($capacitacion->categoria ?? '—'); ?></td>
                                <td class="px-4 py-3 text-gray-500 text-xs">
                                    <?php echo e(optional($capacitacion->fecha_inicio)->format('d/m/Y') ?? 'Sin inicio'); ?>

                                    —
                                    <?php echo e(optional($capacitacion->fecha_fin)->format('d/m/Y') ?? 'Sin fin'); ?>

                                </td>
                                <td class="px-4 py-3">
                                    <span class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                        'px-2 py-1 rounded-full text-xs font-medium',
                                        'bg-gray-100 text-gray-600' => $capacitacion->estado === 'borrador',
                                        'bg-green-100 text-green-700' => $capacitacion->estado === 'publicada',
                                        'bg-yellow-100 text-yellow-700' => $capacitacion->estado === 'pausada',
                                        'bg-red-100 text-red-700' => in_array($capacitacion->estado, ['cerrada', 'archivada']),
                                    ]); ?>">
                                        <?php echo e(ucfirst($capacitacion->estado)); ?>

                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="<?php echo e(route('admin.capacitaciones.edit', $capacitacion)); ?>" class="text-cybertec-blue hover:underline">Ver / Editar</a>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 px-4 py-6 text-center text-gray-400">
            Sin capacitaciones todavía.
        </div>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/capacitaciones/index.blade.php ENDPATH**/ ?>