<?php ($evaluacion = $evaluacion ?? null); ?>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium text-gray-700 mb-1">Nombre</label>
        <input type="text" name="nombre" value="<?php echo e(old('nombre', $evaluacion?->nombre)); ?>" required
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>

    <?php if(isset($empresas) && $empresas->isNotEmpty()): ?>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Empresa</label>
            <select name="empresa_id" required class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
                <option value="">Seleccione una empresa</option>
                <?php $__currentLoopData = $empresas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $empresa): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($empresa->id); ?>" <?php if((int) old('empresa_id', $evaluacion?->empresa_id) === $empresa->id): echo 'selected'; endif; ?>>
                        <?php echo e($empresa->nombre); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
    <?php endif; ?>

    <?php if(isset($areas) && $areas->isNotEmpty()): ?>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Área (opcional)</label>
            <select name="area_id" class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
                <option value="">Toda la empresa</option>
                <?php $__currentLoopData = $areas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $area): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($area->id); ?>" <?php if((int) old('area_id', $evaluacion?->area_id) === $area->id): echo 'selected'; endif; ?>>
                        <?php echo e($area->nombre); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
    <?php endif; ?>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Capacitación relacionada (opcional)</label>
        <select name="capacitacion_id" class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
            <option value="">— Ninguna —</option>
            <?php $__currentLoopData = $capacitaciones; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $capacitacion): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($capacitacion->id); ?>" <?php if(old('capacitacion_id', $evaluacion?->capacitacion_id) == $capacitacion->id): echo 'selected'; endif; ?>>
                    <?php echo e($capacitacion->nombre); ?><?php echo e($capacitacion->relationLoaded('empresa') ? " — {$capacitacion->empresa->nombre}" : ''); ?>

                </option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Banco de preguntas</label>
        <select name="banco_id" required <?php echo e($evaluacion ? 'disabled' : ''); ?>

            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
            <?php $__currentLoopData = $bancos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $banco): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($banco->id); ?>" <?php if(old('banco_id', $evaluacion?->banco_id) == $banco->id): echo 'selected'; endif; ?>>
                    <?php echo e($banco->nombre); ?><?php echo e($banco->relationLoaded('empresa') ? " — {$banco->empresa->nombre}" : ''); ?>

                    (<?php echo e($banco->preguntas_activas_count ?? 0); ?> preguntas activas)
                </option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <?php if($evaluacion): ?>
            <input type="hidden" name="banco_id" value="<?php echo e($evaluacion->banco_id); ?>">
            <p class="text-xs text-gray-400 mt-1">El banco no se puede cambiar una vez creada la evaluación.</p>
        <?php endif; ?>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Categoría</label>
        <input type="text" name="categoria" value="<?php echo e(old('categoria', $evaluacion?->categoria)); ?>"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Preguntas mostradas por intento</label>
        <input type="number" name="numero_preguntas_mostradas" min="1" required
            value="<?php echo e(old('numero_preguntas_mostradas', $evaluacion?->numero_preguntas_mostradas)); ?>"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">% de aprobación</label>
        <input type="number" name="porcentaje_aprobacion" min="1" max="100" required
            value="<?php echo e(old('porcentaje_aprobacion', $evaluacion?->porcentaje_aprobacion ?? 80)); ?>"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Intentos máximos</label>
        <input type="number" name="intentos_maximos" min="1" required
            value="<?php echo e(old('intentos_maximos', $evaluacion?->intentos_maximos ?? 1)); ?>"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Tiempo límite (minutos, opcional)</label>
        <input type="number" name="tiempo_limite_minutos" min="1"
            value="<?php echo e(old('tiempo_limite_minutos', $evaluacion?->tiempo_limite_minutos)); ?>"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Fecha de inicio</label>
        <input type="date" name="fecha_inicio" value="<?php echo e(old('fecha_inicio', optional($evaluacion?->fecha_inicio)->format('Y-m-d'))); ?>"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Fecha de fin</label>
        <input type="date" name="fecha_fin" value="<?php echo e(old('fecha_fin', optional($evaluacion?->fecha_fin)->format('Y-m-d'))); ?>"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>

    <div class="sm:col-span-2">
        <label class="block text-sm font-medium text-gray-700 mb-1">Descripción</label>
        <textarea name="descripcion" rows="2" class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm"><?php echo e(old('descripcion', $evaluacion?->descripcion)); ?></textarea>
    </div>

    <div class="sm:col-span-2 grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm">
        <label class="flex items-center gap-2">
            <input type="checkbox" name="orden_preguntas_aleatorio" value="1" class="rounded border-gray-300"
                <?php if(old('orden_preguntas_aleatorio', $evaluacion?->orden_preguntas_aleatorio ?? true)): echo 'checked'; endif; ?>>
            Preguntas en orden aleatorio
        </label>
        <label class="flex items-center gap-2">
            <input type="checkbox" name="orden_opciones_aleatorio" value="1" class="rounded border-gray-300"
                <?php if(old('orden_opciones_aleatorio', $evaluacion?->orden_opciones_aleatorio ?? true)): echo 'checked'; endif; ?>>
            Opciones en orden aleatorio
        </label>
        <label class="flex items-center gap-2">
            <input type="checkbox" name="permite_regresar" value="1" class="rounded border-gray-300"
                <?php if(old('permite_regresar', $evaluacion?->permite_regresar ?? false)): echo 'checked'; endif; ?>>
            Permite regresar a preguntas anteriores
        </label>
        <label class="flex items-center gap-2">
            <input type="checkbox" name="mostrar_puntaje" value="1" class="rounded border-gray-300"
                <?php if(old('mostrar_puntaje', $evaluacion?->mostrar_puntaje ?? true)): echo 'checked'; endif; ?>>
            Muestra puntaje al finalizar
        </label>
        <label class="flex items-center gap-2">
            <input type="checkbox" name="mostrar_respuestas_correctas" value="1" class="rounded border-gray-300"
                <?php if(old('mostrar_respuestas_correctas', $evaluacion?->mostrar_respuestas_correctas ?? false)): echo 'checked'; endif; ?>>
            Muestra respuestas correctas al finalizar
        </label>
    </div>
</div>

<div class="mt-6">
    <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
        Guardar
    </button>
    <a href="<?php echo e(route('admin.evaluaciones.index')); ?>" class="text-sm text-gray-500 ml-3">Cancelar</a>
</div>
<?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/evaluaciones/_form.blade.php ENDPATH**/ ?>