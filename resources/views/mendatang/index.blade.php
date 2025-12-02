@extends('layouts.app', ['title' => 'Pelatihan Mendatang'])

@section('content')
<div class="space-y-6">
    {{-- Pengumuman LC --}}
    <div class="bg-blue-50 border border-blue-200 text-blue-800 rounded-2xl p-4">
        <div class="text-sm font-semibold">Pengumuman Learning Champion</div>
        <div class="mt-2 text-sm leading-6">
            {!! nl2br(e($pengumuman ?? 'Belum ada pengumuman.')) !!}
        </div>
    </div>

    {{-- Grid kartu pelatihan --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        @forelse(($items ?? []) as $p)
            <div class="bg-white rounded-2xl border p-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-sm font-semibold text-gray-800">{{ $p->judul }}</div>
                        <div class="mt-1 text-xs text-gray-600">
                            {{ \Illuminate\Support\Carbon::parse($p->tanggal_pelaksanaan)->translatedFormat('d M Y') }}
                            @if($p->tanggal_selesai) — {{ \Illuminate\Support\Carbon::parse($p->tanggal_selesai)->translatedFormat('d M Y') }} @endif
                            @if($p->lokasi_umum) · {{ $p->lokasi_umum }} @endif
                        </div>
                        <p class="mt-2 text-sm text-gray-600 line-clamp-3">{{ $p->deskripsi }}</p>
                    </div>
                    <form method="GET" action="{{ route('pelatihan.index') }}">
                        {{-- Saat klik daftar → arahkan ke halaman Pelatihan + open form (nanti via query flag) --}}
                        <input type="hidden" name="prefill" value="{{ $p->id }}">
                        <button class="px-3 py-1.5 rounded-lg border text-sm hover:bg-gray-50">Daftar</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border p-6 text-sm text-gray-500">Belum ada daftar pelatihan.</div>
        @endforelse
    </div>
</div>
@endsection
