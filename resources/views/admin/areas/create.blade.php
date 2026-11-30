@extends('layouts.admin')

@section('titulo', 'Nueva área')

@section('contenido')
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-6">Nueva área</h1>

    <form method="POST" action="{{ route('admin.areas.store') }}" class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
        @csrf
        @include('admin.areas._form', ['empresas' => $empresas])
    </form>
@endsection
