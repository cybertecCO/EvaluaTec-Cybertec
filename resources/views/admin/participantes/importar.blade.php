@extends('layouts.admin')

@section('titulo', 'Importar participantes')

@section('contenido')
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-2">Importar participantes</h1>
    <p class="text-sm text-gray-500 mb-6">Carga a muchas personas a la vez desde un archivo de Excel.</p>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 max-w-5xl">
        {{-- Pasos --}}
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
            <h2 class="text-base font-semibold text-cybertec-navy mb-4">Cómo hacerlo</h2>
            <ol class="space-y-4 text-sm">
                <li class="flex gap-3">
                    <span class="shrink-0 w-7 h-7 rounded-full bg-cybertec-navy text-white flex items-center justify-center font-semibold">1</span>
                    <div>
                        <p class="font-medium">Descarga la plantilla</p>
                        <p class="text-gray-500">Trae una hoja de instrucciones y una de ejemplo.</p>
                        <a href="{{ route('admin.participantes.importar.plantilla') }}"
                           class="inline-flex items-center gap-2 mt-2 bg-cybertec-navy text-white text-sm px-4 py-2 rounded-md">
                            <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 19h16"/></svg>
                            Descargar plantilla (.xlsx)
                        </a>
                    </div>
                </li>
                <li class="flex gap-3">
                    <span class="shrink-0 w-7 h-7 rounded-full bg-cybertec-navy text-white flex items-center justify-center font-semibold">2</span>
                    <div>
                        <p class="font-medium">Llena la hoja "Participantes"</p>
                        <p class="text-gray-500">Una persona por fila. Las columnas con <strong>*</strong> son obligatorias: nombre, tipo y número de documento, correo y NIT de la empresa.</p>
                    </div>
                </li>
                <li class="flex gap-3">
                    <span class="shrink-0 w-7 h-7 rounded-full bg-cybertec-navy text-white flex items-center justify-center font-semibold">3</span>
                    <div>
                        <p class="font-medium">Súbela y revisa la vista previa</p>
                        <p class="text-gray-500">Antes de guardar nada verás cada fila con sus errores o avisos, para que corrijas lo necesario.</p>
                    </div>
                </li>
            </ol>
        </div>

        {{-- Subir archivo --}}
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
            <h2 class="text-base font-semibold text-cybertec-navy mb-4">Subir el archivo</h2>
            <form method="POST" action="{{ route('admin.participantes.importar.previsualizar') }}" enctype="multipart/form-data">
                @csrf
                <label class="block text-sm font-medium text-gray-700 mb-1" for="archivo">Archivo .xlsx o .csv (máx. 5 MB)</label>
                <input type="file" id="archivo" name="archivo" accept=".csv,.txt,.xlsx,.xls" required class="w-full text-sm">

                <ul class="mt-4 space-y-1 text-xs text-gray-500 list-disc list-inside">
                    <li>La contraseña inicial de cada persona es su número de documento.</li>
                    <li>Si un documento ya existe, se actualizan sus datos.</li>
                    <li>Varias áreas se separan con <strong>|</strong> (ej. Operaciones|Logística); las que no existan se crean.</li>
                </ul>

                <button type="submit" class="mt-5 bg-cybertec-navy text-white text-sm px-5 py-2 rounded-md">
                    Ver vista previa
                </button>
            </form>
        </div>
    </div>
@endsection
