@extends('layouts.participante')

@section('titulo', 'Resultado')

@section('contenido')
    @php($resultado = $intento->resultado)

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 mb-6 text-center">
        <h1 class="text-lg font-semibold text-cybertec-acento mb-2">{{ $intento->evaluacion->nombre }}</h1>

        @if ($intento->estado === 'vencido')
            <p class="text-xs text-yellow-700 bg-yellow-50 border border-yellow-200 rounded-md px-3 py-2 inline-block mb-4">
                Esta evaluación se entregó automáticamente porque se agotó el tiempo disponible.
            </p>
        @endif

        @if ($intento->evaluacion->mostrar_puntaje)
            <p class="text-4xl font-bold {{ $resultado->aprobado ? 'text-green-600' : 'text-red-600' }} mb-1">
                {{ rtrim(rtrim(number_format((float) $resultado->porcentaje, 2), '0'), '.') }}%
            </p>
            <p class="text-sm text-gray-500 mb-4">
                {{ $resultado->correctas }} de {{ $resultado->preguntas_totales }} correctas
            </p>
        @endif

        <span @class([
            'px-4 py-1.5 rounded-full text-sm font-medium',
            'bg-green-100 text-green-700' => $resultado->aprobado,
            'bg-red-100 text-red-700' => ! $resultado->aprobado,
        ])>
            {{ $resultado->aprobado ? 'Aprobado' : 'No aprobado' }}
        </span>

        @if ($resultado->aprobado)
            @if ($intento->certificado)
                <div class="mt-4">
                    <a href="{{ route('participante.certificados.descargar', $intento->certificado) }}"
                        class="inline-block bg-cybertec-acento hover:bg-cybertec-navy text-white text-sm px-4 py-2 rounded-md">
                        Descargar diploma (PDF)
                    </a>
                    <p class="text-xs text-gray-400 mt-2">
                        También lo enviamos a tu correo. Código de verificación: {{ $intento->certificado->codigo_unico }}
                    </p>
                </div>
            @else
                <p class="text-xs text-gray-500 mt-4">
                    Tu diploma se está generando y llegará por correo en unos minutos.
                </p>
            @endif
        @endif
    </div>

    @if ($intento->evaluacion->mostrar_respuestas_correctas)
        <div class="space-y-4">
            @foreach ($intento->preguntas as $intentoPregunta)
                @php($respuesta = $intentoPregunta->respuesta)
                <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4">
                    <p class="text-sm font-medium mb-2">{{ $loop->iteration }}. {{ $intentoPregunta->pregunta_texto_congelado }}</p>
                    <ul class="text-xs space-y-1">
                        @foreach ($intentoPregunta->opciones_congeladas as $opcion)
                            @php($fueSeleccionada = $respuesta && in_array($opcion['id'], $respuesta->idsSeleccionados()))
                            <li @class([
                                'text-green-700 font-medium' => $opcion['es_correcta'],
                                'text-red-600' => $fueSeleccionada && ! $opcion['es_correcta'],
                            ])>
                                {{ $opcion['texto'] }}
                                @if ($opcion['es_correcta']) (correcta) @endif
                                @if ($fueSeleccionada) — tu respuesta @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    @endif

    <div class="mt-6">
        <a href="{{ route('participante.evaluaciones.index') }}" class="text-sm text-cybertec-acento hover:underline">
            &larr; Volver a mis evaluaciones
        </a>
    </div>
@endsection
