<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name', 'SILATIH') }}</title>

    {{-- Vite + Tailwind --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="h-full bg-gray-50 text-gray-800 antialiased">

<noscript>
    <div class="bg-amber-100 text-amber-800 px-4 py-2 text-sm text-center">
        JavaScript dimatikan. Beberapa fitur mungkin tidak bekerja.
    </div>
</noscript>

{{-- ==================== FRAME UTAMA ==================== --}}
<div class="h-full flex overflow-hidden">

    {{-- ===== SIDEBAR: kolom kiri, full tinggi, tidak ikut scroll ===== --}}
    <aside
        id="app-sidebar"
        class="flex w-64 flex-col border-r border-gray-200 bg-white"
    >
        @include('partials.sidebar')
    </aside>

    {{-- ===== AREA KANAN: topbar + konten scrollable ===== --}}
    <div class="flex-1 flex flex-col bg-gray-50">

        {{-- Topbar (tidak ikut scroll karena area scroll hanya <main>) --}}
        <div class="flex-none bg-white border-b border-gray-200">
            <div class="px-4 md:px-6">
                {{-- partial topbar kamu sudah pakai <header> di dalamnya, jadi di sini cukup div --}}
                @include('partials.topbar')
            </div>
        </div>

        {{-- Flash message --}}
        <div class="flex-none px-4 md:px-6">
            @if (session('success'))
                <div id="flash-success"
                     class="mt-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700">
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div id="flash-error"
                     class="mt-4 rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
                    {{ session('error') }}
                </div>
            @endif
        </div>

        {{-- Header halaman opsional --}}
        @hasSection('page_header')
            <div class="flex-none px-4 md:px-6 mt-6">
                @yield('page_header')
            </div>
        @endif

        {{-- Konten utama: HANYA bagian ini yang scroll --}}
        <main class="flex-1 overflow-y-auto">
            <div class="px-4 md:px-6 py-6">
                {{ $slot ?? '' }}
                @yield('content')
            </div>
        </main>

        {{-- Footer di bawah area kanan --}}
        <footer class="flex-none border-t border-gray-200 bg-white">
            <div class="px-4 md:px-6 py-4 text-xs text-gray-500">
                © {{ date('Y') }} {{ config('app.name', 'SILATIH') }} · Dibangun untuk Departemen SISMAN
            </div>
        </footer>
    </div>
</div>

@stack('modals')
@stack('scripts')

<script>
    // Auto-dismiss flash
    window.addEventListener('load', () => {
        const ok = document.getElementById('flash-success');
        const err = document.getElementById('flash-error');
        [ok, err].forEach(el => {
            if (el) setTimeout(() => el.style.display = 'none', 4000);
        });
    });

    // (Opsional) toggle sidebar untuk layar kecil.
    // Kalau belum butuh mobile, biarkan saja.
    (function () {
        const btn = document.getElementById('btn-toggle-sidebar');
        const aside = document.getElementById('app-sidebar');
        if (!btn || !aside) return;

        btn.addEventListener('click', () => {
            aside.classList.toggle('hidden');
            aside.classList.toggle('fixed');
            aside.classList.toggle('inset-0');
            aside.classList.toggle('z-40');
            aside.classList.toggle('shadow-xl');
        });
    })();
</script>

</body>
</html>