@extends('layouts.admin')

@section('titulo', 'Nuevo usuario administrativo')

@section('contenido')
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-6">Nuevo usuario administrativo</h1>

    <form method="POST" action="{{ route('admin.administradores.store') }}" class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
        @csrf
        @include('admin.administradores._form', ['roles' => $roles, 'empresas' => $empresas, 'areas' => $areas])
    </form>
@endsection
