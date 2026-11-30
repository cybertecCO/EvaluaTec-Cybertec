@extends('layouts.publico')

@section('titulo', 'Verificar diploma')

@section('contenido')
    <h1 class="text-sm font-semibold text-cybertec-navy mb-4 text-center">Verificar un diploma</h1>

    <form method="GET" action="{{ route('diplomas.verificar.buscar') }}" class="mb-6">
        <label class="block text-xs font-medium text-gray-700 mb-1">Código único del diploma</label>
        <div class="flex gap-2">
            <input type="text" name="codigo" value="{{ $codigoBuscado }}" placeholder="EVT-XXXXXXXX"
                class="flex-1 rounded-md border-gray-300 font-mono text-sm uppercase focus:border-cybertec-blue focus:ring-cybertec-blue"
                autocapitalize="characters" autocomplete="off">
            <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md shrink-0">
                Verificar
            </button>
        </div>
        <p class="text-xs text-gray-400 mt-1">El código está impreso en la parte inferior del diploma.</p>
    </form>

    @if ($noEncontrado)
        <div class="rounded-md bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm mb-2">
            No encontramos ningún diploma con el código "{{ $codigoBuscado }}". Revisa que esté bien escrito.
        </div>
    @endif

    @if ($certificado)
        @php($intento = $certificado->intento)
        @php($resultado = $intento->resultado)

        <div class="text-center mb-4">
            <span class="inline-block px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-700">
                Diploma verificado
            </span>
        </div>

        <dl class="text-sm space-y-3">
            <div>
                <dt class="text-gray-500">Participante</dt>
                <dd class="font-medium">{{ $intento->participante->nombre_completo }} ({{ $intento->participante->documentoOculto() }})</dd>
            </div>
            <div>
                <dt class="text-gray-500">Empresa</dt>
                <dd class="font-medium">{{ $intento->empresaEnMomento->nombre }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Evaluación</dt>
                <dd class="font-medium">{{ $intento->evaluacion->nombre }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Puntaje obtenido</dt>
                <dd class="font-medium">{{ rtrim(rtrim(number_format((float) $resultado->porcentaje, 2), '0'), '.') }}%</dd>
            </div>
            <div>
                <dt class="text-gray-500">Fecha de emisión</dt>
                <dd class="font-medium">{{ $certificado->generado_at->format('d/m/Y') }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Código de verificación</dt>
                <dd class="font-mono text-xs">{{ $certificado->codigo_unico }}</dd>
            </div>
        </dl>
    @endif

    <p class="text-xs text-gray-400 mt-6 text-center">
        Este documento fue emitido por EVALUA-TEC, plataforma de capacitación de Cybertec SAS.
    </p>
@endsection
