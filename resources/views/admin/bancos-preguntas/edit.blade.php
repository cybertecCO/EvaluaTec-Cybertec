@extends('layouts.admin')

@section('titulo', 'Editar banco de preguntas')

@section('contenido')
    @php
        $preguntaVieja = old('enunciado') !== null || old('opciones') !== null ? [
            'tipo' => old('tipo'),
            'valor' => old('valor'),
            'categoria' => old('categoria'),
            'enunciado' => old('enunciado'),
            'explicacion' => old('explicacion'),
            'opciones' => array_values(old('opciones', [])),
        ] : null;
    @endphp
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">{{ $banco->nombre }}</h1>
        <span class="px-3 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-600">
            {{ $banco->preguntas->where('estado', 'activa')->count() }} pregunta(s) activa(s)
        </span>
    </div>

    <form method="POST" action="{{ route('admin.bancos-preguntas.update', $banco) }}"
          class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 mb-6">
        @csrf
        @method('PUT')
        @include('admin.bancos-preguntas._form', ['banco' => $banco, 'empresas' => $empresas])
    </form>

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 mb-6">
        <h2 class="text-sm font-semibold text-gray-700 mb-4">Preguntas ({{ $banco->preguntas->count() }})</h2>

        <div class="space-y-4 mb-8">
            @forelse ($banco->preguntas as $pregunta)
                <div class="border border-gray-100 rounded-md p-4 {{ $pregunta->estado === 'archivada' ? 'opacity-50' : '' }}">
                    <div class="flex items-start justify-between gap-4 mb-2">
                        <div>
                            <span class="text-xs uppercase text-gray-400">{{ str_replace('_', ' ', $pregunta->tipo) }}</span>
                            <p class="text-sm font-medium">{{ $pregunta->enunciado }}</p>
                        </div>
                        @can('update', $banco)
                            @if ($pregunta->estado !== 'archivada')
                                <form method="POST" action="{{ route('admin.bancos-preguntas.preguntas.destroy', [$banco, $pregunta]) }}"
                                      onsubmit="return confirm('¿Archivar esta pregunta?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline text-xs">Archivar</button>
                                </form>
                            @endif
                        @endcan
                    </div>
                    <ul class="text-xs text-gray-600 space-y-1 pl-4 list-disc">
                        @foreach ($pregunta->opciones as $opcion)
                            <li class="{{ $opcion->es_correcta ? 'text-green-700 font-medium' : '' }}">
                                {{ $opcion->texto }} @if ($opcion->es_correcta) (correcta) @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <p class="text-sm text-gray-400">Sin preguntas todavía.</p>
            @endforelse
        </div>

        @can('update', $banco)
        {{-- Nueva pregunta: cerrada por defecto detrás de "+ Nueva pregunta",
             para que sus campos obligatorios no "salten" cuando no se está
             creando una. Se abre sola si el servidor devolvió un error. La
             revisión es propia (novalidate) para decir exactamente qué falta. --}}
        <div x-data="preguntaForm(@js($preguntaVieja))" class="border-t border-gray-100 pt-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <button type="button" x-show="! abierto" @click="abrir()" class="adm-btn is-primary">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Nueva pregunta
                </button>
                <h3 x-show="abierto" x-cloak class="text-sm font-semibold text-gray-700">Nueva pregunta</h3>
                <a href="{{ route('admin.bancos-preguntas.preguntas.importar.formulario', $banco) }}"
                   class="text-xs text-cybertec-blue hover:underline">Importar preguntas desde Excel</a>
            </div>

            <form x-show="abierto" x-cloak x-ref="formulario" novalidate @submit="validar($event)"
                  method="POST" action="{{ route('admin.bancos-preguntas.preguntas.store', $banco) }}" class="mt-4">
                @csrf

                <div x-show="errores.length" x-cloak class="mb-4 rounded-md border px-3 py-2 text-sm"
                     style="border-color: rgba(248,113,113,.45); background: rgba(248,113,113,.08); color: #fca5a5" role="alert">
                    <p class="font-medium mb-1">Antes de agregar la pregunta:</p>
                    <ul class="list-disc pl-5 space-y-0.5">
                        <template x-for="error in errores" :key="error"><li x-text="error"></li></template>
                    </ul>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
                    <label class="text-xs text-gray-500">Tipo
                        <select name="tipo" x-model="tipo" @change="alTipoDeCambiar"
                            class="mt-1 w-full rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                            <option value="unica">Selección única</option>
                            <option value="multiple">Selección múltiple</option>
                            <option value="verdadero_falso">Verdadero / falso</option>
                        </select>
                    </label>
                    <label class="text-xs text-gray-500">Valor (puntos)
                        <input type="number" name="valor" min="1" x-model="valor"
                            class="mt-1 w-full rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                    </label>
                    <label class="text-xs text-gray-500">Categoría (opcional)
                        <input type="text" name="categoria" x-model="categoria"
                            class="mt-1 w-full rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                    </label>
                </div>

                <label class="block text-xs text-gray-500 mb-3">Enunciado *
                    <textarea name="enunciado" rows="2" x-model="enunciado" x-ref="enunciado" placeholder="Escribe la pregunta"
                        :style="marcado.enunciado ? 'border-color:#f87171' : ''"
                        class="mt-1 w-full rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue"></textarea>
                </label>

                <p class="text-xs text-gray-500 mb-1">
                    Opciones * — marca <span x-text="tipo === 'multiple' ? 'las correctas' : 'la correcta'"></span> con el círculo de la izquierda
                </p>
                <div class="space-y-2 mb-3">
                    <template x-for="(opcion, indice) in opciones" :key="opcion.clave">
                        <div class="flex items-center gap-2">
                            <input :type="tipo === 'multiple' ? 'checkbox' : 'radio'" name="marca_correcta" :checked="opcion.es_correcta"
                                @change="marcarCorrecta(indice, $event.target.checked)" :aria-label="'Opción ' + (indice + 1) + ' correcta'"
                                class="rounded border-gray-300">
                            <input type="text" :name="`opciones[${indice}][texto]`" x-model="opcion.texto"
                                :placeholder="'Opción ' + (indice + 1)" :readonly="tipo === 'verdadero_falso'"
                                :style="marcado.opciones.includes(indice) ? 'border-color:#f87171' : ''"
                                class="flex-1 rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                            <input type="hidden" :name="`opciones[${indice}][es_correcta]`" :value="opcion.es_correcta ? 1 : 0">
                            <span x-show="opcion.es_correcta" class="text-xs" style="color:#4ade80">Correcta</span>
                            <button type="button" @click="quitarOpcion(indice)" x-show="opciones.length > 2 && tipo !== 'verdadero_falso'"
                                class="text-red-600 text-xs">Quitar</button>
                        </div>
                    </template>
                </div>

                <button type="button" @click="agregarOpcion" x-show="tipo !== 'verdadero_falso'"
                    class="text-xs text-cybertec-blue hover:underline mb-4">+ Agregar opción</button>

                <textarea name="explicacion" rows="2" x-model="explicacion" placeholder="Explicación (opcional; se muestra al participante si la evaluación lo permite)"
                    class="w-full rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue mb-3"></textarea>

                <div class="flex items-center gap-3">
                    <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                        Agregar pregunta
                    </button>
                    <button type="button" @click="cancelar()" class="text-sm text-gray-500">Cancelar</button>
                </div>
            </form>
        </div>
        @endcan
    </div>

    {{-- Alpine.js vía CDN, igual que Tailwind: se compilará localmente antes
         de producción (ver docs/ARQUITECTURA.md). Controla el formulario
         dinámico de opciones sin necesitar un endpoint aparte. --}}
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <style>[x-cloak]{display:none !important}</style>
    <script>
        function preguntaForm(vieja) {
            let siguienteClave = 0;
            const opcion = (texto = '', es_correcta = false) => ({ texto, es_correcta, clave: siguienteClave++ });
            const nuevas = () => [opcion(), opcion()];

            return {
                // Si el servidor devolvió un error, se abre con lo que se había escrito.
                abierto: !! vieja,
                tipo: vieja?.tipo || 'unica',
                valor: vieja?.valor || 1,
                categoria: vieja?.categoria || '',
                enunciado: vieja?.enunciado || '',
                explicacion: vieja?.explicacion || '',
                opciones: vieja?.opciones?.length
                    ? vieja.opciones.map((o) => opcion(o.texto || '', ['1', 1, true].includes(o.es_correcta)))
                    : nuevas(),
                errores: [],
                marcado: { enunciado: false, opciones: [] },

                abrir() {
                    this.abierto = true;
                    this.$nextTick(() => this.$refs.enunciado.focus());
                },
                cancelar() {
                    this.abierto = false;
                    this.tipo = 'unica'; this.valor = 1; this.categoria = ''; this.enunciado = ''; this.explicacion = '';
                    this.opciones = nuevas();
                    this.errores = []; this.marcado = { enunciado: false, opciones: [] };
                },
                alTipoDeCambiar() {
                    if (this.tipo === 'verdadero_falso') {
                        this.opciones = [opcion('Verdadero'), opcion('Falso')];
                    } else if (this.tipo === 'unica') {
                        // Única: si había varias marcadas, deja solo la primera.
                        let vista = false;
                        this.opciones.forEach((o) => { if (o.es_correcta) { o.es_correcta = ! vista; vista = true; } });
                    }
                },
                agregarOpcion() {
                    this.opciones.push(opcion());
                },
                quitarOpcion(indice) {
                    this.opciones.splice(indice, 1);
                },
                marcarCorrecta(indice, marcada) {
                    if (this.tipo !== 'multiple') {
                        this.opciones.forEach((o, i) => { o.es_correcta = i === indice ? marcada : false; });
                    } else {
                        this.opciones[indice].es_correcta = marcada;
                    }
                },
                validar(evento) {
                    const errores = [];
                    const marcado = { enunciado: false, opciones: [] };

                    if (! this.enunciado.trim()) {
                        errores.push('Falta el enunciado de la pregunta.');
                        marcado.enunciado = true;
                    }
                    this.opciones.forEach((o, i) => {
                        if (! o.texto.trim()) {
                            errores.push(`La opción ${i + 1} está vacía: escríbele un texto o quítala.`);
                            marcado.opciones.push(i);
                        }
                    });
                    const correctas = this.opciones.filter((o) => o.es_correcta).length;
                    if (correctas === 0) {
                        errores.push(this.tipo === 'multiple'
                            ? 'Marca al menos una opción como correcta.'
                            : 'Marca cuál es la opción correcta.');
                    }
                    if (! (parseInt(this.valor, 10) >= 1)) {
                        errores.push('El valor debe ser de al menos 1 punto.');
                    }

                    this.errores = errores;
                    this.marcado = marcado;
                    if (errores.length) {
                        evento.preventDefault();
                        this.$nextTick(() => this.$refs.formulario.scrollIntoView({ behavior: 'smooth', block: 'start' }));
                    }
                },
            };
        }
    </script>
@endsection
