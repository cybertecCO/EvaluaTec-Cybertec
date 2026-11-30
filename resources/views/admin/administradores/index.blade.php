@extends('layouts.admin')

@section('titulo', 'Usuarios administrativos')

@section('contenido')
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-cybertec-navy">Usuarios administrativos</h1>
            <p class="text-sm text-gray-500">Perfiles: Super Admin, Administrador (de una empresa) y Usuario avanzado (solo lectura).</p>
        </div>
        @can('create', \App\Models\Administrador::class)
            <a href="{{ route('admin.administradores.create') }}"
               class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                + Nuevo usuario
            </a>
        @endcan
    </div>

    @if ($empresas->isNotEmpty())
        <form method="GET" class="flex flex-wrap items-end gap-3 mb-4">
            <div>
                <label class="block text-xs text-gray-500 mb-1">Empresa</label>
                <select name="empresa_id" class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                    <option value="">Todas</option>
                    @foreach ($empresas as $empresa)
                        <option value="{{ $empresa->id }}" @selected(request('empresa_id') == $empresa->id)>{{ $empresa->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="text-sm bg-gray-100 hover:bg-gray-200 px-4 py-2 rounded-md">Filtrar</button>
        </form>
    @endif

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-left">
                <tr>
                    <th class="px-4 py-3">Nombre</th>
                    <th class="px-4 py-3">Correo</th>
                    <th class="px-4 py-3">Perfil</th>
                    <th class="px-4 py-3">Empresa</th>
                    <th class="px-4 py-3">Área</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($usuarios as $usuario)
                    <tr>
                        <td class="px-4 py-3">{{ $usuario->nombre }}</td>
                        <td class="px-4 py-3 text-gray-500">{{ $usuario->email }}</td>
                        <td class="px-4 py-3">
                            <span @class([
                                'px-2 py-1 rounded-full text-xs font-medium',
                                'bg-cybertec-navy/10 text-cybertec-navy' => $usuario->esGeneral(),
                                'bg-cybertec-blue/10 text-cybertec-blue' => $usuario->esDeEmpresa(),
                                'bg-gray-100 text-gray-600' => $usuario->esSupervisor(),
                            ])>
                                {{ $usuario->rolVisible() }}
                            </span>
                        </td>
                        <td class="px-4 py-3">{{ $usuario->empresa->nombre ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-500">
                            {{ $usuario->esSupervisor() ? ($usuario->area->nombre ?? 'Todas') : '—' }}
                        </td>
                        <td class="px-4 py-3">
                            <span @class([
                                'px-2 py-1 rounded-full text-xs font-medium',
                                'bg-green-100 text-green-700' => $usuario->estado === 'activo',
                                'bg-gray-100 text-gray-600' => $usuario->estado === 'inactivo',
                            ])>
                                {{ ucfirst($usuario->estado) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-3">
                            @can('update', $usuario)
                                <a href="{{ route('admin.administradores.edit', $usuario) }}" class="text-cybertec-blue hover:underline">Editar</a>
                                @if ($usuario->id !== auth()->id())
                                    <form action="{{ route('admin.administradores.alternar-estado', $usuario) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-gray-500 hover:underline">
                                            {{ $usuario->estado === 'activo' ? 'Desactivar' : 'Activar' }}
                                        </button>
                                    </form>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-gray-400">Sin usuarios registrados todavía.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $usuarios->links() }}
    </div>
@endsection
