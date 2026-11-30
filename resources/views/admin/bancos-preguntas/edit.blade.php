@extends('layouts.admin')

@section('titulo', 'Editar banco de preguntas')

@section('contenido')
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
        @include('admin.bancos-preguntas._form', ['banco' => $banco])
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
        <div class="flex items-center justify-between mb-2">
            <h3 class="text-xs font-semibold text-gray-500 uppercase">Agregar pregunta</h3>
            <a href="{{ route('admin.bancos-preguntas.preguntas.importar.formulario', $banco) }}"
               class="text-xs text-cybertec-blue hover:underline">Importar preguntas desde Excel</a>
        </div>
        <form method="POST" action="{{ route('admin.bancos-preguntas.preguntas.store', $banco) }}" x-data="preguntaForm()">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
                <select name="tipo" x-model="tipo" @change="alTipoDeCambiar" required
                    class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                    <option value="unica">Selección única</option>
                    <option value="multiple">Selección múltiple</option>
                    <option value="verdadero_falso">Verdadero / falso</option>
                </select>
                <input type="number" name="valor" min="1" value="1" placeholder="Valor (puntos)"
                    class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                <input type="text" name="categoria" placeholder="Categoría (opcional)"
                    class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
            </div>

            <textarea name="enunciado" rows="2" required placeholder="Enunciado de la pregunta"
                class="w-full rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue mb-3"></textarea>

            <div class="space-y-2 mb-3">
                <template x-for="(opcion, indice) in opciones" :key="indice">
                    <div class="flex items-center gap-2">
                        <input :type="tipo === 'multiple' ? 'checkbox' : 'radio'" name="opciones_correctas[]" :value="indice"
                            @change="marcarCorrecta(indice, $event.target.checked)" class="rounded border-gray-300">
                        <input type="text" :name="`opciones[${indice}][texto]`" x-model="opcion.texto" required
                            placeholder="Texto de la opción"
                            class="flex-1 rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                        <input type="hidden" :name="`opciones[${indice}][es_correcta]`" :value="opcion.es_correcta ? 1 : 0">
                        <button type="button" @click="quitarOpcion(indice)" x-show="opciones.length > 2"
                            class="text-red-600 text-xs">Quitar</button>
                    </div>
                </template>
            </div>

            <button type="button" @click="agregarOpcion" x-show="tipo !== 'verdadero_falso'"
                class="text-xs text-cybertec-blue hover:underline mb-4">+ Agregar opción</button>

            <textarea name="explicacion" rows="2" placeholder="Explicación (se muestra al participante si la evaluación lo permite)"
                class="w-full rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue mb-3"></textarea>

            <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                Agregar pregunta
            </button>
        </form>
        @endcan
    </div>

    {{-- Alpine.js vía CDN, igual que Tailwind: se compilará localmente antes
         de producción (ver docs/ARQUITECTURA.md). Controla el formulario
         dinámico de opciones sin necesitar un endpoint aparte. --}}
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <script>
        function preguntaForm() {
            return {
                tipo: 'unica',
                opciones: [
                    { texto: '', es_correcta: false },
                    { texto: '', es_correcta: false },
                ],
                alTipoDeCambiar() {
                    if (this.tipo === 'verdadero_falso') {
                        this.opciones = [
                            { texto: 'Verdadero', es_correcta: false },
                            { texto: 'Falso', es_correcta: false },
                        ];
                    }
                    if (this.tipo === 'unica') {
                        this.opciones.forEach((o, i) => { if (i > 0) o.es_correcta = false; });
                    }
                },
                agregarOpcion() {
                    this.opciones.push({ texto: '', es_correcta: false });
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
            };
        }
    </script>
@endsection
