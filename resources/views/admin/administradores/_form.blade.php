<?php // Formulario compartido crear/editar (ver admin/participantes/_form.blade.php para el mismo patrón). ?>
@php($usuario = $usuario ?? null)

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium text-gray-700 mb-1">Nombre completo</label>
        <input type="text" name="nombre" value="{{ old('nombre', $usuario?->nombre) }}" required
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Correo electrónico</label>
        <input type="email" name="email" value="{{ old('email', $usuario?->email) }}" required
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">
            {{ $usuario ? 'Nueva contraseña (opcional)' : 'Contraseña' }}
        </label>
        <input type="password" name="password" {{ $usuario ? '' : 'required' }} minlength="8"
            placeholder="{{ $usuario ? 'Dejar en blanco para no cambiarla' : '' }}"
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Perfil</label>
        <select name="rol_id" id="selector-rol" required class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
            @foreach ($roles as $rol)
                <option value="{{ $rol->id }}" @selected((int) old('rol_id', $usuario?->rol_id) === $rol->id)>
                    {{ \App\Models\Rol::nombreVisible($rol->nombre) }}
                </option>
            @endforeach
        </select>
        <p class="text-xs text-gray-400 mt-1">
            <strong>Super Admin:</strong> administra toda la plataforma, sin empresa.
            <strong>Administrador:</strong> gestiona participantes y usuarios de su empresa.
            <strong>Usuario avanzado:</strong> solo consulta, sin crear ni modificar nada.
        </p>
    </div>

    @if (isset($empresas) && $empresas->isNotEmpty())
        <div id="campo-empresa">
            <label class="block text-sm font-medium text-gray-700 mb-1">Empresa</label>
            <select name="empresa_id" id="selector-empresa" class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
                <option value="">Elige una empresa</option>
                @foreach ($empresas as $empresa)
                    <option value="{{ $empresa->id }}" @selected((int) old('empresa_id', $usuario?->empresa_id) === $empresa->id)>
                        {{ $empresa->nombre }}
                    </option>
                @endforeach
            </select>
        </div>
    @else
        <div class="flex items-end text-xs text-gray-400">
            Se asigna automáticamente a tu propia empresa.
        </div>
    @endif

    <div id="campo-area">
        <label class="block text-sm font-medium text-gray-700 mb-1">Área</label>
        <select name="area_id" id="selector-area" class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
            <option value="">Todas las áreas</option>
            @foreach (($areas ?? collect()) as $area)
                <option value="{{ $area->id }}" @selected((int) old('area_id', $usuario?->area_id) === $area->id)>
                    {{ $area->nombre }}
                </option>
            @endforeach
        </select>
        <p class="text-xs text-gray-400 mt-1">
            Solo aplica al perfil Usuario avanzado. Por ahora es solo informativo: no cambia lo que puede ver o gestionar.
        </p>
    </div>
</div>

<script>
    (function () {
        const ID_ROL_SUPERVISOR = {{ (int) optional($roles->firstWhere('nombre', \App\Models\Rol::SUPERVISOR))->id }};
        const ID_ROL_GENERAL = {{ (int) optional($roles->firstWhere('nombre', \App\Models\Rol::GENERAL))->id }};
        const selectorRol = document.getElementById('selector-rol');
        const campoArea = document.getElementById('campo-area');
        const campoEmpresa = document.getElementById('campo-empresa');

        function actualizarVisibilidadArea() {
            const rol = parseInt(selectorRol.value, 10);
            campoArea.hidden = rol !== ID_ROL_SUPERVISOR;

            // Super Admin: sin empresa (el campo se oculta y se vacía). Los demás
            // perfiles la exigen.
            if (campoEmpresa) {
                const esGeneral = rol === ID_ROL_GENERAL;
                const selector = campoEmpresa.querySelector('select');
                campoEmpresa.hidden = esGeneral;
                selector.required = ! esGeneral;
                if (esGeneral) selector.value = '';
            }
        }

        selectorRol.addEventListener('change', actualizarVisibilidadArea);
        actualizarVisibilidadArea();

        @if (isset($empresas) && $empresas->isNotEmpty())
            // El general elige la empresa en este mismo formulario, así que sus
            // áreas (ya cargadas de antemano por empresa) se recargan aquí en
            // el navegador en vez de necesitar una petición nueva.
            const AREAS_POR_EMPRESA = @json($empresas->mapWithKeys(fn ($empresa) => [
                $empresa->id => $empresa->areas->map(fn ($area) => ['id' => $area->id, 'nombre' => $area->nombre])->values(),
            ]));
            const areaSeleccionadaInicial = {{ (int) old('area_id', $usuario?->area_id ?? 0) }};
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
        @endif
    })();
</script>

<div class="mt-6">
    <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
        Guardar
    </button>
    <a href="{{ route('admin.administradores.index') }}" class="text-sm text-gray-500 ml-3">Cancelar</a>
</div>
