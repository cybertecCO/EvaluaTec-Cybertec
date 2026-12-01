@php
    $estado = $certificado ? 'valido' : ($noEncontrado ? 'no-encontrado' : 'inicio');

    if ($certificado) {
        $intento = $certificado->intento;
        $participante = $intento->participante;
        $evaluacion = $intento->evaluacion;
        $porcentaje = rtrim(rtrim(number_format((float) $intento->resultado->porcentaje, 2), '0'), '.');
        $datos = array_filter([
            ['Evaluación', $evaluacion->nombre, 'M9 11l3 3 8-8M20 12v6a2 2 0 01-2 2H6a2 2 0 01-2-2V6a2 2 0 012-2h9'],
            $evaluacion->capacitacion ? ['Capacitación', $evaluacion->capacitacion->nombre, 'M4 19.5A2.5 2.5 0 016.5 17H20M4 19.5A2.5 2.5 0 006.5 22H20V2H6.5A2.5 2.5 0 004 4.5v15z'] : null,
            ['Empresa', $intento->empresaEnMomento->nombre, 'M3 21h18M5 21V7l7-4 7 4v14M9 9h1M14 9h1M9 13h1M14 13h1M9 17h1M14 17h1'],
            ['Nota obtenida', $porcentaje.'%', 'M12 2l3 6.5 7 .9-5.1 4.8 1.3 7L12 17.8 5.8 21.2l1.3-7L2 9.4l7-.9z'],
            ['Fecha de emisión', $certificado->generado_at?->locale('es')->isoFormat('D [de] MMMM [de] YYYY'), 'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z'],
        ]);
    }
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="dark">
    <meta name="robots" content="noindex">
    <title>{{ $estado === 'valido' ? 'Diploma auténtico' : 'Verificar un diploma' }} · EVALUA-TEC</title>
    <link rel="icon" href="{{ asset('assets/img/favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('assets/fonts/archivo-variable.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/css/tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/base.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/components.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/login.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/verificar.css') }}">
</head>
<body>

{{-- Mismo paisaje nocturno de las portadas de acceso. --}}
@include('partials.login.paisaje')

<main class="page">
    <section class="verif-card verif-{{ $estado }}" aria-labelledby="verif-titulo">

        <header class="verif-head">
            <a class="brand" href="{{ route('inicio') }}" aria-label="EVALUA-TEC, inicio">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 12.5l4 4 8-9"/></svg>
                </span>
                <span class="brand-name">EVALUA<span>-TEC</span></span>
            </a>
            <span class="verif-chip">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z"/></svg>
                Verificación de diplomas
            </span>
        </header>

        {{-- ============ Resultado ============ --}}
        @if ($estado === 'valido')
            <div class="verif-hero">
                <div class="verif-seal is-ok" aria-hidden="true">
                    <svg viewBox="0 0 120 120">
                        <circle class="seal-ring" cx="60" cy="60" r="52"/>
                        <path class="seal-check" d="M38 61l15 15 30-32"/>
                    </svg>
                </div>
                <p class="verif-kicker is-ok">Diploma auténtico</p>
                <h1 id="verif-titulo" class="verif-name">{{ $participante->nombre_completo }}</h1>
                <p class="verif-doc">{{ $participante->tipo_documento }} {{ $participante->documentoOculto() }}</p>
                <p class="verif-lead">Este diploma fue emitido por EVALUA-TEC y sus datos coinciden con nuestros registros.</p>
            </div>

            <dl class="verif-datos">
                @foreach ($datos as [$etiqueta, $valor, $icono])
                    <div class="verif-dato">
                        <span class="verif-dato-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icono }}"/></svg>
                        </span>
                        <div>
                            <dt>{{ $etiqueta }}</dt>
                            <dd>{{ $valor }}</dd>
                        </div>
                    </div>
                @endforeach
            </dl>

            <div class="verif-codigo">
                <span>Código de verificación</span>
                <strong class="mono">{{ $certificado->codigo_unico }}</strong>
            </div>
        @elseif ($estado === 'no-encontrado')
            <div class="verif-hero">
                <div class="verif-seal is-error" aria-hidden="true">
                    <svg viewBox="0 0 120 120">
                        <circle class="seal-ring" cx="60" cy="60" r="52"/>
                        <path class="seal-check" d="M44 44l32 32M76 44L44 76"/>
                    </svg>
                </div>
                <p class="verif-kicker is-error">No encontrado</p>
                <h1 id="verif-titulo" class="verif-title">No existe un diploma con ese código</h1>
                <p class="verif-lead">
                    Buscamos <span class="mono verif-buscado">{{ $codigoBuscado }}</span> y no coincide con ningún diploma emitido.
                </p>
                <ul class="verif-tips">
                    <li>Revisa que empiece por <strong class="mono">EVT-</strong> y tenga 8 caracteres después.</li>
                    <li>Confunde fácil: la <strong>O</strong> con el <strong>0</strong> y la <strong>I</strong> con el <strong>1</strong>.</li>
                    <li>Si tienes el diploma, escanea su código QR: lleva directo a su verificación.</li>
                </ul>
            </div>
        @else
            <div class="verif-hero">
                <div class="verif-seal is-idle" aria-hidden="true">
                    <svg viewBox="0 0 120 120">
                        <circle class="seal-ring" cx="60" cy="60" r="52"/>
                        <path class="seal-qr" d="M40 40h14v14H40zM66 40h14v14H66zM40 66h14v14H40zM66 66h6v6h-6zM74 74h6v6h-6zM66 78h4M78 66v4"/>
                    </svg>
                </div>
                <h1 id="verif-titulo" class="verif-title">Verifica un diploma</h1>
                <p class="verif-lead">
                    Comprueba en segundos que un diploma de EVALUA-TEC es auténtico. Escanea el <strong>código QR</strong> del diploma
                    o escribe abajo su <strong>código de verificación</strong>.
                </p>
            </div>
        @endif

        {{-- ============ Buscar por código ============ --}}
        <form method="GET" action="{{ route('diplomas.verificar.buscar') }}" class="login-form verif-form" role="search">
            <label class="label" for="codigo">{{ $estado === 'valido' ? '¿Verificar otro diploma?' : 'Código de verificación' }}</label>
            <div class="verif-buscar">
                <div class="input-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                    <input class="input mono" id="codigo" name="codigo" type="text" placeholder="EVT-XXXXXXXX"
                           value="{{ $estado === 'valido' ? '' : $codigoBuscado }}" autocomplete="off" autocapitalize="characters"
                           spellcheck="false" maxlength="20" @if ($estado !== 'valido') autofocus @endif
                           @if ($estado === 'no-encontrado') aria-invalid="true" @endif>
                </div>
                <button type="submit" class="btn btn-primary verif-boton">Verificar</button>
            </div>
            <p class="verif-ayuda">El código está impreso en el diploma, junto al código QR.</p>
        </form>

        <footer class="verif-foot">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/></svg>
            Diplomas emitidos por EVALUA-TEC, plataforma de capacitación de Cybertec SAS. Por privacidad, el documento se muestra oculto.
        </footer>
    </section>
</main>

<script>
    // El código se escribe en mayúsculas, como está impreso en el diploma.
    document.getElementById('codigo')?.addEventListener('input', (e) => {
        const pos = e.target.selectionStart;
        e.target.value = e.target.value.toUpperCase();
        e.target.setSelectionRange(pos, pos);
    });
</script>
</body>
</html>
