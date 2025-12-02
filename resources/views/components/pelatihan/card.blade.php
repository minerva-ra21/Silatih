@props(['pelatihan'])
@php $p = $pelatihan; @endphp
<div class="bg-white rounded-2xl border p-4">
    <div class="flex items-start justify-between gap-3">
        <div>
            <div class="text-sm font-semibold text-gray-800">{{ $p->judul }}</div>
            <div class="mt-1 text-xs text-gray-600">
                {{ optional($p->tanggal_pelaksanaan)->format('d/m/Y') }}
                @if($p->tanggal_selesai) — {{ optional($p->tanggal_selesai)->format('d/m/Y') }} @endif
                @if($p->lokasi_umum) · {{ $p->lokasi_umum }} @endif
            </div>
            @if($p->pengumuman)
                <p class="mt-2 text-sm text-gray-600 line-clamp-3">{{ $p->pengumuman }}</p>
            @endif
        </div>
        <div class="flex gap-2">
            <a href="{{ route('pelatihan.show',$p) }}" class="px-3 py-1.5 rounded-lg border text-sm hover:bg-gray-50">Detail</a>
            <a href="{{ route('sertifikat.create',['pelatihan'=>$p->id]) }}" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-sm">Upload Sertifikat</a>
        </div>
    </div>
</div>
