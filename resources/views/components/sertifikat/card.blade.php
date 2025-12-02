@props(['sertifikat'])

@php
    use Illuminate\Support\Carbon;

    /** @var \App\Models\Sertifikat $s */
    $s   = $sertifikat;
    $pel = $s->pelatihan;
    $user = $s->pengguna;

    $today = Carbon::today();
    $exp   = $s->tanggal_kedaluwarsa;

    $hariSisa  = null;
    $masaLabel = 'Permanen';
    $masaTone  = 'violet'; // emerald | amber | rose | violet

    if ($exp) {
        $hariSisa = $today->diffInDays($exp, false);

        if ($hariSisa < 0) {
            $masaLabel = 'Kedaluwarsa';
            $masaTone  = 'rose';
        } elseif ($hariSisa <= 60) {
            $masaLabel = 'Akan Habis';
            $masaTone  = 'amber';
        } else {
            $masaLabel = 'Berlaku';
            $masaTone  = 'emerald';
        }
    }

    // Pengunggah = pemilik sertifikat (untuk saat ini)
    if ($user) {
        $uploaderName = $user->nama ?? $user->name ?? 'Tidak diketahui';
    } else {
        $uploaderName = 'Tidak diketahui';
    }

    $createdAt = $s->created_at;

    // ===== Warna border kiri =====
    $toneBorder = [
        'emerald' => 'border-emerald-500',
        'amber'   => 'border-amber-400',
        'rose'    => 'border-rose-500',
        'violet'  => 'border-violet-500',
    ][$masaTone] ?? 'border-slate-200';

    // ===== Shadow kiri berwarna (glow) =====
    $toneShadow = [
        'emerald' => 'shadow-[-6px_0_18px_rgba(16,185,129,0.35)]',
        'amber'   => 'shadow-[-6px_0_18px_rgba(245,158,11,0.35)]',
        'rose'    => 'shadow-[-6px_0_18px_rgba(239,68,68,0.35)]',
        'violet'  => 'shadow-[-6px_0_18px_rgba(139,92,246,0.35)]',
    ][$masaTone] ?? '';

    // ===== Badge warna status masa berlaku =====
    $badgeTone = [
        'emerald' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
        'amber'   => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
        'rose'    => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
        'violet'  => 'bg-violet-50 text-violet-700 ring-1 ring-violet-200',
    ][$masaTone] ?? 'bg-slate-50 text-slate-700 ring-1 ring-slate-200';
@endphp

<div class="rounded-2xl bg-white border shadow-sm overflow-hidden {{ $toneShadow }}">
    <div class="border-l-4 {{ $toneBorder }}">
        <div class="px-4 pt-4 sm:px-5 sm:pt-4">
            <div class="flex flex-col gap-3">
                {{-- Header: judul + status --}}
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base sm:text-lg font-semibold text-gray-900">
                            {{ $pel->judul ?? 'Nama Pelatihan' }}
                        </h3>

                        <div class="mt-1 text-xs sm:text-sm text-gray-500 flex flex-wrap gap-x-3 gap-y-1">
                            <span>
                                Nomor:
                                <span class="font-medium text-gray-800">
                                    {{ $s->nomor_sertifikat ?? '—' }}
                                </span>
                            </span>

                            @if ($pel && $pel->jenis)
                                <span
                                    class="inline-flex items-center rounded-full bg-purple-50 px-2 py-0.5 text-[11px] font-medium text-purple-700 ring-1 ring-purple-200">
                                    {{ $pel->jenis }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-col items-end gap-1">
                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $badgeTone }}">
                            {{ $masaLabel }}
                        </span>

                        @if (!is_null($hariSisa))
                            <span class="text-[11px] text-gray-500">
                                @if ($hariSisa >= 0)
                                    {{ $hariSisa }} hari tersisa
                                @else
                                    {{ abs($hariSisa) }} hari lewat
                                @endif
                            </span>
                        @endif
                    </div>
                </div>

                {{-- Detail tanggal & pemilik --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-sm text-gray-700 mt-2">
                    <div class="space-y-1">
                        <div>
                            <span class="text-gray-500 text-xs">Diterbitkan</span><br>
                            <span class="font-medium">
                                {{ optional($s->tanggal_terbit)->format('d/m/Y') ?? '—' }}
                            </span>
                        </div>
                        <div>
                            <span class="text-gray-500 text-xs">Berlaku hingga</span><br>
                            <span class="font-medium">
                                @if ($exp)
                                    {{ $exp->format('d/m/Y') }}
                                @else
                                    Permanen
                                @endif
                            </span>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <div>
                            <span class="text-gray-500 text-xs">Pemilik Sertifikat</span><br>
                            <span class="font-medium">
                                {{ $uploaderName }}
                            </span>
                        </div>
                        <div>
                            <span class="text-gray-500 text-xs">Diunggah pada</span><br>
                            <span class="font-medium">
                                {{ $createdAt ? $createdAt->format('d M Y H:i') : '—' }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Footer: audit trail + tombol --}}
                <div class="mt-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-t border-gray-100 py-3 ">
                    <div class="text-[11px] text-gray-500">
                        Diunggah oleh
                        <span class="font-medium text-gray-800">{{ $uploaderName }}</span>
                        @if ($createdAt)
                            pada {{ $createdAt->format('d M Y H:i') }}
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-2 justify-end">
                        <a href="{{ route('sertifikat.download', $s) }}"
                           class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
                            <x-heroicon-o-arrow-down-tray class="w-4 h-4" />
                            Unduh Sertifikat
                        </a>

                        <a href="{{ route('sertifikat.show', $s) }}"
                           class="inline-flex items-center gap-1.5 rounded-xl border border-gray-300 bg-white px-4 py-1.5 text-xs font-medium text-gray-800 hover:bg-gray-50">
                            <x-heroicon-o-eye class="w-4 h-4" />
                            Lihat Detail
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
