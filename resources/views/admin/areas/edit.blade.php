@extends('layouts.admin')

@section('titulo', 'Editar área')

@section('contenido')
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-6">Editar: {{ $area->nombre }}</h1>

    <form method="POST" action="{{ route('admin.areas.update', $area) }}" class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
        @csrf
        @method('PUT')
        @include('admin.areas._form', ['area' => $area, 'empresas' => $empresas])
    </form>
@endsection
