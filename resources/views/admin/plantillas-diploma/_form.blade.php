@php
    $plantilla = $plantilla ?? null;
    [$anchoHoja, $altoHoja] = $plantilla?->dimensiones() ?? [1056, 816];
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Nombre</label>
        <input type="text" name="nombre" value="{{ old('nombre', $plantilla?->nombre) }}" required
            class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
        @error('nombre')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
    </div>
    @if ($esGeneral ?? false)
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Empresa (opcional; en blanco = plantilla global de Cybertec)</label>
            <select name="empresa_id" class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
                <option value="">— Global (Cybertec) —</option>
                @foreach ($empresas as $empresa)
                    <option value="{{ $empresa->id }}" @selected(old('empresa_id', $plantilla?->empresa_id) == $empresa->id)>
                        {{ $empresa->nombre }}
                    </option>
                @endforeach
            </select>
            @if ($empresas->isEmpty())
                <p class="text-xs text-gray-400 mt-1">Todavía no hay empresas creadas; esta plantilla quedará como global.</p>
            @endif
        </div>
    @else
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Empresa</label>
            <p class="text-sm text-gray-500 border border-gray-200 rounded-md px-3 py-2 bg-gray-50">
                {{ $plantilla?->empresa?->nombre ?? auth()->user()->empresa->nombre }} (la tuya)
            </p>
        </div>
    @endif
    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="activa" value="1" class="rounded border-gray-300"
            @checked(old('activa', $plantilla?->activa ?? true))>
        Activa
    </label>
</div>

@if ($plantilla)
    <input type="hidden" name="plantilla_id" value="{{ $plantilla->id }}">
@endif

<div class="mb-4">
    <label class="block text-sm font-medium text-gray-700 mb-1">Imagen de fondo</label>
    <p class="text-xs text-gray-500 mb-2">
        Sube el diseño del diploma <strong>sin</strong> los datos que cambian (nombre, programa, nota, fecha, código, QR);
        la hoja toma la forma de la imagen, horizontal o vertical. Para que se vea <strong>nítido</strong>, súbela grande
        (por ejemplo <strong>3300×2550 px</strong>): al guardar se optimiza sola, en calidad de impresión y con poco peso.
        Todos los datos ya vienen puestos: solo arrástralos a su lugar.
    </p>
    <input type="file" name="imagen_fondo" id="input-imagen-fondo" accept=".jpg,.jpeg,.png,.webp"
        class="w-full text-sm border border-gray-300 rounded-md p-1.5 mb-1">
    @error('imagen_fondo')
        <p class="text-xs text-red-600 mb-2">{{ $message }}</p>
    @else
        <p class="text-xs text-gray-400 mb-3">JPG, PNG o WEBP, máx. 15 MB.</p>
    @enderror
    @error('campos_json')<p class="text-xs text-red-600 mb-3">{{ $message }}</p>@enderror

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2">
            <div id="lienzo" class="relative w-full bg-gray-100 border border-gray-200 rounded-md overflow-hidden select-none"
                 style="aspect-ratio: {{ $anchoHoja }} / {{ $altoHoja }};">
                <img id="imagen-fondo-preview" alt=""
                    src="{{ $plantilla?->imagenFondoPath() ? route('admin.plantillas-diploma.fondo', $plantilla) : '' }}"
                    class="absolute inset-0 w-full h-full pointer-events-none" {{ $plantilla?->imagenFondoPath() ? '' : 'hidden' }}>
                <p id="lienzo-vacio" class="absolute inset-0 flex items-center justify-center text-sm text-gray-400 text-center px-4" {{ $plantilla?->imagenFondoPath() ? 'hidden' : '' }}>
                    Sube una imagen para comenzar
                </p>
                <div id="lienzo-campos" class="absolute inset-0"></div>
            </div>
            <p class="text-xs text-gray-400 mt-1.5">Todos los textos usan la tipografía de los diplomas (Open Sans).</p>
        </div>
        <div>
            <p class="text-xs font-semibold text-gray-700 mb-1">Datos del diploma</p>
            <p class="text-xs text-gray-500 mb-2">Arrástralos sobre la imagen a su lugar. Desmarca <strong>Mostrar</strong> en los que no quieras que salgan.</p>
            <div id="lista-campos" class="space-y-2"></div>
        </div>
    </div>

    <input type="hidden" name="campos_json" id="campos_json" value="{{ old('campos_json') }}">
</div>

<div class="flex items-center gap-3">
    <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
        Guardar
    </button>
    <button type="submit" formaction="{{ route('admin.plantillas-diploma.previsualizar') }}" formtarget="_blank" formnovalidate
        class="inline-flex items-center gap-2 border border-cybertec-navy text-cybertec-navy hover:bg-cybertec-navy hover:text-white transition text-sm px-4 py-2 rounded-md">
        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>
        </svg>
        Vista previa
    </button>
    <a href="{{ route('admin.plantillas-diploma.index') }}" class="text-sm text-gray-500 ml-1">Cancelar</a>
</div>
<p class="text-xs text-gray-400 mt-2">
    La vista previa abre un PDF de muestra en una pestaña nueva con datos ficticios (Juan Pérez Gómez), sin guardar cambios.
    Usa la imagen que acabas de elegir; si no elegiste una nueva, la ya guardada de esta plantilla.
</p>

<script>
    (function () {
        const TOKENS = @json(\App\Models\PlantillaDiploma::TOKENS);
        const TOKEN_QR = @json(\App\Models\PlantillaDiploma::TOKEN_QR);
        const LADO_LARGO = {{ \App\Services\Certificados\ServicioRenderizadorPlantilla::LADO_LARGO }};
        // Tipografía única de los diplomas, cargada también aquí para que el
        // editor muestre los campos igual que el PDF.
        const FUENTES = {
            normal: @json(asset('assets/fonts/diploma/OpenSans-Regular.ttf')),
            bold: @json(asset('assets/fonts/diploma/OpenSans-Bold.ttf')),
        };
        const FAMILIA = "'FuenteDiplomaEditor', 'DejaVu Sans', sans-serif";

        // Si esta página se recargó por un error de validación, se retoman los
        // campos que ya se habían colocado (guardados en el input oculto) en vez
        // de reiniciar desde los de la plantilla guardada.
        const campoJsonInputInicial = document.getElementById('campos_json').value;
        const guardados = campoJsonInputInicial
            ? JSON.parse(campoJsonInputInicial)
            : @json($plantilla?->campos() ?? []);
        const esNueva = {{ $plantilla ? 'false' : 'true' }};

        // Posición inicial de cada dato (en % de la hoja) para que no queden
        // encimados; el QR abajo a la derecha y el código arriba a la derecha.
        const POSICIONES = {
            nombre_participante: [40, 50, 34, true],
            numero_documento: [46, 50, 16, false],
            evaluacion_nombre: [53, 50, 22, false],
            capacitacion_linea: [58, 50, 14, false],
            empresa_nombre: [30, 50, 18, true],
            porcentaje: [64, 50, 18, false],
            fecha: [72, 50, 16, false],
            codigo_unico: [8, 84, 14, true],
            url_verificacion: [94, 50, 10, false],
        };

        // TODOS los datos están en la lista desde el principio. Los de una
        // plantilla nueva se muestran; en una ya guardada se respeta lo que
        // tenía (los que no usaba aparecen desmarcados).
        let campos = Object.keys(TOKENS).map((token) => {
            const existente = guardados.find((c) => c.token === token);
            if (existente) return { ...existente, visible: true };
            if (token === TOKEN_QR) {
                return { token, top: 82, left: 84, tamano: 90, color: '#000000', negrita: false, alineacion: 'center', visible: esNueva };
            }
            // Claves sin llaves dobles: Blade las tomaría como código.
            const [top, left, tamano, negrita] = POSICIONES[token.slice(2, -2)] || [50, 50, 18, false];
            return { token, top, left, tamano, color: '#181D5E', negrita, alineacion: 'center', visible: esNueva };
        });

        // Forma de la hoja = forma de la imagen (ancho/alto en px de la hoja).
        let hoja = { ancho: {{ $anchoHoja }}, alto: {{ $altoHoja }} };

        const lienzo = document.getElementById('lienzo');
        const lienzoCampos = document.getElementById('lienzo-campos');
        const listaCampos = document.getElementById('lista-campos');
        const campoJsonInput = document.getElementById('campos_json');
        const inputImagen = document.getElementById('input-imagen-fondo');
        const imagenPreview = document.getElementById('imagen-fondo-preview');
        const lienzoVacio = document.getElementById('lienzo-vacio');

        function hojaDesdeImagen(w, h) {
            if (! w || ! h) return;
            hoja = w >= h
                ? { ancho: LADO_LARGO, alto: Math.round(LADO_LARGO * h / w) }
                : { ancho: Math.round(LADO_LARGO * w / h), alto: LADO_LARGO };
            lienzo.style.aspectRatio = `${hoja.ancho} / ${hoja.alto}`;
        }

        // Solo se guardan los que se muestran (sin la marca interna "visible").
        function guardarJson() {
            campoJsonInput.value = JSON.stringify(campos.filter((c) => c.visible).map(({ visible, ...c }) => c));
        }

        // Los tamaños se guardan en px de la hoja; aquí se escalan al ancho real
        // del lienzo para que lo que se ve sea lo que sale en el diploma.
        function escala() {
            return (lienzo.getBoundingClientRect().width || hoja.ancho) / hoja.ancho;
        }

        function estiloCampo(campo) {
            const k = escala();
            if (campo.token === TOKEN_QR) {
                const lado = campo.tamano * k;
                return `position:absolute; top:${campo.top}%; left:${campo.left}%; transform:translate(-50%,-50%);`
                    + `width:${lado}px; height:${lado}px; cursor:move; background:#fff; border:2px dashed ${campo.color};`
                    + `display:flex; align-items:center; justify-content:center; font:600 ${Math.max(9, 11 * k)}px sans-serif; color:${campo.color};`;
            }
            return `position:absolute; top:${campo.top}%; left:${campo.left}%; transform:translate(-50%,-50%);`
                + `font-size:${campo.tamano * k}px; color:${campo.color}; font-weight:${campo.negrita ? 'bold' : 'normal'};`
                + `font-family:${FAMILIA}; text-align:${campo.alineacion}; width:90%; cursor:move; white-space:nowrap;`;
        }

        function renderizarLienzo() {
            lienzoCampos.innerHTML = '';

            campos.forEach((campo, indice) => {
                if (! campo.visible) return;
                const div = document.createElement('div');
                div.textContent = campo.token === TOKEN_QR ? 'QR' : (TOKENS[campo.token] || campo.token);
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
                fila.style.opacity = campo.visible ? '' : '.55';
                fila.innerHTML = `
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-medium">${TOKENS[campo.token] || campo.token}</span>
                        <label class="flex items-center gap-1 shrink-0"><input type="checkbox" data-accion="mostrar" ${campo.visible ? 'checked' : ''}> Mostrar</label>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap" ${campo.visible ? '' : 'hidden'}>
                        ${campo.token === TOKEN_QR
                            ? `<label>Lado (px) <input type="number" data-campo="tamano" min="40" max="300" value="${campo.tamano}" class="w-16 rounded border-gray-300 text-xs"></label>
                               <label>Color <input type="color" data-campo="color" value="${campo.color}" class="align-middle"></label>
                               <span class="text-gray-400 w-full">Cada diploma lleva su propio QR, que abre su página de verificación.</span>`
                            : `<label>Tamaño <input type="number" data-campo="tamano" min="8" max="96" value="${campo.tamano}" class="w-14 rounded border-gray-300 text-xs"></label>
                               <label>Color <input type="color" data-campo="color" value="${campo.color}" class="align-middle"></label>
                               <label><input type="checkbox" data-campo="negrita" ${campo.negrita ? 'checked' : ''}> Negrita</label>
                               <select data-campo="alineacion" class="rounded border-gray-300 text-xs">
                                   <option value="left" ${campo.alineacion === 'left' ? 'selected' : ''}>Izquierda</option>
                                   <option value="center" ${campo.alineacion === 'center' ? 'selected' : ''}>Centro</option>
                                   <option value="right" ${campo.alineacion === 'right' ? 'selected' : ''}>Derecha</option>
                               </select>`}
                    </div>
                `;

                fila.querySelector('[data-accion="mostrar"]').addEventListener('change', (e) => { campos[indice].visible = e.target.checked; renderizarTodo(); });
                fila.querySelector('[data-campo="tamano"]').addEventListener('input', (e) => actualizarCampo(indice, 'tamano', parseInt(e.target.value || (campo.token === TOKEN_QR ? '90' : '24'), 10)));
                fila.querySelector('[data-campo="color"]').addEventListener('input', (e) => actualizarCampo(indice, 'color', e.target.value));
                fila.querySelector('[data-campo="negrita"]')?.addEventListener('change', (e) => actualizarCampo(indice, 'negrita', e.target.checked));
                fila.querySelector('[data-campo="alineacion"]')?.addEventListener('change', (e) => actualizarCampo(indice, 'alineacion', e.target.value));

                listaCampos.appendChild(fila);
            });
        }

        function actualizarCampo(indice, propiedad, valor) {
            campos[indice][propiedad] = valor;
            renderizarLienzo();
            guardarJson();
        }

        function renderizarTodo() {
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

        // Al cargar la imagen (la guardada o una nueva), la hoja toma su forma.
        imagenPreview.addEventListener('load', () => {
            hojaDesdeImagen(imagenPreview.naturalWidth, imagenPreview.naturalHeight);
            renderizarLienzo();
        });
        window.addEventListener('resize', renderizarLienzo);

        Object.entries(FUENTES).forEach(([peso, url]) => {
            const cara = new FontFace('FuenteDiplomaEditor', `url(${url})`, { weight: peso });
            cara.load().then((f) => { document.fonts.add(f); renderizarLienzo(); }).catch(() => {});
        });

        renderizarTodo();
        if (imagenPreview.complete && imagenPreview.naturalWidth) {
            hojaDesdeImagen(imagenPreview.naturalWidth, imagenPreview.naturalHeight);
            renderizarLienzo();
        }
    })();
</script>
