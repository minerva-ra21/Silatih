@extends('layouts.app', ['title' => 'Dashboard'])

@section('content')
@php
    $user = auth()->user();

    // fallback supaya kompatibel dengan controller lama/baru
    $progres        = $progres        ?? $progress_pct     ?? 0;
    $selesai        = $selesai        ?? $selesai_count    ?? 0;
    $terjadwal      = $terjadwal      ?? $terjadwal_count  ?? 0;
    $diperlukan     = $diperlukan     ?? $diperlukan_count ?? 0;
    $perluPembaruan = $perluPembaruan ?? $pembaruan_count  ?? 0;

    $pelatihanDekat       = $pelatihanDekat       ?? $pelatihan_mendatang  ?? collect();
    $sertifikatAkanHabis  = $sertifikatAkanHabis  ?? $panel_akan_habis     ?? collect();
    $sertifikatKadaluarsa = $sertifikatKadaluarsa ?? $panel_butuh_tindakan ?? collect();

    $fmt = fn($d) => $d
        ? \Illuminate\Support\Carbon::parse($d)->translatedFormat('d M Y')
        : '-';
@endphp

<div class="space-y-6">
    {{-- Judul --}}
    <div>
        <h1 class="text-2xl md:text-3xl font-semibold text-gray-800">
            Dashboard Project Minerva
        </h1>
        <p class="text-sm text-gray-500">
            Selamat datang, {{ $user->nama }}
            @if($user->jabatan) — {{ $user->jabatan->nama }}@endif
            @if($user->departemen) · {{ $user->departemen->nama }}@endif
        </p>
    </div>

    {{-- Progress --}}
    <div class="bg-white rounded-2xl border border-gray-200 p-4">
        <div class="text-sm font-medium text-gray-700">Progress Pelatihan</div>
        <div class="text-xs text-gray-500">Tingkat Penyelesaian</div>

        <div class="mt-3 h-2 bg-gray-100 rounded-full overflow-hidden">
            <div class="h-full bg-gray-800"
                 style="width: {{ max(0, min(100, (int) $progres)) }}%"></div>
        </div>
        <div class="mt-2 text-right text-xs text-gray-500">
            {{ (int) $progres }}%
        </div>
    </div>

    {{-- Ringkasan (kartu berwarna seperti di halaman Pelatihan) --}}
    @php
        $statCards = [
            [
                'label'  => 'Selesai',
                'val'    => $selesai,
                'bg'     => 'bg-emerald-50',
                'bd'     => 'border-emerald-200',
                'tx'     => 'text-emerald-700',
                'accent' => 'before:bg-emerald-500',
            ],
            [
                'label'  => 'Terjadwal',
                'val'    => $terjadwal,
                'bg'     => 'bg-sky-50',
                'bd'     => 'border-sky-200',
                'tx'     => 'text-sky-700',
                'accent' => 'before:bg-sky-500',
            ],
            [
                'label'  => 'Diperlukan',
                'val'    => $diperlukan,
                'bg'     => 'bg-amber-50',
                'bd'     => 'border-amber-200',
                'tx'     => 'text-amber-700',
                'accent' => 'before:bg-amber-500',
            ],
            [
                'label'  => 'Pembaruan',
                'val'    => $perluPembaruan,
                'bg'     => 'bg-rose-50',
                'bd'     => 'border-rose-200',
                'tx'     => 'text-rose-700',
                'accent' => 'before:bg-rose-500',
            ],
        ];
    @endphp

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($statCards as $c)
            <div class="relative overflow-hidden rounded-2xl border {{ $c['bd'] }} {{ $c['bg'] }} px-5 py-4">
                <div class="absolute left-0 top-0 h-full w-1 {{ $c['accent'] }} content-['']"></div>
                <div class="text-3xl font-semibold leading-none {{ $c['tx'] }}">{{ $c['val'] }}</div>
                <div class="mt-1 text-sm text-gray-600">{{ $c['label'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- Bawah: pelatihan mendatang + panel sertifikat --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Kiri: Pelatihan mendatang --}}
        <section class="lg:col-span-2 bg-white rounded-2xl border border-gray-200">
            <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-gray-700">
                    Pelatihan Mendatang (≤ 14 hari)
                </h2>
                <a href="{{ route('jadwal.index') }}"
                   class="text-xs text-indigo-600 hover:underline">
                    Lihat semua
                </a>
            </div>

            <div class="p-4">
                @if($pelatihanDekat->isEmpty())
                    <div class="text-sm text-gray-500">
                        Tidak ada pelatihan yang akan dimulai dalam 14 hari.
                    </div>
                @else
                    <ul class="space-y-3">
                        @foreach($pelatihanDekat as $p)
                            <li class="p-3 rounded-xl border border-gray-100
                                       hover:bg-indigo-50/40 hover:border-indigo-200 transition">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <div class="text-sm font-medium text-gray-800">
                                            {{ $p->judul }}
                                        </div>
                                        <div class="mt-1 text-xs text-gray-600">
                                            Tanggal:
                                            <span class="font-medium">
                                                {{ $fmt($p->tanggal_pelaksanaan) }}
                                            </span>
                                            @if($p->lokasi)
                                                · Lokasi: {{ $p->lokasi }}
                                            @endif
                                        </div>
                                    </div>
                                    <a href="{{ route('pelatihan.show', $p) }}"
                                       class="text-xs px-3 py-1 rounded-md border hover:bg-white">
                                        Detail
                                    </a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        {{-- Kanan: Sertifikat --}}
        <aside class="space-y-6">
            <x-dashboard.panel title="Sertifikasi Akan Kadaluarsa (≤ 30 hari)">
                @if($sertifikatAkanHabis->isEmpty())
                    <div class="text-sm text-gray-500">
                        Tidak ada sertifikat yang akan habis masa berlaku dalam 30 hari ke depan.
                    </div>
                @else
                    <ul class="space-y-3">
                        @foreach($sertifikatAkanHabis as $s)
                            <li class="p-3 rounded-xl border border-amber-200 bg-amber-50/40">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <div class="text-sm font-medium text-gray-800">
                                            {{ $s->pelatihan->judul ?? '-' }}
                                        </div>
                                        <div class="mt-1 text-xs text-gray-600">
                                            Berlaku s.d.
                                            <span class="font-medium">
                                                {{ $fmt($s->tanggal_kedaluwarsa) }}
                                            </span>
                                        </div>
                                    </div>
                                    <span class="shrink-0 inline-flex items-center px-2 py-0.5
                                                 rounded-full text-[11px] border bg-amber-50
                                                 text-amber-700 border-amber-200">
                                        Akan habis
                                    </span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-dashboard.panel>

            <x-dashboard.panel title="Butuh Tindakan">
                @if($sertifikatKadaluarsa->isEmpty())
                    <div class="text-sm text-gray-500">
                        Tidak ada sertifikat yang kedaluwarsa.
                    </div>
                @else
                    <ul class="space-y-3">
                        @foreach($sertifikatKadaluarsa as $s)
                            <li class="p-3 rounded-xl border border-rose-200 bg-rose-50/40">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <div class="text-sm font-medium text-gray-800">
                                            {{ $s->pelatihan->judul ?? '-' }}
                                        </div>
                                        <div class="mt-1 text-xs text-gray-600">
                                            Kedaluwarsa:
                                            <span class="font-medium">
                                                {{ $fmt($s->tanggal_kedaluwarsa) }}
                                            </span>
                                        </div>
                                    </div>
                                    <span class="shrink-0 inline-flex items-center px-2 py-0.5
                                                 rounded-full text-[11px] border bg-rose-50
                                                 text-rose-700 border-rose-200">
                                        Kedaluwarsa
                                    </span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-dashboard.panel>
        </aside>
    </div>
</div>
@endsection
