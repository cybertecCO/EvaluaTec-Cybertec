@extends('layouts.admin')

@section('titulo', 'Bancos de preguntas')

@section('contenido')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">Bancos de preguntas</h1>
        @can('create', \App\Models\BancoPreguntas::class)
            <a href="{{ route('admin.bancos-preguntas.create') }}"
               class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                + Nuevo banco
            </a>
        @endcan
    </div>

    @if ($empresas->isNotEmpty())
        <form method="GET" class="mb-4">
            <select name="empresa_id" onchange="this.form.submit()"
                class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                <option value="">Todas las empresas</option>
                @foreach ($empresas as $empresa)
                    <option value="{{ $empresa->id }}" @selected(request('empresa_id') == $empresa->id)>
                        {{ $empresa->nombre }}
                    </option>
                @endforeach
            </select>
        </form>
    @endif

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-left">
                <tr>
                    <th class="px-4 py-3">Nombre</th>
                    @if ($empresas->isNotEmpty())
                        <th class="px-4 py-3">Empresa</th>
                    @endif
                    <th class="px-4 py-3">Capacitación</th>
                    <th class="px-4 py-3">Preguntas</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($bancos as $banco)
                    <tr>
                        <td class="px-4 py-3">{{ $banco->nombre }}</td>
                        @if ($empresas->isNotEmpty())
                            <td class="px-4 py-3 text-gray-500">{{ $banco->empresa->nombre }}</td>
                        @endif
                        <td class="px-4 py-3 text-gray-500">{{ $banco->capacitacion?->nombre ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-500">{{ $banco->preguntas_count }}</td>
                        <td class="px-4 py-3">
                            <span @class([
                                'px-2 py-1 rounded-full text-xs font-medium',
                                'bg-green-100 text-green-700' => $banco->estado === 'activo',
                                'bg-gray-100 text-gray-600' => $banco->estado === 'archivado',
                            ])>
                                {{ ucfirst($banco->estado) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.bancos-preguntas.edit', $banco) }}" class="text-cybertec-blue hover:underline">Ver / Editar</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-gray-400">Sin bancos de preguntas todavía.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $bancos->links() }}
    </div>
@endsection
