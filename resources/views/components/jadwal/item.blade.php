@props([
    'title',
    'badges' => [],     // ['Diperlukan', 'Pelatihan']
    'meta'   => [],     // ['Nomor' => 'xxx', 'Kedaluwarsa' => '01/01/2026']
    'danger' => false,  // true = kartu merah / warning
    'actions' => [],    // [['label' => 'xxx','href'=>'#','style'=>'solid|outline','color'=>'emerald|rose|gray']]
])

@php
    $border = $danger ? 'border-rose-200 bg-rose-50/40' : 'border-gray-200 bg-white';
@endphp

<div class="rounded-2xl border {{ $border }} p-4 sm:p-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        {{-- Kiri: title + meta --}}
        <div class="min-w-0 space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <h3 class="text-sm font-semibold text-gray-900">{{ $title }}</h3>

                {{-- Badges --}}
                @foreach ($badges as $b)
                    <span class="inline-flex items-center rounded-full bg-slate-50 px-2 py-0.5 text-[11px] font-medium text-slate-700 ring-1 ring-inset ring-slate-200">
                        {{ $b }}
                    </span>
                @endforeach
            </div>

            @if (!empty($meta))
                <dl class="mt-1 space-y-0.5 text-xs text-gray-600">
                    @foreach ($meta as $k => $v)
                        @if ($v)
                            <div class="flex gap-1.5">
                                <dt class="font-medium">{{ $k }}:</dt>
                                <dd class="truncate">{{ $v }}</dd>
                            </div>
                        @endif
                    @endforeach
                </dl>
            @endif
        </div>

        {{-- Kanan: tombol --}}
        @if (!empty($actions))
            <div class="flex flex-wrap justify-end gap-2">
                @foreach ($actions as $act)
                    @php
                        $style = $act['style'] ?? 'solid';
                        $color = $act['color'] ?? 'gray';

                        $solidClass = match ($color) {
                            'emerald' => 'bg-emerald-600 hover:bg-emerald-700 text-white',
                            'rose'    => 'bg-rose-600 hover:bg-rose-700 text-white',
                            default   => 'bg-gray-900 hover:bg-black text-white',
                        };

                        $outlineClass = match ($color) {
                            'emerald' => 'border border-emerald-300 text-emerald-800 hover:bg-emerald-50',
                            'rose'    => 'border border-rose-300 text-rose-800 hover:bg-rose-50',
                            default   => 'border border-gray-300 text-gray-800 hover:bg-gray-50',
                        };

                        $btnClass = $style === 'solid' ? $solidClass : $outlineClass;
                    @endphp

                    <a href="{{ $act['href'] }}"
                       class="inline-flex items-center rounded-xl px-3 py-1.5 text-xs font-medium {{ $btnClass }}">
                        {{ $act['label'] }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>
