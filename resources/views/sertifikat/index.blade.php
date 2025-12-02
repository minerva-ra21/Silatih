{{-- resources/views/sertifikat/index.blade.php --}}
@extends('layouts.app', ['title' => 'Sertifikat'])

@section('content')
    <div class="space-y-6">
        {{-- Ringkasan 4 kartu di header --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <x-dashboard.stat title="Total Sertifikat" :value="$total ?? 0" tone="primary" />
            <x-dashboard.stat title="Berlaku" :value="$berlaku ?? 0" tone="ok" />
            <x-dashboard.stat title="Akan Habis" :value="$akanHabis ?? 0" tone="warn" />
            <x-dashboard.stat title="Permanen" :value="$permanen ?? 0" tone="violet" />
        </div>

        {{-- Search & Filters --}}
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <form method="GET" action="{{ route('sertifikat.index') }}" class="flex-1">
                <input type="text" name="q" value="{{ request('q') }}"
                    placeholder="Cari nama pelatihan atau nomor sertifikat..."
                    class="w-full rounded-2xl border-gray-300 focus:border-indigo-400 focus:ring-indigo-400 text-sm px-4 py-2.5">
            </form>
            <div class="flex items-center gap-2">
                <x-filter.button title="Semua Jenis" />
                <x-filter.button title="Semua Status" />
                <x-filter.button title="Waktu Terbit" />
                <x-filter.button title="Masa Berlaku" />
            </div>
        </div>

        {{-- Peringatan --}}
        @if (($akanHabis ?? 0) > 0)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                Anda memiliki {{ $akanHabis }} sertifikat yang akan kedaluwarsa. Segera jadwalkan pelatihan pembaruan
                untuk mempertahankan validitas sertifikat.
            </div>
        @endif

        {{-- Daftar sertifikat --}}
        <div class="space-y-4">
            @forelse(($items ?? []) as $s)
                <x-sertifikat.card :sertifikat="$s" />
            @empty
                <div class="bg-white rounded-2xl border p-6 text-sm text-gray-500">
                    Belum ada sertifikat.
                </div>
            @endforelse
        </div>
    </div>
@endsection
