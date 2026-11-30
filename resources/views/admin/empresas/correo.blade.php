@extends('layouts.admin')

@section('titulo', 'Configuración de correo')

@section('contenido')
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-1">Configuración de correo: {{ $empresa->nombre }}</h1>
    <p class="text-sm text-gray-500 mb-6">
        Los correos de diploma y de resultado no aprobado de esta empresa se envían desde su propia cuenta SMTP.
        No hay un remitente compartido de respaldo: sin esto configurado, esos correos no se envían.
    </p>

    <form method="POST" action="{{ route('admin.empresas.correo.update', $empresa) }}" class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 max-w-2xl">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Servidor SMTP (host)</label>
                <input type="text" name="smtp_host" value="{{ old('smtp_host', $empresa->smtp_host) }}" required
                    placeholder="ej. smtp.office365.com"
                    class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Puerto</label>
                <input type="number" name="smtp_puerto" value="{{ old('smtp_puerto', $empresa->smtp_puerto ?? 587) }}" required
                    class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Cifrado</label>
                <select name="smtp_cifrado" class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
                    <option value="tls" @selected(old('smtp_cifrado', $empresa->smtp_cifrado ?? 'tls') === 'tls')>TLS</option>
                    <option value="ssl" @selected(old('smtp_cifrado', $empresa->smtp_cifrado) === 'ssl')>SSL</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Usuario SMTP</label>
                <input type="text" name="smtp_usuario" value="{{ old('smtp_usuario', $empresa->smtp_usuario) }}" required
                    class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    {{ $empresa->smtp_password ? 'Contraseña SMTP (dejar en blanco para no cambiarla)' : 'Contraseña SMTP' }}
                </label>
                <input type="password" name="smtp_password" autocomplete="new-password"
                    {{ $empresa->smtp_password ? '' : 'required' }}
                    class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nombre del remitente</label>
                <input type="text" name="correo_remitente_nombre" value="{{ old('correo_remitente_nombre', $empresa->correo_remitente_nombre) }}"
                    placeholder="{{ $empresa->nombre }}"
                    class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Correo remitente</label>
                <input type="email" name="correo_remitente_email" value="{{ old('correo_remitente_email', $empresa->correo_remitente_email) }}" required
                    class="w-full rounded-md border-gray-300 focus:border-cybertec-blue focus:ring-cybertec-blue text-sm">
            </div>
        </div>

        <div class="mt-6">
            <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                Guardar
            </button>
            <a href="{{ route('admin.empresas.edit', $empresa) }}" class="text-sm text-gray-500 ml-3">Cancelar</a>
        </div>
    </form>
@endsection
