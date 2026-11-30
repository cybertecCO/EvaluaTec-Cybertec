@extends('layouts.admin')

@section('titulo', $soloLectura ? 'Ver empresa' : 'Editar empresa')

@section('contenido')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">
            {{ $soloLectura ? 'Empresa' : 'Editar empresa' }}: {{ $empresa->nombre }}
        </h1>
        @can('gestionarCorreo', $empresa)
            <a href="{{ route('admin.empresas.correo.edit', $empresa) }}"
               class="border border-cybertec-navy text-cybertec-navy text-sm px-4 py-2 rounded-md hover:bg-gray-50">
                Configurar correo
            </a>
        @endcan
    </div>

    <form method="POST" action="{{ route('admin.empresas.update', $empresa) }}" class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
        @csrf
        @unless ($soloLectura)
            @method('PUT')
        @endunless
        @include('admin.empresas._form', ['empresa' => $empresa, 'soloLectura' => $soloLectura])
    </form>
@endsection
