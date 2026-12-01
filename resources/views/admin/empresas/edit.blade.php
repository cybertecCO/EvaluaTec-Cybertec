@extends('layouts.admin')

@section('titulo', $soloLectura ? 'Ver empresa' : 'Editar empresa')

@section('contenido')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">
            {{ $soloLectura ? 'Empresa' : 'Editar empresa' }}: {{ $empresa->nombre }}
        </h1>
    </div>

    <form method="POST" action="{{ route('admin.empresas.update', $empresa) }}" class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
        @csrf
        @unless ($soloLectura)
            @method('PUT')
        @endunless
        @include('admin.empresas._form', ['empresa' => $empresa, 'soloLectura' => $soloLectura])
    </form>
@endsection
