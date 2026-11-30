@extends('layouts.admin')

@section('titulo', 'Nueva empresa')

@section('contenido')
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-6">Nueva empresa</h1>

    <form method="POST" action="{{ route('admin.empresas.store') }}" class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
        @csrf
        @include('admin.empresas._form')
    </form>
@endsection
