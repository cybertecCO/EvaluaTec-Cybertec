<?php ($plantilla = $plantilla ?? null); ?>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Nombre</label>
        <input type="text" name="nombre" value="<?php echo e(old('nombre', $plantilla?->nombre)); ?>" required
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
        <?php $__errorArgs = ['nombre'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-600 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <?php if($esGeneral ?? false): ?>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Empresa (opcional; en blanco = plantilla global de Cybertec)</label>
            <select name="empresa_id" class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
                <option value="">— Global (Cybertec) —</option>
                <?php $__currentLoopData = $empresas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $empresa): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($empresa->id); ?>" <?php if(old('empresa_id', $plantilla?->empresa_id) == $empresa->id): echo 'selected'; endif; ?>>
                        <?php echo e($empresa->nombre); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <?php if($empresas->isEmpty()): ?>
                <p class="text-xs text-gray-400 mt-1">Todavía no hay empresas creadas; esta plantilla quedará como global.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Empresa</label>
            <p class="text-sm text-gray-500 border border-gray-200 rounded-md px-3 py-2 bg-gray-50">
                <?php echo e($plantilla?->empresa?->nombre ?? auth()->user()->empresa->nombre); ?> (la tuya)
            </p>
        </div>
    <?php endif; ?>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Orientación de la página</label>
        <select name="orientacion" id="selector-orientacion" class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
            <option value="landscape" <?php if(old('orientacion', $plantilla?->orientacion() ?? 'landscape') === 'landscape'): echo 'selected'; endif; ?>>Horizontal</option>
            <option value="portrait" <?php if(old('orientacion', $plantilla?->orientacion()) === 'portrait'): echo 'selected'; endif; ?>>Vertical</option>
        </select>
    </div>
    <label class="flex items-center gap-2 text-sm mt-6">
        <input type="checkbox" name="activa" value="1" class="rounded border-gray-300"
            <?php if(old('activa', $plantilla?->activa ?? true)): echo 'checked'; endif; ?>>
        Activa
    </label>
</div>

<?php if($plantilla): ?>
    <input type="hidden" name="plantilla_id" value="<?php echo e($plantilla->id); ?>">
<?php endif; ?>

<div class="mb-4">
    <label class="block text-sm font-medium text-gray-700 mb-1">Imagen de fondo</label>
    <p class="text-xs text-gray-500 mb-2">
        Sube la imagen que servirá de fondo del diploma, luego haz clic en un marcador de la lista para colocarlo
        sobre la imagen y arrástralo a su posición. Para mejores resultados, usa una imagen con una proporción
        parecida a la orientación elegida (horizontal ≈ 1056×816 px, vertical ≈ 816×1056 px): se estira para llenar
        toda la página, así que una proporción muy distinta puede verse deformada.
    </p>
    <input type="file" name="imagen_fondo" id="input-imagen-fondo" accept=".jpg,.jpeg,.png,.webp"
        class="w-full text-sm border border-gray-300 rounded-md p-1.5 mb-1">
    <?php $__errorArgs = ['imagen_fondo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
        <p class="text-xs text-red-600 mb-2"><?php echo e($message); ?></p>
    <?php else: ?>
        <p class="text-xs text-gray-400 mb-3">JPG, PNG o WEBP, máx. 5 MB.</p>
    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    <?php $__errorArgs = ['campos_json'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-600 mb-3"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2">
            <div id="lienzo" class="relative w-full bg-gray-100 border border-gray-200 rounded-md overflow-hidden select-none" style="aspect-ratio: 1056 / 816;">
                <img id="imagen-fondo-preview"
                    src="<?php echo e($plantilla?->imagenFondoPath() ? route('admin.plantillas-diploma.fondo', $plantilla) : ''); ?>"
                    class="absolute inset-0 w-full h-full object-cover pointer-events-none" <?php echo e($plantilla?->imagenFondoPath() ? '' : 'hidden'); ?>>
                <p id="lienzo-vacio" class="absolute inset-0 flex items-center justify-center text-sm text-gray-400 text-center px-4" <?php echo e($plantilla?->imagenFondoPath() ? 'hidden' : ''); ?>>
                    Sube una imagen para comenzar
                </p>
                <div id="lienzo-campos" class="absolute inset-0"></div>
            </div>
        </div>
        <div>
            <p class="text-xs font-medium text-gray-700 mb-1">Marcadores disponibles</p>
            <div id="paleta-marcadores" class="flex flex-wrap gap-1.5 mb-4"></div>

            <p class="text-xs font-medium text-gray-700 mb-1">Campos colocados</p>
            <div id="lista-campos" class="space-y-2"></div>
        </div>
    </div>

    <input type="hidden" name="campos_json" id="campos_json" value="<?php echo e(old('campos_json')); ?>">
</div>

<div class="flex items-center gap-3">
    <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
        Guardar
    </button>
    <button type="submit" formaction="<?php echo e(route('admin.plantillas-diploma.previsualizar')); ?>" formtarget="_blank" formnovalidate
        class="inline-flex items-center gap-2 border border-cybertec-navy text-cybertec-navy hover:bg-cybertec-navy hover:text-white transition text-sm px-4 py-2 rounded-md">
        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>
        </svg>
        Vista previa
    </button>
    <a href="<?php echo e(route('admin.plantillas-diploma.index')); ?>" class="text-sm text-gray-500 ml-1">Cancelar</a>
</div>
<p class="text-xs text-gray-400 mt-2">
    La vista previa abre un PDF de muestra en una pestaña nueva con datos ficticios (Juan Pérez Gómez), sin guardar cambios.
    Si se subió un archivo nuevo, la vista previa lo usa directamente; si no, usa la imagen ya guardada de esta plantilla.
</p>

<script>
    (function () {
        const TOKENS = <?php echo json_encode(\App\Models\PlantillaDiploma::TOKENS, 15, 512) ?>;

        // Si esta página se recargó por un error de validación (por ejemplo
        // porque faltaba la imagen), se retoman los campos que el usuario ya
        // había colocado en ese intento (guardados en el input oculto por el
        // propio navegador al volver atrás) en vez de reiniciar desde los de
        // la plantilla guardada — si no, cada error de validación borraba en
        // silencio todo lo que se había ubicado.
        const campoJsonInputInicial = document.getElementById('campos_json').value;
        let campos = campoJsonInputInicial
            ? JSON.parse(campoJsonInputInicial)
            : <?php echo json_encode($plantilla?->campos() ?? [], 15, 512) ?>;

        const lienzo = document.getElementById('lienzo');
        const lienzoCampos = document.getElementById('lienzo-campos');
        const listaCampos = document.getElementById('lista-campos');
        const paleta = document.getElementById('paleta-marcadores');
        const campoJsonInput = document.getElementById('campos_json');
        const selectorOrientacion = document.getElementById('selector-orientacion');
        const inputImagen = document.getElementById('input-imagen-fondo');
        const imagenPreview = document.getElementById('imagen-fondo-preview');
        const lienzoVacio = document.getElementById('lienzo-vacio');

        function actualizarAspectoLienzo() {
            lienzo.style.aspectRatio = selectorOrientacion.value === 'portrait' ? '816 / 1056' : '1056 / 816';
        }

        function guardarJson() {
            campoJsonInput.value = JSON.stringify(campos);
        }

        function estiloCampo(campo) {
            return `position:absolute; top:${campo.top}%; left:${campo.left}%; transform:translate(-50%,-50%);`
                + `font-size:${campo.tamano}px; color:${campo.color}; font-weight:${campo.negrita ? 'bold' : 'normal'};`
                + `text-align:${campo.alineacion}; width:90%; cursor:move; white-space:nowrap;`;
        }

        function renderizarPaleta() {
            const tokensColocados = campos.map((c) => c.token);
            paleta.innerHTML = '';

            Object.entries(TOKENS).forEach(([token, etiqueta]) => {
                const boton = document.createElement('button');
                boton.type = 'button';
                boton.textContent = etiqueta;
                boton.disabled = tokensColocados.includes(token);
                boton.className = 'text-xs px-2 py-1 rounded-md border '
                    + (boton.disabled
                        ? 'border-gray-200 text-gray-300 cursor-not-allowed'
                        : 'border-cybertec-blue text-cybertec-blue hover:bg-cybertec-blue hover:text-white');
                boton.addEventListener('click', () => agregarCampo(token));
                paleta.appendChild(boton);
            });
        }

        function agregarCampo(token) {
            campos.push({ token, top: 50, left: 50, tamano: 24, color: '#181D5E', negrita: false, alineacion: 'center' });
            renderizarTodo();
        }

        function quitarCampo(indice) {
            campos.splice(indice, 1);
            renderizarTodo();
        }

        function renderizarLienzo() {
            lienzoCampos.innerHTML = '';

            campos.forEach((campo, indice) => {
                const div = document.createElement('div');
                div.textContent = TOKENS[campo.token] || campo.token;
                div.setAttribute('style', estiloCampo(campo));
                div.dataset.indice = indice;
                div.addEventListener('mousedown', iniciarArrastre);
                lienzoCampos.appendChild(div);
            });
        }

        function renderizarLista() {
            listaCampos.innerHTML = '';

            campos.forEach((campo, indice) => {
                const fila = document.createElement('div');
                fila.className = 'border border-gray-200 rounded-md p-2 text-xs space-y-1';
                fila.innerHTML = `
                    <div class="flex items-center justify-between">
                        <span class="font-medium">${TOKENS[campo.token] || campo.token}</span>
                        <button type="button" data-accion="quitar" class="text-red-500 hover:underline">Quitar</button>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <label>Tamaño <input type="number" data-campo="tamano" min="8" max="96" value="${campo.tamano}" class="w-14 rounded border-gray-300 text-xs"></label>
                        <label>Color <input type="color" data-campo="color" value="${campo.color}" class="align-middle"></label>
                        <label><input type="checkbox" data-campo="negrita" ${campo.negrita ? 'checked' : ''}> Negrita</label>
                        <select data-campo="alineacion" class="rounded border-gray-300 text-xs">
                            <option value="left" ${campo.alineacion === 'left' ? 'selected' : ''}>Izquierda</option>
                            <option value="center" ${campo.alineacion === 'center' ? 'selected' : ''}>Centro</option>
                            <option value="right" ${campo.alineacion === 'right' ? 'selected' : ''}>Derecha</option>
                        </select>
                    </div>
                `;

                fila.querySelector('[data-accion="quitar"]').addEventListener('click', () => quitarCampo(indice));
                fila.querySelector('[data-campo="tamano"]').addEventListener('input', (e) => actualizarCampo(indice, 'tamano', parseInt(e.target.value || '24', 10)));
                fila.querySelector('[data-campo="color"]').addEventListener('input', (e) => actualizarCampo(indice, 'color', e.target.value));
                fila.querySelector('[data-campo="negrita"]').addEventListener('change', (e) => actualizarCampo(indice, 'negrita', e.target.checked));
                fila.querySelector('[data-campo="alineacion"]').addEventListener('change', (e) => actualizarCampo(indice, 'alineacion', e.target.value));

                listaCampos.appendChild(fila);
            });
        }

        function actualizarCampo(indice, propiedad, valor) {
            campos[indice][propiedad] = valor;
            renderizarLienzo();
            guardarJson();
        }

        function renderizarTodo() {
            renderizarPaleta();
            renderizarLienzo();
            renderizarLista();
            guardarJson();
        }

        let arrastrando = null;

        function iniciarArrastre(evento) {
            arrastrando = parseInt(evento.currentTarget.dataset.indice, 10);
            evento.preventDefault();
        }

        document.addEventListener('mousemove', (evento) => {
            if (arrastrando === null) {
                return;
            }

            const rect = lienzo.getBoundingClientRect();
            let left = ((evento.clientX - rect.left) / rect.width) * 100;
            let top = ((evento.clientY - rect.top) / rect.height) * 100;
            left = Math.max(0, Math.min(100, left));
            top = Math.max(0, Math.min(100, top));

            campos[arrastrando].left = Math.round(left * 10) / 10;
            campos[arrastrando].top = Math.round(top * 10) / 10;

            const div = lienzoCampos.querySelector(`[data-indice="${arrastrando}"]`);
            if (div) {
                div.setAttribute('style', estiloCampo(campos[arrastrando]));
            }
        });

        document.addEventListener('mouseup', () => {
            if (arrastrando !== null) {
                arrastrando = null;
                guardarJson();
            }
        });

        inputImagen.addEventListener('change', () => {
            const archivo = inputImagen.files[0];
            if (! archivo) {
                return;
            }
            imagenPreview.src = URL.createObjectURL(archivo);
            imagenPreview.hidden = false;
            lienzoVacio.hidden = true;
        });

        selectorOrientacion.addEventListener('change', actualizarAspectoLienzo);

        actualizarAspectoLienzo();
        renderizarTodo();
    })();
</script>
<?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/plantillas-diploma/_form.blade.php ENDPATH**/ ?>