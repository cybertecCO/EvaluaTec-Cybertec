@extends('layouts.portal')

@section('titulo', 'Mis diplomas')

@section('contenido')
    <header class="page-head">
        <div>
            <h1>Mis diplomas</h1>
            <p>Cada diploma tiene un código único que cualquiera puede verificar en línea.</p>
        </div>
        @if ($certificados->isNotEmpty())
            <div class="page-head-stat">
                <strong>{{ $certificados->count() }}</strong>
                <span>{{ $certificados->count() === 1 ? 'diploma' : 'diplomas' }}</span>
            </div>
        @endif
    </header>

    @if ($certificados->isEmpty())
        <section class="glass block empty-state">
            <span class="empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="5"/><path d="M8.5 12.5L7 21l5-2.5L17 21l-1.5-8.5"/></svg>
            </span>
            <h2>Aún no tienes diplomas</h2>
            <p>Aprueba una evaluación para obtener el primero. También te llegará por correo.</p>
            <a class="btn btn-primary btn-glow" href="{{ route('participante.evaluaciones.index') }}">Ver mis evaluaciones</a>
        </section>
    @else
        <div class="diploma-grid">
            @foreach ($certificados as $certificado)
                @php($evaluacion = $certificado->intento->evaluacion)
                <article class="diploma-card glass">
                    {{-- Vista del diploma dibujada en HTML: liviana y legible en cualquier pantalla. --}}
                    <div class="diploma-sheet" aria-hidden="true">
                        <span class="diploma-sheet-kicker">Diploma</span>
                        <span class="diploma-sheet-name">{{ auth('participante')->user()->nombre_completo }}</span>
                        <span class="diploma-sheet-course">{{ $evaluacion->capacitacion->nombre ?? $evaluacion->nombre }}</span>
                        <span class="diploma-sheet-seal">
                            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 4l2.2 4.6 5 .6-3.7 3.5 1 5L12 15.3 7.5 17.7l1-5L4.8 9.2l5-.6z"/></svg>
                        </span>
                    </div>

                    <div class="diploma-info">
                        <h2>{{ $evaluacion->nombre }}</h2>
                        <p>Emitido el {{ $certificado->generado_at?->locale('es')->isoFormat('D [de] MMMM [de] YYYY') }}</p>
                        <button type="button" class="code-chip" data-copiar="{{ $certificado->codigo_unico }}" title="Copiar código">
                            <span class="mono">{{ $certificado->codigo_unico }}</span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 012-2h10"/></svg>
                            <span class="code-chip-ok">¡Copiado!</span>
                        </button>
                    </div>

                    <div class="diploma-actions">
                        <a class="btn btn-primary btn-glow" href="{{ route('participante.certificados.descargar', $certificado) }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 19h16"/></svg>
                            Descargar PDF
                        </a>
                        <a class="btn btn-ghost btn-pill" href="{{ route('participante.certificados.previsualizar', $certificado) }}" target="_blank" rel="noopener">Ver</a>
                        @if ($certificado->token_publico)
                            <a class="btn btn-ghost btn-pill" href="{{ route('diplomas.verificar', $certificado->token_publico) }}" target="_blank" rel="noopener">Verificar</a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    <script>
        document.querySelectorAll('[data-copiar]').forEach((boton) => {
            boton.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(boton.dataset.copiar);
                    boton.classList.add('is-copied');
                    setTimeout(() => boton.classList.remove('is-copied'), 1600);
                } catch (e) { /* sin permiso de portapapeles: el código sigue visible para copiarlo a mano */ }
            });
        });
    </script>
@endsection
