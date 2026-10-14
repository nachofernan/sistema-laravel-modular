<x-app-layout>
    <x-page-header title="Seguimiento de Órdenes de Compra — {{ $tipo === 'material' ? 'Materiales' : 'Servicios' }}">
        <x-slot:actions>
            @if ($tipo === 'material')
                @can('SeguimientoOC/OC/Ver')
                    <div x-data="{ abierto: false, periodo: '6m' }" @keydown.escape.window="abierto = false">
                        <button type="button" @click="abierto = true"
                                class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm rounded-md transition-colors">
                            Exportar reporte
                        </button>

                        <div x-show="abierto" x-cloak
                             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-500/75 px-4">
                            <form method="GET" action="{{ route('seguimientooc.materiales.exportar') }}"
                                  @click.outside="abierto = false" @submit="setTimeout(() => abierto = false, 300)"
                                  class="w-full max-w-md bg-white rounded-lg shadow-xl p-6 space-y-4">
                                <h3 class="text-lg font-medium text-gray-900">Exportar reporte de materiales</h3>
                                <p class="text-sm text-gray-500">Se incluyen las OC activas y archivadas, según su fecha de suscripción.</p>

                                <div class="space-y-2 text-sm text-gray-700">
                                    <label class="flex items-center gap-2"><input type="radio" name="periodo" value="3m" x-model="periodo"> Últimos 3 meses</label>
                                    <label class="flex items-center gap-2"><input type="radio" name="periodo" value="6m" x-model="periodo"> Últimos 6 meses</label>
                                    <label class="flex items-center gap-2"><input type="radio" name="periodo" value="1a" x-model="periodo"> Último año</label>
                                    <label class="flex items-center gap-2">
                                        <input type="radio" name="periodo" value="anio" x-model="periodo"> Año
                                        <select name="anio" :disabled="periodo !== 'anio'" class="rounded-md border-gray-300 text-sm py-1">
                                            @foreach ($anios as $anio)
                                                <option value="{{ $anio }}">{{ $anio }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label class="flex items-center gap-2"><input type="radio" name="periodo" value="todo" x-model="periodo"> Todo</label>
                                </div>

                                <div class="flex justify-end gap-2 pt-2">
                                    <button type="button" @click="abierto = false"
                                            class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm rounded-md">Cancelar</button>
                                    <button type="submit"
                                            class="px-3 py-1.5 bg-blue-500 hover:bg-blue-600 text-white text-sm rounded-md">Descargar</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endcan
            @endif

            @can('SeguimientoOC/OC/Crear')
                <a href="{{ route('seguimientooc.ordenes-compra.create', ['tipo' => $tipo]) }}"
                   class="px-3 py-1.5 bg-blue-500 hover:bg-blue-600 text-white text-sm rounded-md transition-colors">
                    + Nueva OC
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="w-full mx-auto mt-4 mb-12">
        @livewire(\App\Livewire\SeguimientoOC\OrdenesCompra\Index\Search::class, ['tipo' => $tipo])
    </div>
</x-app-layout>
