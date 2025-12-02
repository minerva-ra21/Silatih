{{-- resources/views/components/dashboard/stat.blade.php --}}
@props([
    'title' => 'Title',
    'value' => 0,
    'tone'  => 'primary', // primary|ok|warn|violet
])

@php
$styles = [
  'primary' => 'border-sky-200 bg-sky-50 text-sky-700',
  'ok'      => 'border-emerald-200 bg-emerald-50 text-emerald-700',
  'warn'    => 'border-amber-200 bg-amber-50 text-amber-700',
  'violet'  => 'border-violet-200 bg-violet-50 text-violet-700',
][$tone] ?? 'border-slate-200 bg-slate-50 text-slate-700';
@endphp

<div class="relative rounded-2xl border {{ $styles }} p-4">
    <div class="text-[11px] font-medium opacity-80">{{ $title }}</div>
    <div class="mt-2 text-3xl font-semibold leading-none">{{ $value }}</div>
</div>
