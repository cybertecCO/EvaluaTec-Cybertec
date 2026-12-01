@php($plantilla = $plantilla ?? null)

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
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Orientación de la página</label>
        <select name="orientacion" id="selector-orientacion" class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
            <option value="landscape" @selected(old('orientacion', $plantilla?->orientacion() ?? 'landscape') === 'landscape')>Horizontal</option>
            <option value="portrait" @selected(old('orientacion', $plantilla?->orientacion()) === 'portrait')>Vertical</option>
        </select>
    </div>
    <label class="flex items-center gap-2 text-sm mt-6">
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
        Sube la imagen que servirá de fondo del diploma, luego haz clic en un marcador de la lista para colocarlo
        sobre la imagen y arrástralo a su posición. Para que se vea <strong>nítido</strong>, usa una imagen grande con
        proporción de hoja carta: <strong>3300×2550 px</strong> horizontal o <strong>2550×3300 px</strong> vertical.
        Se optimiza sola al guardar (queda en calidad de impresión y pesa poco).
    </p>
    <input type="file" name="imagen_fondo" id="input-imagen-fondo" accept=".jpg,.jpeg,.png,.webp"
        class="w-full text-sm border border-gray-300 rounded-md p-1.5 mb-1">
    @error('imagen_fondo')
        <p class="text-xs text-red-600 mb-2">{{ $message }}</p>
    @else
        <p class="text-xs text-gray-400 mb-3">JPG, PNG o WEBP, máx. 15 MB.</p>
    @enderror
    @error('campos_json')<p class="text-xs text-red-600 mb-3">{{ $message }}</p>@enderror

    {{-- Tipografía del diploma: UNA fuente (la misma del diseño), usada por todos los campos de texto. --}}
    <div class="border border-gray-200 rounded-md p-3 mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-1" for="input-fuente">Tipografía del diploma</label>
        <p class="text-xs text-gray-500 mb-2">
            Sube el archivo de la fuente que usa tu diseño (<strong>.ttf</strong>) para que el nombre, el programa, la fecha, etc.
            salgan con esa misma letra. Si no subes ninguna, se usa una fuente genérica.
        </p>
        @if ($plantilla?->fuentePath())
            <p class="text-xs mb-2" id="fuente-actual">
                Fuente actual: <strong>{{ $plantilla->fuenteNombre() ?? 'fuente personalizada' }}</strong>
                <label class="inline-flex items-center gap-1 ml-3 text-gray-500">
                    <input type="checkbox" name="quitar_fuente" value="1" id="quitar-fuente" class="rounded border-gray-300"> Quitarla
                </label>
            </p>
        @endif
        <input type="file" name="fuente" id="input-fuente" accept=".ttf,.otf"
            class="w-full text-sm border border-gray-300 rounded-md p-1.5">
        @error('fuente')
            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
        @else
            <p class="text-xs text-gray-400 mt-1">Archivo .ttf, máx. 5 MB. Si tu fuente es .otf, descárgala en versión .ttf.</p>
        @enderror
        <p id="fuente-muestra" class="mt-2 text-lg" style="color:#e9e6ff" hidden>Juan Pérez Gómez — Evaluación de Seguridad Informática 0123456789</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2">
            <div id="lienzo" class="relative w-full bg-gray-100 border border-gray-200 rounded-md overflow-hidden select-none" style="aspect-ratio: 1056 / 816;">
                <img id="imagen-fondo-preview"
                    src="{{ $plantilla?->imagenFondoPath() ? route('admin.plantillas-diploma.fondo', $plantilla) : '' }}"
                    class="absolute inset-0 w-full h-full pointer-events-none" {{ $plantilla?->imagenFondoPath() ? '' : 'hidden' }}>
                <p id="lienzo-vacio" class="absolute inset-0 flex items-center justify-center text-sm text-gray-400 text-center px-4" {{ $plantilla?->imagenFondoPath() ? 'hidden' : '' }}>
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
    Usa la imagen y la fuente que acabas de elegir; si no elegiste nuevas, las ya guardadas de esta plantilla.
</p>

<script>
    (function () {
        const TOKENS = @json(\App\Models\PlantillaDiploma::TOKENS);
        const TOKEN_QR = @json(\App\Models\PlantillaDiploma::TOKEN_QR);
        const URL_FUENTE = @json($plantilla?->fuentePath() ? route('admin.plantillas-diploma.fuente', $plantilla) : null);
        const FAMILIA_EDITOR = 'FuenteDiplomaEditor';
        let familia = "'DejaVu Sans', Verdana, sans-serif";
        // Con la fuente del diploma se usa UN solo archivo: el PDF no inventa
        // una negrita, así que el editor tampoco (font-synthesis: none).
        let fuentePropia = false;

        // Si esta página se recargó por un error de validación (por ejemplo
        // porque faltaba la imagen), se retoman los campos que el usuario ya
        // había colocado en ese intento (guardados en el input oculto por el
        // propio navegador al volver atrás) en vez de reiniciar desde los de
        // la plantilla guardada — si no, cada error de validación borraba en
        // silencio todo lo que se había ubicado.
        const campoJsonInputInicial = document.getElementById('campos_json').value;
        let campos = campoJsonInputInicial
            ? JSON.parse(campoJsonInputInicial)
            : @json($plantilla?->campos() ?? []);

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

        // El PDF se maqueta sobre una hoja de 1056 px de ancho (816 en vertical):
        // los tamaños se escalan al ancho real del lienzo para que lo que se ve
        // aquí sea lo que sale en el diploma.
        function escala() {
            const anchoPagina = selectorOrientacion.value === 'portrait' ? 816 : 1056;
            return (lienzo.getBoundingClientRect().width || anchoPagina) / anchoPagina;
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
                + `font-family:${familia}; ${fuentePropia ? 'font-synthesis:none;' : ''} text-align:${campo.alineacion}; width:90%; cursor:move; white-space:nowrap;`;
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
            campos.push(token === TOKEN_QR
                ? { token, top: 80, left: 80, tamano: 90, color: '#000000', negrita: false, alineacion: 'center' }
                : { token, top: 50, left: 50, tamano: 24, color: '#181D5E', negrita: false, alineacion: 'center' });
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
                fila.innerHTML = `
                    <div class="flex items-center justify-between">
                        <span class="font-medium">${TOKENS[campo.token] || campo.token}</span>
                        <button type="button" data-accion="quitar" class="text-red-500 hover:underline">Quitar</button>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap">
                        ${campo.token === TOKEN_QR
                            ? `<label>Lado (px) <input type="number" data-campo="tamano" min="40" max="300" value="${campo.tamano}" class="w-16 rounded border-gray-300 text-xs"></label>
                               <label>Color <input type="color" data-campo="color" value="${campo.color}" class="align-middle"></label>
                               <span class="text-gray-400 w-full">Cada diploma lleva su propio QR, que abre su página de verificación.</span>`
                            : `<label>Tamaño <input type="number" data-campo="tamano" min="8" max="96" value="${campo.tamano}" class="w-14 rounded border-gray-300 text-xs"></label>
                               <label>Color <input type="color" data-campo="color" value="${campo.color}" class="align-middle"></label>
                               <label title="${fuentePropia ? 'Con la fuente del diploma el texto sale tal cual es esa fuente' : ''}" ${fuentePropia ? 'style="opacity:.45"' : ''}><input type="checkbox" data-campo="negrita" ${campo.negrita ? 'checked' : ''} ${fuentePropia ? 'disabled' : ''}> Negrita</label>
                               <select data-campo="alineacion" class="rounded border-gray-300 text-xs">
                                   <option value="left" ${campo.alineacion === 'left' ? 'selected' : ''}>Izquierda</option>
                                   <option value="center" ${campo.alineacion === 'center' ? 'selected' : ''}>Centro</option>
                                   <option value="right" ${campo.alineacion === 'right' ? 'selected' : ''}>Derecha</option>
                               </select>`}
                    </div>
                `;

                fila.querySelector('[data-accion="quitar"]').addEventListener('click', () => quitarCampo(indice));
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

        selectorOrientacion.addEventListener('change', () => { actualizarAspectoLienzo(); renderizarLienzo(); });
        window.addEventListener('resize', renderizarLienzo);

        // ---- Tipografía: se carga en el navegador para ver los campos con ella ----
        const inputFuente = document.getElementById('input-fuente');
        const muestraFuente = document.getElementById('fuente-muestra');
        const quitarFuente = document.getElementById('quitar-fuente');
        let fuenteGuardada = null;

        async function usarFuente(origen) {
            try {
                const cara = new FontFace(FAMILIA_EDITOR + Date.now(), origen);
                await cara.load();
                document.fonts.add(cara);
                familia = `'${cara.family}', 'DejaVu Sans', sans-serif`;
                fuentePropia = true;
                muestraFuente.style.fontFamily = familia;
                muestraFuente.hidden = false;
                renderizarLienzo();
                renderizarLista();
                return cara.family;
            } catch (e) {
                muestraFuente.hidden = true;
                return null;
            }
        }

        function usarGenerica() {
            familia = "'DejaVu Sans', Verdana, sans-serif";
            fuentePropia = false;
            muestraFuente.hidden = true;
            renderizarLienzo();
            renderizarLista();
        }

        inputFuente.addEventListener('change', async () => {
            const archivo = inputFuente.files[0];
            if (! archivo) { fuenteGuardada ? usarFuente(`url(${URL_FUENTE})`) : usarGenerica(); return; }
            if (quitarFuente) quitarFuente.checked = false;
            usarFuente(await archivo.arrayBuffer());
        });
        quitarFuente?.addEventListener('change', () => {
            if (quitarFuente.checked) { inputFuente.value = ''; usarGenerica(); } else if (URL_FUENTE) { usarFuente(`url(${URL_FUENTE})`); }
        });

        actualizarAspectoLienzo();
        renderizarTodo();
        if (URL_FUENTE) usarFuente(`url(${URL_FUENTE})`).then((f) => { fuenteGuardada = f; });
        // El lienzo cambia de tamaño cuando carga la imagen: reajustar la escala.
        imagenPreview.addEventListener('load', renderizarLienzo);
    })();
</script>
