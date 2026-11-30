@extends('layouts.admin')

@section('titulo', 'Editar evaluación')

@section('contenido')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">{{ $evaluacion->nombre }}</h1>
        <span @class([
            'px-3 py-1 rounded-full text-xs font-medium',
            'bg-gray-100 text-gray-600' => $evaluacion->estado === 'borrador',
            'bg-green-100 text-green-700' => $evaluacion->estado === 'publicada',
            'bg-yellow-100 text-yellow-700' => $evaluacion->estado === 'pausada',
            'bg-red-100 text-red-700' => in_array($evaluacion->estado, ['cerrada', 'archivada']),
        ])>
            {{ ucfirst($evaluacion->estado) }}
        </span>
    </div>

    @if ($puedeEditar)
        <div class="flex flex-wrap gap-2 mb-6">
            @foreach (\App\Models\Evaluacion::ESTADOS as $estado)
                @if ($estado !== $evaluacion->estado)
                    <form method="POST" action="{{ route('admin.evaluaciones.estado', $evaluacion) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="estado" value="{{ $estado }}">
                        <button type="submit" @class([
                            'text-xs font-medium border rounded-full px-3 py-1.5 transition-colors',
                            'bg-gray-100 text-gray-700 border-gray-300 hover:bg-gray-200' => $estado === 'borrador',
                            'bg-green-100 text-green-700 border-green-300 hover:bg-green-200' => $estado === 'publicada',
                            'bg-yellow-100 text-yellow-700 border-yellow-300 hover:bg-yellow-200' => $estado === 'pausada',
                            'bg-orange-100 text-orange-700 border-orange-300 hover:bg-orange-200' => $estado === 'cerrada',
                            'bg-red-100 text-red-700 border-red-300 hover:bg-red-200' => $estado === 'archivada',
                        ])>
                            Marcar como {{ $estado }}
                        </button>
                    </form>
                @endif
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('admin.evaluaciones.update', $evaluacion) }}"
          class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 mb-6">
        @csrf
        @method('PUT')
        @include('admin.evaluaciones._form', ['evaluacion' => $evaluacion, 'capacitaciones' => $capacitaciones, 'bancos' => $bancos, 'empresas' => $empresas, 'areas' => $areas])
    </form>

    @if ($puedeEditar)
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 mb-6">
            <h2 class="text-sm font-semibold text-gray-700 mb-4">Banco de preguntas</h2>
            <p class="text-sm text-gray-600">
                <a href="{{ route('admin.bancos-preguntas.edit', $evaluacion->banco) }}" class="text-cybertec-blue hover:underline">
                    {{ $evaluacion->banco->nombre }}
                </a>
                — {{ $evaluacion->banco->preguntasActivas->count() }} pregunta(s) activa(s) disponibles,
                se muestran {{ $evaluacion->numero_preguntas_mostradas }} por intento.
            </p>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
            <h2 class="text-sm font-semibold text-gray-700 mb-1">Asignación directa o por segmento</h2>
            <p class="text-xs text-gray-500 mb-4">
                Además de la empresa, puedes obligar la evaluación a un participante puntual o a todos los que
                compartan área, cargo o dependencia dentro de una empresa ya asignada arriba.
            </p>

            <div class="space-y-2 mb-6">
                @forelse ($evaluacion->asignaciones as $asignacion)
                    <div class="flex items-center justify-between border border-gray-100 rounded-md px-4 py-3 text-sm">
                        <span>
                            @if ($asignacion->participante_id)
                                Participante: {{ $asignacion->participante?->nombre_completo ?? '—' }}
                            @else
                                Segmento:
                                {{ collect([
                                    $asignacion->area ? "área {$asignacion->area->nombre}" : null,
                                    $asignacion->cargo ? "cargo {$asignacion->cargo}" : null,
                                    $asignacion->dependencia ? "dependencia {$asignacion->dependencia}" : null,
                                ])->filter()->implode(' · ') }}
                            @endif
                            <span class="text-xs text-gray-400">({{ $asignacion->obligatorio ? 'obligatorio' : 'opcional' }})</span>
                        </span>
                        <form method="POST" action="{{ route('admin.evaluaciones.participantes.destroy', [$evaluacion, $asignacion]) }}"
                              onsubmit="return confirm('¿Quitar esta asignación?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-600 hover:underline text-xs">Quitar</button>
                        </form>
                    </div>
                @empty
                    <p class="text-sm text-gray-400">Sin asignaciones directas o por segmento; aplica solo la asignación por empresa.</p>
                @endforelse
            </div>

            <h3 class="text-xs font-semibold text-gray-500 uppercase mb-2">Agregar asignación</h3>
            <form method="POST" action="{{ route('admin.evaluaciones.participantes.store', $evaluacion) }}"
                  class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                @csrf
                <input type="number" name="participante_id" placeholder="ID de participante (opcional)"
                    class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                <select name="area_id" class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                    <option value="">Área (segmento, opcional)</option>
                    @foreach ($areasSegmento as $area)
                        <option value="{{ $area->id }}">{{ $area->nombre }}</option>
                    @endforeach
                </select>
                <input type="text" name="cargo" placeholder="Cargo (segmento)"
                    class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                <input type="text" name="dependencia" placeholder="Dependencia (segmento)"
                    class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                <label class="flex items-center gap-2 text-sm text-gray-600 sm:col-span-3">
                    <input type="checkbox" name="obligatorio" value="1" checked class="rounded border-gray-300">
                    Obligatorio
                </label>
                <div>
                    <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md w-full">
                        Agregar
                    </button>
                </div>
            </form>
        </div>
    @endif
@endsection
