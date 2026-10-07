@props(['modelo', 'label'])

<div>
    <label for="{{ $modelo }}" class="block text-sm font-medium text-gray-700 mb-1">{{ $label }}</label>
    <input type="date" id="{{ $modelo }}" wire:model="{{ $modelo }}"
           class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
    @error($modelo) <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
