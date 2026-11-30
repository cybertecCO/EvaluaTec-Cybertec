<?php $__env->startSection('titulo', 'Bancos de preguntas'); ?>

<?php $__env->startSection('contenido'); ?>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">Bancos de preguntas</h1>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create', \App\Models\BancoPreguntas::class)): ?>
            <a href="<?php echo e(route('admin.bancos-preguntas.create')); ?>"
               class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                + Nuevo banco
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
                    <th class="px-4 py-3">Capacitación</th>
                    <th class="px-4 py-3">Preguntas</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php $__empty_1 = true; $__currentLoopData = $bancos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $banco): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td class="px-4 py-3"><?php echo e($banco->nombre); ?></td>
                        <?php if($empresas->isNotEmpty()): ?>
                            <td class="px-4 py-3 text-gray-500"><?php echo e($banco->empresa->nombre); ?></td>
                        <?php endif; ?>
                        <td class="px-4 py-3 text-gray-500"><?php echo e($banco->capacitacion?->nombre ?? '—'); ?></td>
                        <td class="px-4 py-3 text-gray-500"><?php echo e($banco->preguntas_count); ?></td>
                        <td class="px-4 py-3">
                            <span class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'px-2 py-1 rounded-full text-xs font-medium',
                                'bg-green-100 text-green-700' => $banco->estado === 'activo',
                                'bg-gray-100 text-gray-600' => $banco->estado === 'archivado',
                            ]); ?>">
                                <?php echo e(ucfirst($banco->estado)); ?>

                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="<?php echo e(route('admin.bancos-preguntas.edit', $banco)); ?>" class="text-cybertec-blue hover:underline">Ver / Editar</a>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-gray-400">Sin bancos de preguntas todavía.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        <?php echo e($bancos->links()); ?>

    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/bancos-preguntas/index.blade.php ENDPATH**/ ?>