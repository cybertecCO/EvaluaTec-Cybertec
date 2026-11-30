@extends('layouts.admin')

@section('titulo', 'Importar participantes')

@section('contenido')
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-2">Importar participantes</h1>
    <p class="text-sm text-gray-500 mb-6">
        Sube un archivo .csv o .xlsx con las columnas: nombre_completo, tipo_documento, numero_documento, email, empresa_nit, cargo, area, dependencia.
        La columna "area" admite varias separadas por "|" (ej. "Logística|Ventas") si el participante pertenece a más de una.
        <a href="{{ route('admin.participantes.importar.plantilla') }}" class="text-cybertec-blue hover:underline">Descargar plantilla</a>.
    </p>

    <form method="POST" action="{{ route('admin.participantes.importar.previsualizar') }}"
          enctype="multipart/form-data" class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 max-w-lg">
        @csrf
        <label class="block text-sm font-medium text-gray-700 mb-1">Archivo (.csv o .xlsx, máx. 5MB)</label>
        <input type="file" name="archivo" accept=".csv,.txt,.xlsx,.xls" required
            class="w-full text-sm border border-gray-300 rounded-md p-2">

        <button type="submit" class="mt-4 bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
            Continuar
        </button>
    </form>
@endsection
