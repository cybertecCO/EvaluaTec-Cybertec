@extends('layouts.admin')

@section('titulo', 'Empresas')

@section('contenido')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">Empresas</h1>

        @can('create', \App\Models\Empresa::class)
            <a href="{{ route('admin.empresas.create') }}"
               class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                + Nueva empresa
            </a>
        @endcan
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-left">
                <tr>
                    <th class="px-4 py-3">Nombre</th>
                    <th class="px-4 py-3">NIT</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($empresas as $empresa)
                    <tr>
                        <td class="px-4 py-3">{{ $empresa->nombre }}</td>
                        <td class="px-4 py-3 text-gray-500">{{ $empresa->nit }}</td>
                        <td class="px-4 py-3">
                            <span @class([
                                'px-2 py-1 rounded-full text-xs font-medium',
                                'bg-green-100 text-green-700' => $empresa->estado === 'activa',
                                'bg-gray-100 text-gray-600' => $empresa->estado === 'inactiva',
                                'bg-yellow-100 text-yellow-700' => $empresa->estado === 'archivada',
                            ])>
                                {{ ucfirst($empresa->estado) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-3">
                            <a href="{{ route('admin.empresas.show', $empresa) }}" class="text-cybertec-blue hover:underline">Ver</a>
                            @can('update', $empresa)
                                <a href="{{ route('admin.empresas.edit', $empresa) }}" class="text-cybertec-blue hover:underline">Editar</a>
                            @endcan
                            @can('gestionarCorreo', $empresa)
                                <a href="{{ route('admin.empresas.correo.edit', $empresa) }}" class="text-cybertec-blue hover:underline">Correo</a>
                            @endcan
                            @can('archivar', $empresa)
                                @if ($empresa->estado !== 'archivada')
                                    <form action="{{ route('admin.empresas.archivar', $empresa) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-red-600 hover:underline"
                                            onclick="return confirm('¿Archivar esta empresa? No se elimina, solo queda archivada.')">
                                            Archivar
                                        </button>
                                    </form>
                                @endif
                            @endcan
                            @can('delete', $empresa)
                                <form action="{{ route('admin.empresas.destroy', $empresa) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline"
                                        onclick="return confirm('¿Eliminar la empresa \'{{ $empresa->nombre }}\' definitivamente? Solo es posible porque todavía no tiene participantes ni usuarios administrativos.')">
                                        Eliminar
                                    </button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-6 text-center text-gray-400">Sin empresas registradas todavía.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $empresas->links() }}
    </div>
@endsection
