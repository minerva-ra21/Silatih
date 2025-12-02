{{-- resources/views/components/filter/button.blade.php --}}
@props(['title' => 'Filter'])

<button type="button"
    class="inline-flex items-center gap-2 rounded-2xl border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
    <x-heroicon-o-funnel class="w-4 h-4" />
    <span>{{ $title }}</span>
</button>
