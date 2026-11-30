<?php $__env->startSection('titulo', 'Participantes'); ?>

<?php $__env->startSection('contenido'); ?>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">Participantes</h1>
        <div class="space-x-2">
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('importar', \App\Models\Participante::class)): ?>
                <a href="<?php echo e(route('admin.participantes.importar.formulario')); ?>"
                   class="border border-cybertec-navy text-cybertec-navy text-sm px-4 py-2 rounded-md hover:bg-gray-50">
                    Importar
                </a>
            <?php endif; ?>
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create', \App\Models\Participante::class)): ?>
                <a href="<?php echo e(route('admin.participantes.create')); ?>"
                   class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                    + Nuevo participante
                </a>
            <?php endif; ?>
        </div>
    </div>

    <form method="GET" class="flex flex-wrap items-end gap-3 mb-4">
        <div>
            <label class="block text-xs text-gray-500 mb-1">Buscar</label>
            <input type="text" name="buscar" value="<?php echo e(request('buscar')); ?>" placeholder="Nombre, documento o correo"
                class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
        </div>
        <?php if($empresas->isNotEmpty()): ?>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Empresa</label>
                <select name="empresa_id" class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                    <option value="">Todas</option>
                    <?php $__currentLoopData = $empresas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $empresa): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($empresa->id); ?>" <?php if(request('empresa_id') == $empresa->id): echo 'selected'; endif; ?>><?php echo e($empresa->nombre); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
        <?php endif; ?>
        <button type="submit" class="text-sm bg-gray-100 hover:bg-gray-200 px-4 py-2 rounded-md">Filtrar</button>
    </form>

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-left">
                <tr>
                    <th class="px-4 py-3">Nombre</th>
                    <th class="px-4 py-3">Documento</th>
                    <th class="px-4 py-3">Empresa</th>
                    <th class="px-4 py-3">Áreas</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php $__empty_1 = true; $__currentLoopData = $participantes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $participante): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td class="px-4 py-3"><?php echo e($participante->nombre_completo); ?></td>
                        <td class="px-4 py-3 text-gray-500"><?php echo e($participante->tipo_documento); ?> <?php echo e($participante->numero_documento); ?></td>
                        <td class="px-4 py-3"><?php echo e($participante->empresa->nombre); ?></td>
                        <td class="px-4 py-3 text-gray-500">
                            <?php echo e($participante->areas->pluck('nombre')->implode(', ') ?: '—'); ?>

                        </td>
                        <td class="px-4 py-3">
                            <span class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'px-2 py-1 rounded-full text-xs font-medium',
                                'bg-green-100 text-green-700' => $participante->estado === 'activo',
                                'bg-gray-100 text-gray-600' => $participante->estado === 'inactivo',
                            ]); ?>">
                                <?php echo e(ucfirst($participante->estado)); ?>

                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-3">
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('update', $participante)): ?>
                                <a href="<?php echo e(route('admin.participantes.edit', $participante)); ?>" class="text-cybertec-blue hover:underline">Editar</a>
                                <form action="<?php echo e(route('admin.participantes.alternar-estado', $participante)); ?>" method="POST" class="inline">
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('PATCH'); ?>
                                    <button type="submit" class="text-gray-500 hover:underline">
                                        <?php echo e($participante->estado === 'activo' ? 'Desactivar' : 'Activar'); ?>

                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="text-gray-300 text-xs">Solo lectura</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-gray-400">Sin participantes registrados todavía.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        <?php echo e($participantes->links()); ?>

    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/participantes/index.blade.php ENDPATH**/ ?>