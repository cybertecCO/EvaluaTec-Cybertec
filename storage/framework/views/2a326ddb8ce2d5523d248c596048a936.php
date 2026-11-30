<?php $__env->startSection('titulo', 'Vista previa de importación'); ?>

<?php $__env->startSection('contenido'); ?>
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-4">Vista previa de importación — <?php echo e($banco->nombre); ?></h1>

    <div class="grid grid-cols-3 gap-3 mb-6">
        <div class="bg-white rounded-lg border border-gray-100 p-4 text-center">
            <p class="text-2xl font-semibold text-cybertec-navy"><?php echo e($resumen['total']); ?></p>
            <p class="text-xs text-gray-500">Filas leídas</p>
        </div>
        <div class="bg-white rounded-lg border border-gray-100 p-4 text-center">
            <p class="text-2xl font-semibold text-green-600"><?php echo e($resumen['crear']); ?></p>
            <p class="text-xs text-gray-500">Se crearán</p>
        </div>
        <div class="bg-white rounded-lg border border-gray-100 p-4 text-center">
            <p class="text-2xl font-semibold text-red-600"><?php echo e($resumen['error']); ?></p>
            <p class="text-xs text-gray-500">Con errores (se omiten)</p>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden mb-6">
        <table class="w-full text-xs">
            <thead class="bg-gray-50 text-gray-500 text-left">
                <tr>
                    <th class="px-3 py-2">Fila</th>
                    <th class="px-3 py-2">Tipo</th>
                    <th class="px-3 py-2">Enunciado</th>
                    <th class="px-3 py-2">Opciones</th>
                    <th class="px-3 py-2">Acción</th>
                    <th class="px-3 py-2">Notas</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php $__currentLoopData = $filas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $fila): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td class="px-3 py-2 text-gray-500"><?php echo e($fila['fila']); ?></td>
                        <td class="px-3 py-2 text-gray-500"><?php echo e(str_replace('_', ' ', $fila['datos']['tipo'] ?? '—')); ?></td>
                        <td class="px-3 py-2"><?php echo e($fila['datos']['enunciado']); ?></td>
                        <td class="px-3 py-2 text-gray-500">
                            <ul class="list-disc pl-4">
                                <?php $__currentLoopData = $fila['datos']['opciones']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $opcion): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <li class="<?php echo e($opcion['es_correcta'] ? 'text-green-700 font-medium' : ''); ?>">
                                        <?php echo e($opcion['texto']); ?> <?php if($opcion['es_correcta']): ?> (correcta) <?php endif; ?>
                                    </li>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </ul>
                        </td>
                        <td class="px-3 py-2">
                            <span class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'px-2 py-0.5 rounded-full font-medium',
                                'bg-green-100 text-green-700' => $fila['accion'] === 'crear',
                                'bg-red-100 text-red-700' => $fila['accion'] === 'error',
                            ]); ?>">
                                <?php echo e(ucfirst($fila['accion'])); ?>

                            </span>
                        </td>
                        <td class="px-3 py-2 text-gray-500">
                            <?php $__currentLoopData = $fila['errores']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="text-red-600"><?php echo e($error); ?></div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            <?php $__currentLoopData = $fila['advertencias']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $advertencia): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="text-yellow-600"><?php echo e($advertencia); ?></div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>

    <form method="POST" action="<?php echo e(route('admin.bancos-preguntas.preguntas.importar.confirmar', $banco)); ?>">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="token" value="<?php echo e($token); ?>">
        <input type="hidden" name="extension" value="<?php echo e($extension); ?>">
        <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md"
            <?php if($resumen['crear'] === 0): ?> disabled <?php endif; ?>>
            Confirmar importación (<?php echo e($resumen['crear']); ?> pregunta<?php echo e($resumen['crear'] === 1 ? '' : 's'); ?>)
        </button>
        <a href="<?php echo e(route('admin.bancos-preguntas.preguntas.importar.formulario', $banco)); ?>" class="text-sm text-gray-500 ml-3">Cancelar y subir otro archivo</a>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/bancos-preguntas/importar_preguntas_preview.blade.php ENDPATH**/ ?>