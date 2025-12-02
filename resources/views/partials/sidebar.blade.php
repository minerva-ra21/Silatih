@php
    $isActive = function ($patterns) {
        foreach ((array) $patterns as $p) {
            if (request()->routeIs($p)) {
                return true;
            }
        }
        return false;
    };

    $menus = [
        ['label' => 'Dashboard', 'icon' => 'heroicon-o-home', 'route' => 'dashboard', 'match' => ['dashboard']],
        [
            'label' => 'Pelatihan',
            'icon' => 'heroicon-o-book-open',
            'route' => 'pelatihan.index',
            'match' => ['pelatihan.*'],
        ],
        // [
        //     'label' => 'Pelatihan Mendatang',
        //     'icon' => 'heroicon-o-calendar-days',
        //     'route' => 'mendatang.index',
        //     'match' => ['mendatang.*'],
        // ],
        ['label' => 'Jadwal', 'icon' => 'heroicon-o-calendar', 'route' => 'jadwal.index', 'match' => ['jadwal.*']],
        [
            'label' => 'Sertifikat',
            'icon' => 'heroicon-o-academic-cap',
            'route' => 'sertifikat.index',
            'match' => ['sertifikat.*'],
        ],
        [
            'label' => 'Export Data',
            'icon' => 'heroicon-o-arrow-down-tray',
            'route' => 'export.index',
            'match' => ['export.*'],
        ],
    ];
@endphp

<div class="flex h-full flex-col">
    {{-- Brand --}}
    <div class="p-4 border-b border-gray-200">
        <div class="text-sm font-semibold text-gray-800">SILATIH</div>
        <div class="text-[11px] text-gray-500 -mt-0.5">Sistem Informasi Pelatihan & Sertifikat</div>
    </div>

    {{-- Menu (scroll kalau tinggi) --}}
    <nav class="p-3 space-y-1 flex-1 overflow-y-auto">
        @foreach ($menus as $m)
            @php $active = $isActive($m['match']); @endphp
            <a href="{{ route($m['route']) }}" @if ($active) aria-current="page" @endif
               class="group flex items-center gap-3 px-3 py-2 text-sm rounded-xl
                      {{ $active ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
                <x-dynamic-component :component="$m['icon']" class="w-5 h-5 shrink-0" />
                <span class="truncate">{{ $m['label'] }}</span>
            </a>
        @endforeach
    </nav>

    {{-- Footer: Profil & Logout (tetap di bawah) --}}
    <div class="p-3 border-t border-gray-200">
        <div class="space-y-1 text-[13px]">
            {{-- <a href="{{ ('#') }}" id="btnProfilUser"
               class="flex items-center gap-2 rounded-lg px-3 py-2 text-gray-600 hover:bg-gray-100">
                <x-heroicon-o-arrows-right-left class="w-4 h-4" />
                <span>Profil</span>
            </a> --}}

            <a href="#" id="btnLogout"
               class="flex items-center gap-2 rounded-lg px-3 py-2 text-gray-600 hover:bg-gray-100">
                <x-heroicon-o-arrow-left-on-rectangle class="w-4 h-4" />
                <span>Logout</span>
            </a>
        </div>

        <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">
            @csrf
        </form>
    </div>
</div>

@once
    @push('scripts')
        <script>
            (() => {
                const logoutForm = document.getElementById('logout-form');

                document.getElementById('btnLogout')?.addEventListener('click', (e) => {
                    e.preventDefault();
                    logoutForm.submit();
                });

                document.getElementById('btnSwitchUser')?.addEventListener('click', (e) => {
                    e.preventDefault();
                    logoutForm.submit();
                    setTimeout(() => {
                        window.location.href = "{{ route('login') }}";
                    }, 120);
                });
            })();
        </script>
    @endpush
@endonce
