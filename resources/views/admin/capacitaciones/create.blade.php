@extends('layouts.admin')

@section('titulo', 'Nueva capacitación')

@section('contenido')
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-6">Nueva capacitación</h1>

    <form method="POST" action="{{ route('admin.capacitaciones.store') }}" enctype="multipart/form-data" class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
        @csrf
        @include('admin.capacitaciones._form', ['empresas' => $empresas, 'areas' => $areas])
    </form>
@endsection
