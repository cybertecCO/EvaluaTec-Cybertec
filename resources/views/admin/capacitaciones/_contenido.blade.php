{{--
    Videos y materiales de la capacitación, DENTRO del formulario único de
    crear/editar: se pueden sumar varios videos y varios archivos y todo se
    guarda junto con los datos y la miniatura en un solo "Guardar" (antes cada
    cosa recargaba la página y se perdía lo que no se había guardado).

    Lo ya guardado se lista arriba; sus botones (subir, bajar, quitar) apuntan
    con el atributo form="" a formularios pequeños que viven FUERA de este
    (edit.blade.php), porque HTML no permite formularios anidados.
--}}
@php
    $capacitacion = $capacitacion ?? null;
    $videosGuardados = $capacitacion?->videos ?? collect();
    $materialesGuardados = $capacitacion?->materiales ?? collect();
    $videosViejos = array_values(old('videos_nuevos', []));
    // Tamaño máximo de todo el envío (post_max_size de PHP), para avisar en el
    // navegador antes de mandar algo que el servidor rechazaría completo.
    $limiteEnvio = (function () {
        $v = trim((string) ini_get('post_max_size'));
        $n = (float) $v;
        return (int) match (strtoupper(substr($v, -1))) { 'G' => $n * 1073741824, 'M' => $n * 1048576, 'K' => $n * 1024, default => $n };
    })();
@endphp

<div class="sm:col-span-2 mt-2 space-y-6" id="contenido-capacitacion" data-limite-envio="{{ $limiteEnvio }}">

    {{-- ====================== Videos ====================== --}}
    <section class="border border-gray-200 rounded-lg p-4">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div>
                <h2 class="text-sm font-semibold text-gray-700">Videos de YouTube <span class="text-gray-400 font-normal">({{ $videosGuardados->count() }} guardados)</span></h2>
                <p class="text-xs text-gray-500">Agrega todos los que quieras; se guardan al darle <strong>Guardar</strong>.</p>
            </div>
            <button type="button" id="agregar-video" class="adm-btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Agregar video
            </button>
        </div>

        @if ($videosGuardados->isNotEmpty())
            <ul class="space-y-2 mb-3">
                @foreach ($videosGuardados as $video)
                    <li class="flex items-center gap-3 border border-gray-100 rounded-md px-3 py-2">
                        <img src="https://img.youtube.com/vi/{{ $video->youtube_video_id }}/mqdefault.jpg" alt="" loading="lazy"
                             class="w-24 aspect-video object-cover rounded shrink-0" style="background:#111">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium truncate">{{ $video->titulo }}</p>
                            <p class="text-xs text-gray-500">
                                {{ $video->obligatorio ? 'Obligatorio' : 'Opcional' }} · mínimo {{ $video->porcentaje_minimo_reproduccion }}%
                            </p>
                        </div>
                        <div class="flex items-center gap-2 text-xs shrink-0">
                            <button type="submit" form="f-video-{{ $video->id }}-subir" class="text-gray-500 hover:text-cybertec-blue" title="Subir" aria-label="Subir">↑</button>
                            <button type="submit" form="f-video-{{ $video->id }}-bajar" class="text-gray-500 hover:text-cybertec-blue" title="Bajar" aria-label="Bajar">↓</button>
                            <button type="submit" form="f-video-{{ $video->id }}-quitar" class="text-red-600 hover:underline">Quitar</button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        <div id="videos-nuevos" class="space-y-2"></div>
        <p id="videos-vacio" class="text-xs text-gray-400" @if ($videosGuardados->isNotEmpty()) hidden @endif>Todavía no hay videos.</p>

        <template id="tpl-video">
            <div class="video-nuevo border border-dashed border-gray-300 rounded-md p-3" style="border-color: rgba(165,133,255,.45)">
                <div class="flex flex-col sm:flex-row gap-3">
                    <div class="video-miniatura w-full sm:w-32 aspect-video rounded shrink-0 grid place-items-center text-xs text-gray-400" style="background:#0b0a1c">
                        <span class="video-miniatura-texto">Sin enlace</span>
                        <img alt="" hidden class="w-full h-full object-cover rounded">
                    </div>
                    <div class="flex-1 grid grid-cols-1 sm:grid-cols-6 gap-2">
                        <input type="text" data-campo="titulo" placeholder="Título del video" maxlength="255"
                               class="sm:col-span-3 rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                        <input type="text" inputmode="url" data-campo="youtube_url" placeholder="https://www.youtube.com/watch?v=..."
                               class="sm:col-span-3 rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                        <label class="sm:col-span-3 flex items-center gap-2 text-xs text-gray-600">
                            % mínimo visto
                            <input type="number" data-campo="porcentaje" min="1" max="100" value="80"
                                   class="w-20 rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                        </label>
                        <label class="sm:col-span-2 flex items-center gap-2 text-sm text-gray-600">
                            <input type="checkbox" data-campo="obligatorio" value="1" checked class="rounded border-gray-300">
                            Obligatorio
                        </label>
                        <div class="sm:col-span-1 flex sm:justify-end items-center">
                            <button type="button" class="quitar-fila text-xs text-red-600 hover:underline">Quitar</button>
                        </div>
                    </div>
                </div>
                <p class="fila-error text-xs mt-2" style="color:#f87171" hidden></p>
            </div>
        </template>
    </section>

    {{-- ====================== Materiales ====================== --}}
    <section class="border border-gray-200 rounded-lg p-4" id="zona-materiales">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div>
                <h2 class="text-sm font-semibold text-gray-700">Materiales <span class="text-gray-400 font-normal">({{ $materialesGuardados->count() }} guardados)</span></h2>
                <p class="text-xs text-gray-500">Documentos, diapositivas y fotografías descargables. Puedes elegir <strong>varios archivos a la vez</strong> o arrastrarlos aquí.</p>
            </div>
            <label class="adm-btn" style="cursor:pointer">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5M5 20h14"/></svg>
                Elegir archivos
                <input type="file" id="elegir-materiales" multiple accept=".pdf,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.bmp" class="sr-only">
            </label>
        </div>

        @if ($materialesGuardados->isNotEmpty())
            <ul class="space-y-2 mb-3">
                @foreach ($materialesGuardados as $material)
                    <li class="flex items-center gap-3 border border-gray-100 rounded-md px-3 py-2">
                        <span class="w-9 h-9 grid place-items-center rounded-md text-[10px] font-bold shrink-0" style="background:#f3f4f6;color:#374151">{{ strtoupper($material->extension) }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium truncate">{{ $material->titulo }}</p>
                            <p class="text-xs text-gray-500 truncate">
                                {{ $material->nombre_original }} · {{ $material->tamanoLegible() }} · {{ $material->obligatorio ? 'Obligatorio' : 'Opcional' }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2 text-xs shrink-0">
                            <button type="submit" form="f-material-{{ $material->id }}-subir" class="text-gray-500 hover:text-cybertec-blue" title="Subir" aria-label="Subir">↑</button>
                            <button type="submit" form="f-material-{{ $material->id }}-bajar" class="text-gray-500 hover:text-cybertec-blue" title="Bajar" aria-label="Bajar">↓</button>
                            <button type="submit" form="f-material-{{ $material->id }}-quitar" class="text-red-600 hover:underline">Quitar</button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        <div id="materiales-nuevos" class="space-y-2"></div>
        <div id="materiales-vacio" class="rounded-md border-2 border-dashed border-gray-300 px-4 py-6 text-center text-xs text-gray-400"
             @if ($materialesGuardados->isNotEmpty()) hidden @endif>
            Arrastra archivos aquí o usa <strong>Elegir archivos</strong>.
        </div>
        @if (old('_token') && ! $errors->isEmpty())
            <p class="text-xs mt-2" style="color:#fbbf24">Si habías elegido archivos, vuelve a elegirlos: el navegador no los conserva al mostrar un error.</p>
        @endif
        <p class="text-xs text-gray-400 mt-2">
            PDF, PowerPoint e imágenes (JPG, PNG, GIF, BMP). Máximo 20 MB por archivo y
            <span id="limite-envio-texto">{{ round($limiteEnvio / 1048576) }} MB</span> entre todos los de un mismo guardado.
            Los documentos deben subirse en PDF para poder verse en línea.
        </p>
        <p id="materiales-total" class="text-xs text-gray-500 mt-1" hidden></p>

        <template id="tpl-material">
            <div class="material-nuevo border border-dashed rounded-md p-3" style="border-color: rgba(165,133,255,.45)">
                <div class="flex flex-col sm:flex-row gap-3 sm:items-center">
                    <div class="material-marco relative w-full sm:w-32 aspect-video rounded overflow-hidden shrink-0" style="background:#f3f4f6">
                        <img alt="" hidden class="absolute inset-0 w-full h-full object-contain">
                        <span class="material-ext absolute inset-0 grid place-items-center text-xs font-bold" style="color:#374151" hidden></span>
                        <span class="ampliable__lupa" aria-hidden="true" hidden>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.2-4.2M11 8.5v5M8.5 11h5"/></svg>
                        </span>
                    </div>
                    <div class="flex-1 min-w-0 grid grid-cols-1 sm:grid-cols-6 gap-2 items-center">
                        <input type="text" data-campo="titulo" placeholder="Título" maxlength="255"
                               class="sm:col-span-4 rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                        <label class="sm:col-span-1 flex items-center gap-2 text-sm text-gray-600">
                            <input type="checkbox" data-campo="obligatorio" value="1" class="rounded border-gray-300">
                            Obligatorio
                        </label>
                        <div class="sm:col-span-1 flex sm:justify-end">
                            <button type="button" class="quitar-fila text-xs text-red-600 hover:underline">Quitar</button>
                        </div>
                        <p class="material-info sm:col-span-6 text-xs text-gray-500 truncate"></p>
                    </div>
                </div>
                <input type="file" data-campo="archivo" hidden>
            </div>
        </template>
    </section>
</div>

<script>
    (function () {
        const raiz = document.getElementById('contenido-capacitacion');
        const form = raiz.closest('form');
        const LIMITE_ENVIO = parseInt(raiz.dataset.limiteEnvio, 10) || 0;
        const MAX_ARCHIVO = 20 * 1024 * 1024;
        const EXT = {
            pdf: ['pdf', 'Documento PDF'], ppt: ['ppt', 'PowerPoint'], pptx: ['ppt', 'PowerPoint'],
            jpg: ['imagen', 'Fotografía'], jpeg: ['imagen', 'Fotografía'], png: ['imagen', 'Fotografía'],
            gif: ['imagen', 'Fotografía'], bmp: ['imagen', 'Fotografía'],
        };
        const idYoutube = (url) => (String(url).match(/(?:v=|\/embed\/|\/shorts\/|youtu\.be\/)([A-Za-z0-9_-]{11})/) || [])[1] || null;
        const peso = (b) => b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB';

        // ---------- Videos ----------
        const listaVideos = document.getElementById('videos-nuevos');
        const tplVideo = document.getElementById('tpl-video');
        const videosVacio = document.getElementById('videos-vacio');

        function renumerar(lista, prefijo) {
            [...lista.children].forEach((fila, i) => {
                fila.querySelectorAll('[data-campo]').forEach((el) => { el.name = `${prefijo}[${i}][${el.dataset.campo}]`; });
            });
        }

        function actualizarMiniaturaVideo(fila) {
            const url = fila.querySelector('[data-campo="youtube_url"]').value.trim();
            const id = idYoutube(url);
            const img = fila.querySelector('.video-miniatura img');
            const texto = fila.querySelector('.video-miniatura-texto');
            img.hidden = ! id;
            texto.hidden = !! id;
            texto.textContent = url ? 'Enlace no reconocido' : 'Sin enlace';
            texto.style.color = url && ! id ? '#f87171' : '';
            if (id) img.src = `https://img.youtube.com/vi/${id}/mqdefault.jpg`;
        }

        function agregarVideo(valores = {}) {
            const fila = tplVideo.content.firstElementChild.cloneNode(true);
            for (const [campo, valor] of Object.entries(valores)) {
                const el = fila.querySelector(`[data-campo="${campo}"]`);
                if (! el) continue;
                if (el.type === 'checkbox') el.checked = ['1', 1, true, 'on'].includes(valor); else el.value = valor ?? '';
            }
            if (valores.titulo !== undefined && valores.obligatorio === undefined) fila.querySelector('[data-campo="obligatorio"]').checked = false;
            fila.querySelector('[data-campo="youtube_url"]').addEventListener('input', () => actualizarMiniaturaVideo(fila));
            fila.querySelector('.quitar-fila').addEventListener('click', () => { fila.remove(); renumerar(listaVideos, 'videos_nuevos'); videosVacio.hidden = listaVideos.children.length > 0 || {{ $videosGuardados->isNotEmpty() ? 'true' : 'false' }}; });
            listaVideos.appendChild(fila);
            renumerar(listaVideos, 'videos_nuevos');
            actualizarMiniaturaVideo(fila);
            videosVacio.hidden = true;
            return fila;
        }

        document.getElementById('agregar-video').addEventListener('click', () => {
            agregarVideo().querySelector('[data-campo="titulo"]').focus();
        });

        // Lo escrito vuelve si el servidor respondió con un error.
        @json($videosViejos).forEach((v) => agregarVideo(v));

        // ---------- Materiales ----------
        const listaMateriales = document.getElementById('materiales-nuevos');
        const tplMaterial = document.getElementById('tpl-material');
        const materialesVacio = document.getElementById('materiales-vacio');
        const total = document.getElementById('materiales-total');
        const hayGuardados = {{ $materialesGuardados->isNotEmpty() ? 'true' : 'false' }};
        const errorGeneral = document.createElement('p');
        errorGeneral.className = 'text-xs mt-2';
        errorGeneral.style.color = '#f87171';
        errorGeneral.hidden = true;
        listaMateriales.after(errorGeneral);

        function tituloDesdeNombre(nombre) {
            const base = nombre.replace(/\.[^.]+$/, '').replace(/[\s_\-]+/g, ' ').trim() || 'Material';
            return base.charAt(0).toUpperCase() + base.slice(1);
        }

        function actualizarTotal() {
            const bytes = [...listaMateriales.querySelectorAll('[data-campo="archivo"]')].reduce((s, el) => s + (el.files[0]?.size || 0), 0);
            const n = listaMateriales.children.length;
            total.hidden = n === 0;
            total.textContent = `${n} ${n === 1 ? 'archivo nuevo' : 'archivos nuevos'} · ${peso(bytes)} en total`;
            total.style.color = LIMITE_ENVIO && bytes > LIMITE_ENVIO * 0.95 ? '#f87171' : '';
            materialesVacio.hidden = n > 0 || hayGuardados;
            return bytes;
        }

        function agregarMaterial(archivo) {
            const ext = (archivo.name.split('.').pop() || '').toLowerCase();
            const tipo = EXT[ext];
            if (! tipo) return `“${archivo.name}”: formato no admitido.`;
            if (archivo.size > MAX_ARCHIVO) return `“${archivo.name}” pesa ${peso(archivo.size)}; el máximo es 20 MB.`;

            const fila = tplMaterial.content.firstElementChild.cloneNode(true);
            const entrada = fila.querySelector('[data-campo="archivo"]');
            const dt = new DataTransfer();
            dt.items.add(archivo);
            entrada.files = dt.files;

            fila.querySelector('[data-campo="titulo"]').value = tituloDesdeNombre(archivo.name);
            fila.querySelector('.material-info').textContent = `${archivo.name} · ${tipo[1]} · ${peso(archivo.size)}`;

            const marco = fila.querySelector('.material-marco');
            let url = null;
            if (tipo[0] === 'ppt') {
                const e = fila.querySelector('.material-ext'); e.hidden = false; e.textContent = ext.toUpperCase();
            } else {
                url = URL.createObjectURL(archivo);
                if (tipo[0] === 'imagen') { const img = marco.querySelector('img'); img.src = url; img.hidden = false; }
                else { const e = fila.querySelector('.material-ext'); e.hidden = false; e.textContent = 'PDF'; }
                marco.classList.add('ampliable');
                marco.setAttribute('role', 'button');
                marco.tabIndex = 0;
                marco.setAttribute('aria-label', 'Ver ' + archivo.name + ' en grande');
                marco.querySelector('.ampliable__lupa').hidden = false;
                const abrir = () => window.abrirVisor({ url, tipo: tipo[0] === 'pdf' ? 'pdf' : 'imagen', titulo: archivo.name });
                marco.addEventListener('click', abrir);
                marco.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); abrir(); } });
            }

            fila.querySelector('.quitar-fila').addEventListener('click', () => {
                if (url) URL.revokeObjectURL(url);
                fila.remove();
                renumerar(listaMateriales, 'materiales_nuevos');
                actualizarTotal();
            });

            listaMateriales.appendChild(fila);
            renumerar(listaMateriales, 'materiales_nuevos');
            return null;
        }

        function recibirArchivos(archivos) {
            const problemas = [...archivos].map(agregarMaterial).filter(Boolean);
            errorGeneral.hidden = problemas.length === 0;
            errorGeneral.textContent = problemas.join(' ');
            actualizarTotal();
        }

        const selector = document.getElementById('elegir-materiales');
        selector.addEventListener('change', () => { recibirArchivos(selector.files); selector.value = ''; });

        const zona = document.getElementById('zona-materiales');
        ['dragenter', 'dragover'].forEach((t) => zona.addEventListener(t, (e) => { e.preventDefault(); zona.style.borderColor = '#a585ff'; }));
        ['dragleave', 'drop'].forEach((t) => zona.addEventListener(t, (e) => { e.preventDefault(); zona.style.borderColor = ''; }));
        zona.addEventListener('drop', (e) => recibirArchivos(e.dataTransfer.files));

        // ---------- Antes de enviar: revisar todo en el navegador ----------
        let cambios = false;
        let permitirSalida = false;
        form.addEventListener('input', () => { cambios = true; });
        form.addEventListener('change', () => { cambios = true; });

        form.addEventListener('submit', (e) => {
            let primerError = null;
            [...listaVideos.children].forEach((fila, i) => {
                const titulo = fila.querySelector('[data-campo="titulo"]').value.trim();
                const url = fila.querySelector('[data-campo="youtube_url"]').value.trim();
                const err = fila.querySelector('.fila-error');
                let msg = '';
                if (! titulo && ! url) msg = '';
                else if (! titulo) msg = 'Falta el título.';
                else if (! idYoutube(url)) msg = url ? 'No se reconoce un video de YouTube en ese enlace.' : 'Falta el enlace de YouTube.';
                err.textContent = msg;
                err.hidden = ! msg;
                if (msg && ! primerError) primerError = fila;
            });

            const bytes = actualizarTotal();
            if (LIMITE_ENVIO && bytes > LIMITE_ENVIO * 0.95) {
                errorGeneral.hidden = false;
                errorGeneral.textContent = `Los archivos nuevos suman ${peso(bytes)}; en un mismo guardado caben hasta ${peso(LIMITE_ENVIO * 0.95)}. Quita alguno y súbelo en un segundo guardado.`;
                primerError = primerError || errorGeneral;
            }

            if (primerError) {
                e.preventDefault();
                primerError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }

            cambios = false;
            permitirSalida = true; // es el guardado: sin aviso de "cambios sin guardar"
            const boton = form.querySelector('button[type="submit"]:not([form])');
            if (boton && listaMateriales.children.length) { boton.disabled = true; boton.textContent = 'Subiendo archivos…'; }
        });

        // Aviso si se intenta salir (o usar subir/bajar/quitar) con algo sin guardar.
        const hayPendientes = () => cambios || listaVideos.children.length > 0 || listaMateriales.children.length > 0;
        window.addEventListener('beforeunload', (e) => {
            if (! permitirSalida && hayPendientes()) { e.preventDefault(); e.returnValue = ''; }
        });
        document.querySelectorAll('button[form^="f-video-"], button[form^="f-material-"]').forEach((b) => {
            b.addEventListener('click', (e) => {
                if (! hayPendientes()) return;
                if (! confirm('Tienes cambios sin guardar en esta página y se perderán. ¿Continuar de todos modos?')) {
                    e.preventDefault();
                    return;
                }
                // Ya confirmó: que el aviso del navegador no vuelva a preguntar.
                permitirSalida = true;
                setTimeout(() => { permitirSalida = false; }, 1500);
            });
        });
    })();
</script>
