@extends('layouts.portal')

@section('titulo', $intento->evaluacion->nombre)
@section('kicker', 'Evaluación en curso')

@php
    $total = $intento->preguntas->count();
    $respondidas = $intento->preguntas->filter(fn ($p) => $p->respuesta)->count();
    $permiteRegresar = (bool) $intento->evaluacion->permite_regresar;
@endphp

@section('contenido')
    <form method="POST" action="{{ route('participante.intentos.entregar', $intento) }}" id="form-entregar" class="exam" data-exam>
        @csrf

        {{-- Barra fija: avance de respuestas y tiempo restante. --}}
        <div class="exam-bar glass">
            <div class="exam-bar-title">
                <small>Intento {{ $intento->numero_intento }} · {{ $total }} {{ $total === 1 ? 'pregunta' : 'preguntas' }}</small>
                <strong>{{ $intento->evaluacion->nombre }}</strong>
            </div>
            <div class="exam-bar-progress">
                <span><strong data-respondidas>{{ $respondidas }}</strong> de {{ $total }} respondidas</span>
                <span class="bar"><span class="bar-fill" data-respondidas-bar style="--avance: {{ $total ? round($respondidas / $total * 100) : 0 }}"></span></span>
            </div>
            @if ($intento->evaluacion->tiempo_limite_minutos)
                <span class="timer" id="cronometro" data-segundos="{{ $intento->segundosRestantes() }}" role="timer" aria-live="off">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 1.5M9 2h6"/></svg>
                    <span data-timer-text>--:--</span>
                </span>
            @endif
        </div>

        @unless ($permiteRegresar)
            <div class="callout is-warn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l9.5 17h-19z"/><path d="M12 10v4M12 17h.01"/></svg>
                <p>En esta evaluación <strong>no podrás cambiar una respuesta después de elegirla</strong>. Lee con calma antes de responder.</p>
            </div>
        @endunless

        <div class="questions">
            @foreach ($intento->preguntas as $intentoPregunta)
                @php($respuesta = $intentoPregunta->respuesta)
                @php($multiple = $intentoPregunta->tipo_congelado === 'multiple')
                @php($bloqueada = $respuesta && ! $permiteRegresar)
                {{-- Múltiple sin poder regresar: cada respuesta se bloquea al guardarse,
                     así que se confirma con un botón (si no, la 1.ª casilla la cerraba). --}}
                @php($confirmar = $multiple && ! $permiteRegresar)
                <fieldset @class(['question', 'glass', 'is-answered' => (bool) $respuesta]) data-pregunta="{{ $intentoPregunta->id }}" @disabled($bloqueada)>
                    <legend class="question-head">
                        <span class="question-num">{{ $loop->iteration }}</span>
                        <span class="question-text">{{ $intentoPregunta->pregunta_texto_congelado }}</span>
                    </legend>
                    <p class="question-hint">
                        @if ($confirmar)
                            Puedes elegir <strong>varias</strong> respuestas. Cuando termines, pulsa <strong>Confirmar respuesta</strong>.
                        @else
                            {{ $multiple ? 'Puedes elegir varias respuestas.' : 'Elige una respuesta.' }}
                        @endif
                    </p>

                    <div class="options">
                        @foreach ($intentoPregunta->opciones_congeladas as $opcion)
                            <label class="option">
                                <input type="{{ $multiple ? 'checkbox' : 'radio' }}"
                                    name="opcion-{{ $intentoPregunta->id }}"
                                    value="{{ $opcion['id'] }}"
                                    data-intento-pregunta="{{ $intentoPregunta->id }}"
                                    class="respuesta-input"
                                    @checked($respuesta && in_array($opcion['id'], $respuesta->idsSeleccionados()))>
                                <span @class(['option-mark', 'is-square' => $multiple]) aria-hidden="true"></span>
                                <span class="option-text">{{ $opcion['texto'] }}</span>
                            </label>
                        @endforeach
                    </div>

                    @if ($confirmar && ! $bloqueada)
                        <button type="button" class="btn btn-primary btn-glow question-confirm" data-confirmar="{{ $intentoPregunta->id }}" disabled>
                            Confirmar respuesta
                        </button>
                    @endif

                    <p class="question-state" data-estado-pregunta="{{ $intentoPregunta->id }}" aria-live="polite">
                        @if ($respuesta)
                            <span class="state-ok">Respuesta guardada</span>
                        @endif
                    </p>
                </fieldset>
            @endforeach
        </div>

        <div class="exam-submit glass">
            <div>
                <strong data-resumen-entrega>{{ $respondidas === $total ? '¡Respondiste todas las preguntas!' : 'Te faltan '.($total - $respondidas).' por responder' }}</strong>
                <p>Cuando entregues no podrás seguir respondiendo. Verás tu resultado de inmediato.</p>
            </div>
            <button type="submit" class="btn btn-primary btn-glow">
                Entregar evaluación
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </button>
        </div>
    </form>

    <script>
        (function () {
            const CSRF_TOKEN = @json(csrf_token());
            const URL_RESPONDER_BASE = @json(route('participante.intentos.mostrar', $intento)) + '/preguntas/';
            const PERMITE_REGRESAR = @json($permiteRegresar);
            const TOTAL = {{ $total }};
            const form = document.getElementById('form-entregar');
            const pendientes = new Set(); // guardados en vuelo: no se entrega hasta que terminen
            let entregando = false;

            function estado(id, html) {
                const el = document.querySelector(`[data-estado-pregunta="${id}"]`);
                if (el) el.innerHTML = html;
            }

            function actualizarResumen() {
                const hechas = document.querySelectorAll('.question.is-answered').length;
                document.querySelector('[data-respondidas]').textContent = hechas;
                document.querySelector('[data-respondidas-bar]').style.setProperty('--avance', TOTAL ? Math.round(hechas / TOTAL * 100) : 0);
                document.querySelector('[data-resumen-entrega]').textContent = hechas === TOTAL
                    ? '¡Respondiste todas las preguntas!'
                    : `Te faltan ${TOTAL - hechas} por responder`;
                return hechas;
            }

            function guardar(id) {
                const tarjeta = document.querySelector(`[data-pregunta="${id}"]`);
                const valores = [...tarjeta.querySelectorAll('.respuesta-input:checked')].map((el) => parseInt(el.value, 10));

                if (valores.length === 0) {
                    estado(id, '<span class="state-warn">Elige al menos una opción.</span>');
                    return;
                }

                estado(id, '<span class="state-saving">Guardando…</span>');
                const peticion = fetch(`${URL_RESPONDER_BASE}${id}/responder`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                    body: JSON.stringify({ opciones: valores }),
                })
                    .then((r) => r.json().catch(() => ({})).then((data) => ({ ok: r.ok && data.ok, data })))
                    .then(({ ok, data }) => {
                        if (ok) {
                            tarjeta.classList.add('is-answered');
                            estado(id, '<span class="state-ok">Respuesta guardada</span>');
                            if (!PERMITE_REGRESAR) tarjeta.disabled = true;
                            porConfirmar(id)?.remove();
                            actualizarResumen();
                        } else {
                            estado(id, `<span class="state-error">${data.mensaje || data.message || 'No se pudo guardar.'}</span>`);
                            const b = porConfirmar(id); if (b) b.disabled = false;
                        }
                    })
                    .catch(() => {
                        estado(id, '<span class="state-error">Sin conexión. <button type="button" class="link-btn" data-reintentar="' + id + '">Reintentar</button></span>');
                    })
                    .finally(() => pendientes.delete(peticion));
                pendientes.add(peticion);
            }

            // Preguntas que se confirman con botón (múltiple sin poder regresar).
            const porConfirmar = (id) => document.querySelector(`[data-confirmar="${id}"]`);

            document.querySelectorAll('.respuesta-input').forEach((input) => {
                input.addEventListener('change', () => {
                    const id = input.dataset.intentoPregunta;
                    const boton = porConfirmar(id);
                    if (boton) {
                        const marcadas = document.querySelectorAll(`[data-pregunta="${id}"] .respuesta-input:checked`).length;
                        boton.disabled = marcadas === 0;
                        estado(id, marcadas
                            ? `<span class="state-warn">${marcadas} ${marcadas === 1 ? 'seleccionada' : 'seleccionadas'} · falta confirmar</span>`
                            : '');
                        return;
                    }
                    guardar(id);
                });
            });
            document.addEventListener('click', (e) => {
                const boton = e.target.closest('[data-reintentar]');
                if (boton) guardar(boton.dataset.reintentar);
                const confirmar = e.target.closest('[data-confirmar]');
                if (confirmar) {
                    confirmar.disabled = true;
                    guardar(confirmar.dataset.confirmar);
                }
            });

            // Antes de entregar: espera los guardados pendientes y avisa si faltan preguntas.
            form.addEventListener('submit', async (e) => {
                if (entregando) return;
                e.preventDefault();
                document.querySelectorAll('[data-confirmar]').forEach((b) => {
                    if (document.querySelector(`[data-pregunta="${b.dataset.confirmar}"] .respuesta-input:checked`)) guardar(b.dataset.confirmar);
                });
                await Promise.allSettled([...pendientes]);
                const faltan = TOTAL - actualizarResumen();
                const mensaje = faltan > 0
                    ? `Te faltan ${faltan} ${faltan === 1 ? 'pregunta' : 'preguntas'} por responder (contarán como incorrectas). ¿Entregar de todas formas?`
                    : '¿Entregar la evaluación? No podrás seguir respondiendo.';
                if (!confirm(mensaje)) return;
                entregando = true;
                form.submit();
            });

            // Cronómetro: cambia de color al acercarse el final y entrega solo al llegar a cero.
            const cronometro = document.getElementById('cronometro');
            if (cronometro) {
                const texto = cronometro.querySelector('[data-timer-text]');
                const fin = Date.now() + parseInt(cronometro.dataset.segundos, 10) * 1000;
                const formatear = (s) => `${String(Math.floor(s / 60)).padStart(2, '0')}:${String(s % 60).padStart(2, '0')}`;
                const tic = () => {
                    const restante = Math.max(0, Math.round((fin - Date.now()) / 1000));
                    texto.textContent = formatear(restante);
                    cronometro.classList.toggle('is-warn', restante <= 120 && restante > 30);
                    cronometro.classList.toggle('is-danger', restante <= 30);
                    if (restante <= 0) {
                        clearInterval(intervalo);
                        entregando = true;
                        Promise.allSettled([...pendientes]).then(() => form.submit());
                    }
                };
                const intervalo = setInterval(tic, 1000);
                tic();
            }
        })();
    </script>
@endsection
