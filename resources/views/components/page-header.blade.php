@props(['title', 'subtitle' => null])

<div class="flex justify-between items-center gap-4 mb-2 pb-2 border-b border-gray-200">
    <div class="min-w-0">
        <h1 class="text-2xl font-bold text-gray-900">{{ $title }}</h1>
        @if($subtitle)
            <div class="text-gray-600 mt-1">{{ $subtitle }}</div>
        @endif
    </div>

    @if(isset($actions))
        <div class="flex items-center space-x-2 shrink-0">
            {{ $actions }}
        </div>
    @endif
</div>
