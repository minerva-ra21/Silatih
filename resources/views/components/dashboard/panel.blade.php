@props(['title'=>''])
<div class="bg-white rounded-2xl border border-gray-200">
    <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
        <h2 class="text-sm font-semibold text-gray-700">{{ $title }}</h2>
        {{ $actions ?? '' }}
    </div>
    <div class="p-4">
        {{ $slot }}
    </div>
</div>
