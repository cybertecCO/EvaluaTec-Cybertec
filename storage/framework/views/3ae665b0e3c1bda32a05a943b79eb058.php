<?php $__env->startSection('titulo', 'Informes'); ?>

<?php $__env->startSection('contenido'); ?>
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-6">Informes</h1>

    <form method="GET" action="<?php echo e(route('admin.informes.index')); ?>"
          class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-6 grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-6 gap-3 items-end">
        <?php if($empresas->isNotEmpty()): ?>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Empresa</label>
                <select name="empresa_id" class="w-full rounded-md border-gray-300 text-sm">
                    <option value="">Todas</option>
                    <?php $__currentLoopData = $empresas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $empresa): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($empresa->id); ?>" <?php if(request('empresa_id') == $empresa->id): echo 'selected'; endif; ?>><?php echo e($empresa->nombre); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
        <?php endif; ?>

        <?php if($areas->isNotEmpty()): ?>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Área</label>
                <select name="area_id" class="w-full rounded-md border-gray-300 text-sm">
                    <option value="">Todas</option>
                    <?php $__currentLoopData = $areas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $area): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($area->id); ?>" <?php if(request('area_id') == $area->id): echo 'selected'; endif; ?>><?php echo e($area->nombre); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
        <?php endif; ?>

        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Evaluación</label>
            <select name="evaluacion_id" class="w-full rounded-md border-gray-300 text-sm">
                <option value="">Todas</option>
                <?php $__currentLoopData = $evaluaciones; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $evaluacion): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($evaluacion->id); ?>" <?php if(request('evaluacion_id') == $evaluacion->id): echo 'selected'; endif; ?>><?php echo e($evaluacion->nombre); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>

        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Capacitación</label>
            <select name="capacitacion_id" class="w-full rounded-md border-gray-300 text-sm">
                <option value="">Todas</option>
                <?php $__currentLoopData = $capacitaciones; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $capacitacion): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($capacitacion->id); ?>" <?php if(request('capacitacion_id') == $capacitacion->id): echo 'selected'; endif; ?>><?php echo e($capacitacion->nombre); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>

        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Estado</label>
            <select name="aprobado" class="w-full rounded-md border-gray-300 text-sm">
                <option value="">Todos</option>
                <option value="1" <?php if(request('aprobado') === '1'): echo 'selected'; endif; ?>>Aprobados</option>
                <option value="0" <?php if(request('aprobado') === '0'): echo 'selected'; endif; ?>>No aprobados</option>
            </select>
        </div>

        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Desde</label>
            <input type="date" name="fecha_desde" value="<?php echo e(request('fecha_desde')); ?>" class="w-full rounded-md border-gray-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Hasta</label>
            <input type="date" name="fecha_hasta" value="<?php echo e(request('fecha_hasta')); ?>" class="w-full rounded-md border-gray-300 text-sm">
        </div>

        <div class="sm:col-span-3 lg:col-span-6 flex flex-wrap gap-2">
            <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                Filtrar
            </button>
            <a href="<?php echo e(route('admin.informes.index')); ?>" class="text-sm text-gray-500 px-2 py-2">Limpiar</a>

            <div class="ml-auto flex flex-wrap gap-2">
                <a href="<?php echo e(route('admin.informes.exportar.excel', request()->query())); ?>"
                    class="border border-gray-300 hover:border-cybertec-blue text-sm px-4 py-2 rounded-md">Exportar Excel</a>
                <a href="<?php echo e(route('admin.informes.exportar.csv', request()->query())); ?>"
                    class="border border-gray-300 hover:border-cybertec-blue text-sm px-4 py-2 rounded-md">Exportar CSV</a>
                <a href="<?php echo e(route('admin.informes.exportar.pdf', request()->query())); ?>"
                    class="border border-gray-300 hover:border-cybertec-blue text-sm px-4 py-2 rounded-md">Exportar PDF</a>
                <a href="<?php echo e(route('admin.informes.exportar.diplomas', request()->query())); ?>"
                    class="border border-gray-300 hover:border-cybertec-blue text-sm px-4 py-2 rounded-md">ZIP de diplomas</a>
            </div>
        </div>
    </form>

    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-6">
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 text-center">
            <p class="text-2xl font-bold text-cybertec-navy"><?php echo e($indicadores['total']); ?></p>
            <p class="text-xs text-gray-500">Intentos entregados</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 text-center">
            <p class="text-2xl font-bold text-green-600"><?php echo e($indicadores['aprobados']); ?></p>
            <p class="text-xs text-gray-500">Aprobados</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 text-center">
            <p class="text-2xl font-bold text-red-600"><?php echo e($indicadores['no_aprobados']); ?></p>
            <p class="text-xs text-gray-500">No aprobados</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 text-center">
            <p class="text-2xl font-bold text-cybertec-blue"><?php echo e($indicadores['porcentaje_promedio']); ?>%</p>
            <p class="text-xs text-gray-500">Puntaje promedio</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 text-center">
            <p class="text-2xl font-bold text-cybertec-navy"><?php echo e($indicadores['participantes_unicos']); ?></p>
            <p class="text-xs text-gray-500">Participantes únicos</p>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-left">
                <tr>
                    <th class="px-4 py-3">Participante</th>
                    <th class="px-4 py-3">Empresa</th>
                    <th class="px-4 py-3">Evaluación</th>
                    <th class="px-4 py-3">Intento</th>
                    <th class="px-4 py-3">%</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3">Entregado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php $__empty_1 = true; $__currentLoopData = $resultados; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $resultado): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php ($intento = $resultado->intento); ?>
                    <tr>
                        <td class="px-4 py-3"><?php echo e($intento->participante->nombre_completo); ?></td>
                        <td class="px-4 py-3 text-gray-500"><?php echo e($intento->empresaEnMomento->nombre); ?></td>
                        <td class="px-4 py-3 text-gray-500"><?php echo e($intento->evaluacion->nombre); ?></td>
                        <td class="px-4 py-3 text-gray-500">#<?php echo e($intento->numero_intento); ?></td>
                        <td class="px-4 py-3"><?php echo e(rtrim(rtrim(number_format((float) $resultado->porcentaje, 2), '0'), '.')); ?>%</td>
                        <td class="px-4 py-3">
                            <span class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'px-2 py-1 rounded-full text-xs font-medium',
                                'bg-green-100 text-green-700' => $resultado->aprobado,
                                'bg-red-100 text-red-700' => ! $resultado->aprobado,
                            ]); ?>">
                                <?php echo e($resultado->aprobado ? 'Aprobado' : 'No aprobado'); ?>

                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-500 text-xs"><?php echo e(optional($intento->entregado_at)->format('d/m/Y H:i')); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-gray-400">Sin resultados para estos filtros.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        <?php echo e($resultados->links()); ?>

    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/informes/index.blade.php ENDPATH**/ ?>