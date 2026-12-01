{{-- Modal de rango de fechas de un reporte Excel (es un GET). Recibe: $ruta, $titulo, $boton, $fecha. --}}
<div x-data="{ abierto: false, todos: false }" @keydown.escape.window="abierto = false">
    <button type="button" @click="abierto = true"
            class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm rounded-md transition-colors">
        {{ $boton }}
    </button>

    <div x-show="abierto" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-gray-500/75 px-4">
        <form method="GET" action="{{ route($ruta) }}"
              @click.outside="abierto = false" @submit="setTimeout(() => abierto = false, 300)"
              class="w-full max-w-md bg-white rounded-lg shadow-xl p-6 space-y-4">
            <h3 class="text-lg font-medium text-gray-900">{{ $titulo }}</h3>
            <p class="text-sm text-gray-500">Se incluyen las OC activas y archivadas, según su fecha de {{ $fecha }}.</p>

            <div class="space-y-3 text-sm text-gray-700">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Desde</label>
                        <input type="date" name="desde" x-bind:disabled="todos"
                               class="w-full rounded-md border-gray-300 text-sm py-1 disabled:bg-gray-100 disabled:text-gray-400">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Hasta</label>
                        <input type="date" name="hasta" x-bind:disabled="todos"
                               class="w-full rounded-md border-gray-300 text-sm py-1 disabled:bg-gray-100 disabled:text-gray-400">
                    </div>
                </div>
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="todos" value="1" x-model="todos"> Todos los registros
                </label>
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
