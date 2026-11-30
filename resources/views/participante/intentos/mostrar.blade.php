@extends('layouts.participante')

@section('titulo', $intento->evaluacion->nombre)

@section('contenido')
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-lg font-semibold text-cybertec-acento">{{ $intento->evaluacion->nombre }}</h1>
        @if ($intento->evaluacion->tiempo_limite_minutos)
            <span id="cronometro" data-segundos="{{ $intento->segundosRestantes() }}"
                class="text-sm font-mono bg-gray-100 rounded-full px-3 py-1"></span>
        @endif
    </div>

    <p class="text-xs text-gray-500 mb-6">
        Intento {{ $intento->numero_intento }} · {{ $intento->preguntas->count() }} pregunta(s)
        @unless ($intento->evaluacion->permite_regresar)
            · No podrás cambiar una respuesta después de guardarla.
        @endunless
    </p>

    <form method="POST" action="{{ route('participante.intentos.entregar', $intento) }}" id="form-entregar"
          onsubmit="return confirm('¿Entregar la evaluación? No podrás seguir respondiendo después.')">
        @csrf

        <div class="space-y-6 mb-6">
            @foreach ($intento->preguntas as $intentoPregunta)
                @php($respuesta = $intentoPregunta->respuesta)
                @php($multiple = $intentoPregunta->tipo_congelado === 'multiple')
                <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4" data-pregunta-card="{{ $intentoPregunta->id }}">
                    <p class="text-sm font-medium mb-3">{{ $loop->iteration }}. {{ $intentoPregunta->pregunta_texto_congelado }}</p>

                    <div class="space-y-2">
                        @foreach ($intentoPregunta->opciones_congeladas as $opcion)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="{{ $multiple ? 'checkbox' : 'radio' }}"
                                    name="opcion-{{ $intentoPregunta->id }}"
                                    value="{{ $opcion['id'] }}"
                                    data-intento-pregunta="{{ $intentoPregunta->id }}"
                                    class="respuesta-input rounded border-gray-300"
                                    @checked($respuesta && in_array($opcion['id'], $respuesta->idsSeleccionados()))
                                    @disabled($respuesta && ! $intento->evaluacion->permite_regresar)>
                                {{ $opcion['texto'] }}
                            </label>
                        @endforeach
                    </div>

                    <p class="text-xs mt-2" data-estado-pregunta="{{ $intentoPregunta->id }}">
                        @if ($respuesta)
                            <span class="text-green-600">Respuesta guardada.</span>
                        @endif
                    </p>
                </div>
            @endforeach
        </div>

        <button type="submit" class="bg-cybertec-acento hover:bg-cybertec-navy text-white text-sm px-6 py-2 rounded-md">
            Entregar evaluación
        </button>
    </form>

    <script>
        const CSRF_TOKEN = @json(csrf_token());
        const URL_RESPONDER_BASE = @json(route('participante.intentos.mostrar', $intento)) + '/preguntas/';

        function guardarRespuesta(intentoPreguntaId, valores) {
            fetch(`${URL_RESPONDER_BASE}${intentoPreguntaId}/responder`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                body: JSON.stringify({ opciones: valores }),
            })
                .then(r => r.json())
                .then(data => {
                    const estado = document.querySelector(`[data-estado-pregunta="${intentoPreguntaId}"]`);
                    if (!estado) return;
                    estado.innerHTML = data.ok
                        ? '<span class="text-green-600">Respuesta guardada.</span>'
                        : `<span class="text-red-600">${data.mensaje || 'No se pudo guardar.'}</span>`;
                });
        }

        document.querySelectorAll('.respuesta-input').forEach(input => {
            input.addEventListener('change', () => {
                const intentoPreguntaId = input.dataset.intentoPregunta;
                const seleccionados = Array.from(
                    document.querySelectorAll(`.respuesta-input[data-intento-pregunta="${intentoPreguntaId}"]:checked`)
                ).map(el => parseInt(el.value, 10));

                guardarRespuesta(intentoPreguntaId, seleccionados);
            });
        });

        @if ($intento->evaluacion->tiempo_limite_minutos)
            (function () {
                const span = document.getElementById('cronometro');
                let restante = parseInt(span.dataset.segundos, 10);

                function formatear(segundos) {
                    const m = Math.floor(segundos / 60).toString().padStart(2, '0');
                    const s = (segundos % 60).toString().padStart(2, '0');
                    return `${m}:${s}`;
                }

                span.textContent = formatear(Math.max(0, restante));

                const intervalo = setInterval(() => {
                    restante -= 1;
                    span.textContent = formatear(Math.max(0, restante));

                    if (restante <= 0) {
                        clearInterval(intervalo);
                        document.getElementById('form-entregar').submit();
                    }
                }, 1000);
            })();
        @endif
    </script>
@endsection
