@extends('layouts.admin')

@section('titulo', 'Nuevo participante')

@section('contenido')
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-6">Nuevo participante</h1>

    <form method="POST" action="{{ route('admin.participantes.store') }}" class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
        @csrf
        @include('admin.participantes._form', ['empresas' => $empresas, 'areas' => $areas])
    </form>
@endsection
