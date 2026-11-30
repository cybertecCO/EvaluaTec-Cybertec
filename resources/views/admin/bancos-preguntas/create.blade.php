@extends('layouts.admin')

@section('titulo', 'Nuevo banco de preguntas')

@section('contenido')
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-6">Nuevo banco de preguntas</h1>

    <form method="POST" action="{{ route('admin.bancos-preguntas.store') }}"
          class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
        @csrf
        @include('admin.bancos-preguntas._form', ['capacitaciones' => $capacitaciones, 'empresas' => $empresas])
    </form>
@endsection
