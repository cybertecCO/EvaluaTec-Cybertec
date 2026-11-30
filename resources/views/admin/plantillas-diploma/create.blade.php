@extends('layouts.admin')

@section('titulo', 'Nueva plantilla de diploma')

@section('contenido')
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-6">Nueva plantilla de diploma</h1>

    <form method="POST" action="{{ route('admin.plantillas-diploma.store') }}" enctype="multipart/form-data"
          class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
        @csrf
        @include('admin.plantillas-diploma._form')
    </form>
@endsection
