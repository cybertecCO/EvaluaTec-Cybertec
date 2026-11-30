<?php ($area = $area ?? null); ?>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <?php if(isset($empresas) && $empresas->isNotEmpty()): ?>
        <div class="sm:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1">Empresa</label>
            <select name="empresa_id" required class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
                <option value="">Seleccione una empresa</option>
                <?php $__currentLoopData = $empresas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $empresa): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($empresa->id); ?>" <?php if((int) old('empresa_id', $area?->empresa_id) === $empresa->id): echo 'selected'; endif; ?>>
                        <?php echo e($empresa->nombre); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
    <?php endif; ?>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Nombre del área</label>
        <input type="text" name="nombre" value="<?php echo e(old('nombre', $area?->nombre)); ?>" required
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Categoría (opcional)</label>
        <input type="text" name="categoria" value="<?php echo e(old('categoria', $area?->categoria)); ?>"
            placeholder="p. ej. Operativa, Administrativa, Seguridad"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>
</div>

<div class="mt-6">
    <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
        Guardar
    </button>
    <a href="<?php echo e(route('admin.areas.index')); ?>" class="text-sm text-gray-500 ml-3">Cancelar</a>
</div>
<?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/areas/_form.blade.php ENDPATH**/ ?>