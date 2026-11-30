<?php $__env->startSection('titulo', 'Usuarios administrativos'); ?>

<?php $__env->startSection('contenido'); ?>
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-cybertec-navy">Usuarios administrativos</h1>
            <p class="text-sm text-gray-500">Perfiles: Super Admin, Administrador (de una empresa) y Usuario avanzado (solo lectura).</p>
        </div>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create', \App\Models\Administrador::class)): ?>
            <a href="<?php echo e(route('admin.administradores.create')); ?>"
               class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                + Nuevo usuario
            </a>
        <?php endif; ?>
    </div>

    <?php if($empresas->isNotEmpty()): ?>
        <form method="GET" class="flex flex-wrap items-end gap-3 mb-4">
            <div>
                <label class="block text-xs text-gray-500 mb-1">Empresa</label>
                <select name="empresa_id" class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                    <option value="">Todas</option>
                    <?php $__currentLoopData = $empresas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $empresa): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($empresa->id); ?>" <?php if(request('empresa_id') == $empresa->id): echo 'selected'; endif; ?>><?php echo e($empresa->nombre); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <button type="submit" class="text-sm bg-gray-100 hover:bg-gray-200 px-4 py-2 rounded-md">Filtrar</button>
        </form>
    <?php endif; ?>

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-left">
                <tr>
                    <th class="px-4 py-3">Nombre</th>
                    <th class="px-4 py-3">Correo</th>
                    <th class="px-4 py-3">Perfil</th>
                    <th class="px-4 py-3">Empresa</th>
                    <th class="px-4 py-3">Área</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php $__empty_1 = true; $__currentLoopData = $usuarios; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $usuario): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td class="px-4 py-3"><?php echo e($usuario->nombre); ?></td>
                        <td class="px-4 py-3 text-gray-500"><?php echo e($usuario->email); ?></td>
                        <td class="px-4 py-3">
                            <span class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'px-2 py-1 rounded-full text-xs font-medium',
                                'bg-cybertec-navy/10 text-cybertec-navy' => $usuario->esGeneral(),
                                'bg-cybertec-blue/10 text-cybertec-blue' => $usuario->esDeEmpresa(),
                                'bg-gray-100 text-gray-600' => $usuario->esSupervisor(),
                            ]); ?>">
                                <?php echo e($usuario->rolVisible()); ?>

                            </span>
                        </td>
                        <td class="px-4 py-3"><?php echo e($usuario->empresa->nombre ?? '—'); ?></td>
                        <td class="px-4 py-3 text-gray-500">
                            <?php echo e($usuario->esSupervisor() ? ($usuario->area->nombre ?? 'Todas') : '—'); ?>

                        </td>
                        <td class="px-4 py-3">
                            <span class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'px-2 py-1 rounded-full text-xs font-medium',
                                'bg-green-100 text-green-700' => $usuario->estado === 'activo',
                                'bg-gray-100 text-gray-600' => $usuario->estado === 'inactivo',
                            ]); ?>">
                                <?php echo e(ucfirst($usuario->estado)); ?>

                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-3">
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('update', $usuario)): ?>
                                <a href="<?php echo e(route('admin.administradores.edit', $usuario)); ?>" class="text-cybertec-blue hover:underline">Editar</a>
                                <?php if($usuario->id !== auth()->id()): ?>
                                    <form action="<?php echo e(route('admin.administradores.alternar-estado', $usuario)); ?>" method="POST" class="inline">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('PATCH'); ?>
                                        <button type="submit" class="text-gray-500 hover:underline">
                                            <?php echo e($usuario->estado === 'activo' ? 'Desactivar' : 'Activar'); ?>

                                        </button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-gray-400">Sin usuarios registrados todavía.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        <?php echo e($usuarios->links()); ?>

    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/administradores/index.blade.php ENDPATH**/ ?>