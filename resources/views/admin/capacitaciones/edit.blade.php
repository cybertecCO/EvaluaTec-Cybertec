@extends('layouts.admin')

@section('titulo', 'Editar capacitación')

@section('contenido')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">{{ $capacitacion->nombre }}</h1>
        <span @class([
            'px-3 py-1 rounded-full text-xs font-medium',
            'bg-gray-100 text-gray-600' => $capacitacion->estado === 'borrador',
            'bg-green-100 text-green-700' => $capacitacion->estado === 'publicada',
            'bg-yellow-100 text-yellow-700' => $capacitacion->estado === 'pausada',
            'bg-red-100 text-red-700' => in_array($capacitacion->estado, ['cerrada', 'archivada']),
        ])>
            {{ ucfirst($capacitacion->estado) }}
        </span>
    </div>

    @if ($puedeEditar)
        <div class="flex flex-wrap gap-2 mb-6">
            @foreach (\App\Models\Capacitacion::ESTADOS as $estado)
                @if ($estado !== $capacitacion->estado)
                    <form method="POST" action="{{ route('admin.capacitaciones.estado', $capacitacion) }}">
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

    <form method="POST" action="{{ route('admin.capacitaciones.update', $capacitacion) }}" enctype="multipart/form-data"
          class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 mb-6">
        @csrf
        @method('PUT')
        @include('admin.capacitaciones._form', ['capacitacion' => $capacitacion, 'empresas' => $empresas, 'areas' => $areas, 'puedeEditar' => $puedeEditar])
    </form>

    @if ($puedeEditar)
        {{-- Formularios de subir/bajar/quitar lo ya guardado. Viven fuera del
             formulario principal (HTML no permite anidarlos); sus botones están
             en _contenido.blade.php y los usan con el atributo form="". --}}
        <div hidden>
            @foreach ($capacitacion->videos as $video)
                @foreach (['subir', 'bajar'] as $direccion)
                    <form id="f-video-{{ $video->id }}-{{ $direccion }}" method="POST" action="{{ route('admin.capacitaciones.videos.orden', [$capacitacion, $video]) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="direccion" value="{{ $direccion }}">
                    </form>
                @endforeach
                <form id="f-video-{{ $video->id }}-quitar" method="POST" action="{{ route('admin.capacitaciones.videos.destroy', [$capacitacion, $video]) }}"
                      onsubmit="return confirm('¿Quitar este video de la capacitación?')">
                    @csrf @method('DELETE')
                </form>
            @endforeach
            @foreach ($capacitacion->materiales as $material)
                @foreach (['subir', 'bajar'] as $direccion)
                    <form id="f-material-{{ $material->id }}-{{ $direccion }}" method="POST" action="{{ route('admin.capacitaciones.materiales.orden', [$capacitacion, $material]) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="direccion" value="{{ $direccion }}">
                    </form>
                @endforeach
                <form id="f-material-{{ $material->id }}-quitar" method="POST" action="{{ route('admin.capacitaciones.materiales.destroy', [$capacitacion, $material]) }}"
                      onsubmit="return confirm('¿Quitar este material de la capacitación?')">
                    @csrf @method('DELETE')
                </form>
            @endforeach
        </div>
    @endif
@endsection
