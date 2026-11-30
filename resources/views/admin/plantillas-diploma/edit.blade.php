@extends('layouts.admin')

@section('titulo', 'Editar plantilla de diploma')

@section('contenido')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">{{ $plantilla->nombre }}</h1>

        @if ($plantilla->empresa_id)
            @if ($plantilla->empresa?->plantilla_diploma_default_id === $plantilla->id)
                <span class="px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-700">Predeterminada de tu empresa</span>
            @elseif ($puedeEditar)
                <form method="POST" action="{{ route('admin.plantillas-diploma.predeterminada', $plantilla) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="text-xs text-cybertec-blue hover:underline">Usar como predeterminada de mi empresa</button>
                </form>
            @endif
        @endif
    </div>

    <form method="POST" action="{{ route('admin.plantillas-diploma.update', $plantilla) }}" enctype="multipart/form-data"
          class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
        @csrf
        @method('PUT')
        @include('admin.plantillas-diploma._form', ['plantilla' => $plantilla])
    </form>
@endsection
