<?php ($participante = $participante ?? null); ?>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium text-gray-700 mb-1">Nombre completo</label>
        <input type="text" name="nombre_completo" value="<?php echo e(old('nombre_completo', $participante?->nombre_completo)); ?>" required
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Tipo de documento</label>
        <select name="tipo_documento" required class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
            <?php $__currentLoopData = \App\Models\Participante::TIPOS_DOCUMENTO; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tipo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($tipo); ?>" <?php if(old('tipo_documento', $participante?->tipo_documento) === $tipo): echo 'selected'; endif; ?>><?php echo e($tipo); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Número de documento</label>
        <input type="text" name="numero_documento" value="<?php echo e(old('numero_documento', $participante?->numero_documento)); ?>" required
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium text-gray-700 mb-1">Correo electrónico</label>
        <input type="email" name="email" value="<?php echo e(old('email', $participante?->email)); ?>" required
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium text-gray-700 mb-1">
            Contraseña <?php echo e($participante ? '(dejar en blanco para no cambiarla)' : '(opcional — si se deja en blanco, será el número de documento)'); ?>

        </label>
        <input type="password" name="password" autocomplete="new-password"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>

    <?php if(isset($empresas) && $empresas->isNotEmpty()): ?>
        <div class="sm:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1">Empresa</label>
            <select name="empresa_id" required class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
                <option value="">Seleccione una empresa</option>
                <?php $__currentLoopData = $empresas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $empresa): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($empresa->id); ?>" <?php if((int) old('empresa_id', $participante?->empresa_id) === $empresa->id): echo 'selected'; endif; ?>>
                        <?php echo e($empresa->nombre); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
    <?php endif; ?>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Cargo (opcional)</label>
        <input type="text" name="cargo" value="<?php echo e(old('cargo', $participante?->cargo)); ?>"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium text-gray-700 mb-1">Áreas (opcional, puede pertenecer a varias)</label>
        <?php ($areaIdsSeleccionados = old('area_ids', $participante?->areas->pluck('id')->all() ?? [])); ?>
        <div class="flex flex-wrap gap-x-4 gap-y-2 border border-gray-200 rounded-md p-3">
            <?php $__empty_1 = true; $__currentLoopData = ($areas ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $area): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <label class="inline-flex items-center gap-1.5 text-sm">
                    <input type="checkbox" name="area_ids[]" value="<?php echo e($area->id); ?>"
                        <?php if(in_array($area->id, array_map('intval', $areaIdsSeleccionados), true)): echo 'checked'; endif; ?>
                        class="rounded border-gray-300 text-cybertec-blue focus:ring-cybertec-blue">
                    <?php echo e($area->nombre); ?><?php echo e(isset($area->empresa) ? " — {$area->empresa->nombre}" : ''); ?>

                </label>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="text-xs text-gray-400">
                    Esta empresa todavía no tiene áreas creadas.
                    <a href="<?php echo e(route('admin.areas.create')); ?>" class="text-cybertec-blue hover:underline">Crear una</a>
                </p>
            <?php endif; ?>
        </div>
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Dependencia (opcional)</label>
        <input type="text" name="dependencia" value="<?php echo e(old('dependencia', $participante?->dependencia)); ?>"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>
</div>

<div class="mt-6">
    <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
        Guardar
    </button>
    <a href="<?php echo e(route('admin.participantes.index')); ?>" class="text-sm text-gray-500 ml-3">Cancelar</a>
</div>
<?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/participantes/_form.blade.php ENDPATH**/ ?>