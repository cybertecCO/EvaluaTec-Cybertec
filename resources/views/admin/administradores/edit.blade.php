@extends('layouts.admin')

@section('titulo', 'Editar usuario administrativo')

@section('contenido')
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-6">Editar: {{ $usuario->nombre }}</h1>

    <form method="POST" action="{{ route('admin.administradores.update', $usuario) }}" class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
        @csrf
        @method('PUT')
        @include('admin.administradores._form', ['usuario' => $usuario, 'roles' => $roles, 'empresas' => $empresas, 'areas' => $areas])
    </form>
@endsection
