@extends('layouts.admin')

@section('titulo', 'Plantillas de diploma')

@section('contenido')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy">Plantillas de diploma</h1>
        @can('create', \App\Models\PlantillaDiploma::class)
            <a href="{{ route('admin.plantillas-diploma.create') }}"
               class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                + Nueva plantilla
            </a>
        @endcan
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-left">
                <tr>
                    <th class="px-4 py-3">Nombre</th>
                    <th class="px-4 py-3">Ámbito</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($plantillas as $plantilla)
                    <tr>
                        <td class="px-4 py-3">{{ $plantilla->nombre }}</td>
                        <td class="px-4 py-3 text-gray-500">
                            {{ $plantilla->empresa?->nombre ?? 'Global (Cybertec)' }}
                            @if ($plantilla->empresa_id && $plantilla->empresa?->plantilla_diploma_default_id === $plantilla->id)
                                <span class="ml-1 px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700">Predeterminada</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span @class([
                                'px-2 py-1 rounded-full text-xs font-medium',
                                'bg-green-100 text-green-700' => $plantilla->activa,
                                'bg-gray-100 text-gray-600' => ! $plantilla->activa,
                            ])>
                                {{ $plantilla->activa ? 'Activa' : 'Inactiva' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.plantillas-diploma.edit', $plantilla) }}" class="text-cybertec-blue hover:underline">Editar</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-6 text-center text-gray-400">Sin plantillas todavía.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $plantillas->links() }}
    </div>
@endsection
