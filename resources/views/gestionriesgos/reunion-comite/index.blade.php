@extends('layouts.gestionriesgos')
@section('title', 'Reuniones de comité')

@section('gestionriesgos')
<div class="space-y-6">

    <x-page-header title="Reuniones de comité">
        <x-slot:subtitle><span class="text-sm text-gray-500">{{ $reuniones->total() }} reunión(es) registrada(s)</span></x-slot:subtitle>
        <x-slot:actions>
            @can('create', App\Models\GestionRiesgos\ReunionComite::class)
                <a href="{{ route('gestionriesgos.reuniones-comite.create') }}"
                   class="px-3 py-1.5 bg-blue-500 hover:bg-blue-600 text-white text-sm rounded-md transition-colors">
                    + Nueva reunión
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">N°</th>
                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Fecha</th>
                    <th class="px-4 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Registros asociados</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($reuniones as $reunion)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-medium">
                            <a href="{{ route('gestionriesgos.reuniones-comite.show', $reunion) }}" class="text-indigo-600 hover:underline">
                                {{ $reunion->numero }}
                            </a>
                        </td>
                        <td class="px-4 py-3 text-gray-700">{{ $reunion->fecha->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 text-right text-gray-700">{{ $reunion->actualizaciones_count }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-4 py-8 text-center text-gray-500">Todavía no hay reuniones de comité cargadas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $reuniones->links() }}
</div>
@endsection
