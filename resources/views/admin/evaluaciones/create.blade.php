@extends('layouts.admin')

@section('titulo', 'Nueva evaluación')

@section('contenido')
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-6">Nueva evaluación</h1>

    @if ($bancos->isEmpty())
        <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 text-sm rounded-md p-4">
            No hay bancos de preguntas activos todavía.
            <a href="{{ route('admin.bancos-preguntas.create') }}" class="underline">Crea uno primero</a>.
        </div>
    @else
        <form method="POST" action="{{ route('admin.evaluaciones.store') }}"
              class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
            @csrf
            @include('admin.evaluaciones._form', ['capacitaciones' => $capacitaciones, 'bancos' => $bancos, 'empresas' => $empresas, 'areas' => $areas])
        </form>
    @endif
@endsection
