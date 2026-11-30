<?php // Formulario compartido crear/editar (ver admin/participantes/_form.blade.php para el mismo patrón). ?>
<?php ($usuario = $usuario ?? null); ?>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium text-gray-700 mb-1">Nombre completo</label>
        <input type="text" name="nombre" value="<?php echo e(old('nombre', $usuario?->nombre)); ?>" required
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Correo electrónico</label>
        <input type="email" name="email" value="<?php echo e(old('email', $usuario?->email)); ?>" required
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">
            <?php echo e($usuario ? 'Nueva contraseña (opcional)' : 'Contraseña'); ?>

        </label>
        <input type="password" name="password" <?php echo e($usuario ? '' : 'required'); ?> minlength="8"
            placeholder="<?php echo e($usuario ? 'Dejar en blanco para no cambiarla' : ''); ?>"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Perfil</label>
        <select name="rol_id" id="selector-rol" required class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
            <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $rol): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($rol->id); ?>" <?php if((int) old('rol_id', $usuario?->rol_id) === $rol->id): echo 'selected'; endif; ?>>
                    <?php echo e(\App\Models\Rol::nombreVisible($rol->nombre)); ?>

                </option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <p class="text-xs text-gray-400 mt-1">
            Súper admin de empresa: gestiona participantes y usuarios de su empresa. Supervisor: solo consulta resultados, sin poder crear ni modificar nada.
        </p>
    </div>

    <?php if(isset($empresas) && $empresas->isNotEmpty()): ?>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Empresa</label>
            <select name="empresa_id" id="selector-empresa" class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
                <option value="">Sin empresa (perfil general)</option>
                <?php $__currentLoopData = $empresas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $empresa): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($empresa->id); ?>" <?php if((int) old('empresa_id', $usuario?->empresa_id) === $empresa->id): echo 'selected'; endif; ?>>
                        <?php echo e($empresa->nombre); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
    <?php else: ?>
        <div class="flex items-end text-xs text-gray-400">
            Se asigna automáticamente a tu propia empresa.
        </div>
    <?php endif; ?>

    <div id="campo-area">
        <label class="block text-sm font-medium text-gray-700 mb-1">Área</label>
        <select name="area_id" id="selector-area" class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
            <option value="">Todas las áreas</option>
            <?php $__currentLoopData = ($areas ?? collect()); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $area): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($area->id); ?>" <?php if((int) old('area_id', $usuario?->area_id) === $area->id): echo 'selected'; endif; ?>>
                    <?php echo e($area->nombre); ?>

                </option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <p class="text-xs text-gray-400 mt-1">
            Solo aplica al perfil Usuario avanzado. Por ahora es solo informativo: no cambia lo que puede ver o gestionar.
        </p>
    </div>
</div>

<script>
    (function () {
        const ID_ROL_SUPERVISOR = <?php echo e((int) optional($roles->firstWhere('nombre', \App\Models\Rol::SUPERVISOR))->id); ?>;
        const selectorRol = document.getElementById('selector-rol');
        const campoArea = document.getElementById('campo-area');

        function actualizarVisibilidadArea() {
            campoArea.hidden = parseInt(selectorRol.value, 10) !== ID_ROL_SUPERVISOR;
        }

        selectorRol.addEventListener('change', actualizarVisibilidadArea);
        actualizarVisibilidadArea();

        <?php if(isset($empresas) && $empresas->isNotEmpty()): ?>
            // El general elige la empresa en este mismo formulario, así que sus
            // áreas (ya cargadas de antemano por empresa) se recargan aquí en
            // el navegador en vez de necesitar una petición nueva.
            const AREAS_POR_EMPRESA = <?php echo json_encode($empresas->mapWithKeys(fn ($empresa) => [
                $empresa->id => $empresa->areas->map(fn ($area) => ['id' => $area->id, 'nombre' => $area->nombre])->values(), ])) ?>;
            const areaSeleccionadaInicial = <?php echo e((int) old('area_id', $usuario?->area_id ?? 0)); ?>;
            const selectorEmpresa = document.getElementById('selector-empresa');
            const selectorArea = document.getElementById('selector-area');

            function actualizarAreasPorEmpresa() {
                const areas = AREAS_POR_EMPRESA[selectorEmpresa.value] || [];
                selectorArea.innerHTML = '<option value="">Todas las áreas</option>';
                areas.forEach((area) => {
                    const opcion = document.createElement('option');
                    opcion.value = area.id;
                    opcion.textContent = area.nombre;
                    opcion.selected = area.id === areaSeleccionadaInicial;
                    selectorArea.appendChild(opcion);
                });
            }

            selectorEmpresa.addEventListener('change', actualizarAreasPorEmpresa);

            if (selectorEmpresa.value) {
                actualizarAreasPorEmpresa();
            }
        <?php endif; ?>
    })();
</script>

<div class="mt-6">
    <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
        Guardar
    </button>
    <a href="<?php echo e(route('admin.administradores.index')); ?>" class="text-sm text-gray-500 ml-3">Cancelar</a>
</div>
<?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/administradores/_form.blade.php ENDPATH**/ ?>