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
        @include('admin.capacitaciones._form', ['capacitacion' => $capacitacion, 'empresas' => $empresas, 'areas' => $areas])
    </form>

    @if ($puedeEditar)
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 mb-6">
            <h2 class="text-sm font-semibold text-gray-700 mb-4">Videos ({{ $capacitacion->videos->count() }})</h2>

            <div class="space-y-2 mb-6">
                @forelse ($capacitacion->videos as $video)
                    <div class="flex items-center justify-between border border-gray-100 rounded-md px-4 py-3">
                        <div>
                            <p class="text-sm font-medium">{{ $video->titulo }}</p>
                            <p class="text-xs text-gray-500">
                                {{ $video->youtube_video_id }} ·
                                {{ $video->obligatorio ? 'Obligatorio' : 'Opcional' }} ·
                                mínimo {{ $video->porcentaje_minimo_reproduccion }}%
                            </p>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <form method="POST" action="{{ route('admin.capacitaciones.videos.orden', [$capacitacion, $video]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="direccion" value="subir">
                                <button type="submit" class="text-gray-500 hover:text-cybertec-blue">↑</button>
                            </form>
                            <form method="POST" action="{{ route('admin.capacitaciones.videos.orden', [$capacitacion, $video]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="direccion" value="bajar">
                                <button type="submit" class="text-gray-500 hover:text-cybertec-blue">↓</button>
                            </form>
                            <form method="POST" action="{{ route('admin.capacitaciones.videos.destroy', [$capacitacion, $video]) }}"
                                  onsubmit="return confirm('¿Quitar este video de la capacitación?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-600 hover:underline">Quitar</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-400">Sin videos agregados todavía.</p>
                @endforelse
            </div>

            <h3 class="text-xs font-semibold text-gray-500 uppercase mb-2">Agregar video de YouTube</h3>
            <form method="POST" action="{{ route('admin.capacitaciones.videos.store', $capacitacion) }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @csrf
                <input type="text" name="titulo" placeholder="Título" required
                    class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                <input type="url" name="youtube_url" placeholder="https://www.youtube.com/watch?v=..." required
                    class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                <input type="number" name="porcentaje_minimo_reproduccion" min="1" max="100" value="80" required
                    placeholder="% mínimo de reproducción"
                    class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                <label class="flex items-center gap-2 text-sm text-gray-600">
                    <input type="checkbox" name="obligatorio" value="1" checked class="rounded border-gray-300">
                    Obligatorio
                </label>
                <div class="sm:col-span-2">
                    <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                        Agregar video
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 mb-6">
            <h2 class="text-sm font-semibold text-gray-700 mb-4">Materiales ({{ $capacitacion->materiales->count() }})</h2>
            <p class="text-xs text-gray-500 mb-4">Documentos, diapositivas y fotografías descargables para el participante.</p>

            <div class="space-y-2 mb-6">
                @forelse ($capacitacion->materiales as $material)
                    <div class="flex items-center justify-between border border-gray-100 rounded-md px-4 py-3">
                        <div>
                            <p class="text-sm font-medium">
                                @switch($material->tipo)
                                    @case('documento') 📄 @break
                                    @case('diapositiva') 📊 @break
                                    @case('foto') 🖼️ @break
                                @endswitch
                                {{ $material->titulo }}
                            </p>
                            <p class="text-xs text-gray-500">
                                {{ $material->nombre_original }} · {{ $material->tamanoLegible() }} ·
                                {{ $material->obligatorio ? 'Obligatorio' : 'Opcional' }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <form method="POST" action="{{ route('admin.capacitaciones.materiales.orden', [$capacitacion, $material]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="direccion" value="subir">
                                <button type="submit" class="text-gray-500 hover:text-cybertec-blue">↑</button>
                            </form>
                            <form method="POST" action="{{ route('admin.capacitaciones.materiales.orden', [$capacitacion, $material]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="direccion" value="bajar">
                                <button type="submit" class="text-gray-500 hover:text-cybertec-blue">↓</button>
                            </form>
                            <form method="POST" action="{{ route('admin.capacitaciones.materiales.destroy', [$capacitacion, $material]) }}"
                                  onsubmit="return confirm('¿Quitar este material de la capacitación?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-600 hover:underline">Quitar</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-400">Sin materiales agregados todavía.</p>
                @endforelse
            </div>

            <h3 class="text-xs font-semibold text-gray-500 uppercase mb-2">Subir documento, diapositiva o fotografía</h3>
            <form method="POST" action="{{ route('admin.capacitaciones.materiales.store', $capacitacion) }}"
                  enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @csrf
                <input type="text" name="titulo" placeholder="Título" required
                    class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                <input type="file" name="archivo" required
                    accept=".pdf,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.bmp"
                    class="text-sm border border-gray-300 rounded-md p-1.5">
                <label class="flex items-center gap-2 text-sm text-gray-600 sm:col-span-2">
                    <input type="checkbox" name="obligatorio" value="1" class="rounded border-gray-300">
                    Obligatorio
                </label>
                <div class="sm:col-span-2">
                    <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                        Subir material
                    </button>
                </div>
            </form>
            <p class="text-xs text-gray-400 mt-2">
                Formatos admitidos: PDF, PowerPoint e imágenes (JPG, PNG, GIF, BMP). Máximo 20 MB. Los documentos deben subirse en PDF para poder verse en línea.
            </p>
        </div>
    @endif
@endsection
