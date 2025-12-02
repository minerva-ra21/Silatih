@extends('layouts.app', ['title' => 'Jadwal Pelatihan'])

@section('content')
    <div class="space-y-6">
        <h1 class="text-2xl font-semibold text-gray-800">Jadwal Pelatihan</h1>
        <p class="text-sm text-gray-500">
            Lihat pelatihan yang perlu dilakukan dan sertifikat yang perlu diperbarui.
        </p>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- ================== KIRI: BELUM DILAKUKAN ================== --}}
            <section class="bg-white rounded-2xl border border-gray-200">
                <div class="px-4 py-3 border-b border-gray-100">
                    <h2 class="text-sm font-semibold text-gray-700">Belum Dilakukan</h2>
                </div>

                <div class="p-4 space-y-3">
                    @forelse(($belumDilakukan ?? []) as $row)
                        @php
                            /** @var \App\Models\PendaftaranPelatihan $pendaftaran */
                            $pendaftaran = $row->pendaftaran;
                            /** @var \App\Models\Pelatihan $pel */
                            $pel = $row->pelatihan;

                            $statusOptions = \App\Models\PendaftaranPelatihan::statusOptions();
                            $statusDb = $pendaftaran->status_keikutsertaan;
                        @endphp

                        <div class="rounded-3xl border border-gray-200 bg-white shadow-sm px-4 py-4 sm:px-5 sm:py-5">
                            <div class="space-y-3">
                                {{-- BARIS ATAS: info + status --}}
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                    {{-- Kiri: judul + badge + meta --}}
                                    <div class="min-w-0 space-y-1.5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="text-sm sm:text-base font-semibold text-gray-900">
                                                {{ $pel->judul }}
                                            </h3>

                                            {{-- badge "Diperlukan" --}}
                                            <span
                                                class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700 ring-1 ring-amber-200">
                                                Diperlukan
                                            </span>

                                            {{-- badge jenis pelatihan --}}
                                            <span
                                                class="inline-flex items-center rounded-full bg-slate-50 px-2 py-0.5 text-[11px] font-medium text-slate-700 ring-1 ring-slate-200">
                                                {{ $pel->jenis ?? 'Pelatihan' }}
                                            </span>
                                        </div>

                                        <dl class="mt-2 space-y-0.5 text-xs sm:text-sm text-gray-600">
                                            <div class="flex gap-1.5">
                                                <dt class="font-medium">Tanggal:</dt>
                                                <dd>
                                                    {{ optional($pel->tanggal_pelaksanaan)->format('d/m/Y') ?? '—' }}
                                                </dd>
                                            </div>
                                            <div class="flex gap-1.5">
                                                <dt class="font-medium">Lokasi:</dt>
                                                <dd class="truncate">
                                                    {{ $pel->lokasi ?? '—' }}
                                                </dd>
                                            </div>
                                        </dl>
                                    </div>

                                    {{-- Kanan: dropdown status --}}
                                    <div class="flex flex-col items-end gap-2">
                                        <div class="text-right">
                                            <label class="block text-[11px] font-medium text-gray-500 mb-1">
                                                Status keikutsertaan
                                            </label>
                                            <form method="POST"
                                                action="{{ route('pendaftaran.update-status', $pendaftaran->id) }}">
                                                @csrf
                                                @method('PATCH')

                                                <div class="relative inline-block">
                                                    <select name="status_keikutsertaan"
                                                        class="appearance-none w-44 rounded-full border border-gray-300 bg-gray-50 pr-9 pl-3 py-1.5 text-xs text-gray-800 focus:border-gray-900 focus:ring-gray-900/60"
                                                        onchange="this.form.submit()">
                                                        @foreach ($statusOptions as $value => $label)
                                                            @continue($value === \App\Models\PendaftaranPelatihan::KEIKUTSERTAAN_BERSERTIFIKAT)
                                                            <option value="{{ $value }}"
                                                                @selected($value === $statusDb)>
                                                                {{ $label }}
                                                            </option>
                                                        @endforeach
                                                    </select>

                                                    {{-- icon dropdown, ada padding dari border kanan --}}
                                                    <x-heroicon-o-chevron-down
                                                        class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400" />
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                {{-- BARIS BAWAH: tombol aksinya sejajar satu baris --}}
                                <div class="flex flex-wrap justify-end gap-2 pt-1">
                                    <a href="{{ route('pelatihan.show', $pel) }}"
                                        class="inline-flex items-center rounded-xl border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-800 hover:bg-gray-50">
                                        Jadwalkan
                                    </a>

                                    <a href="{{ route('sertifikat.index', ['upload' => 1, 'pelatihan' => $pel->id]) }}"
                                        class="inline-flex items-center rounded-xl bg-gray-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-black">
                                        Upload Sertifikat
                                    </a>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-sm text-gray-500">Tidak ada item.</div>
                    @endforelse
                </div>
            </section>

            {{-- ================== KANAN: PERLU PEMBARUAN ================== --}}
            <section class="bg-white rounded-2xl border border-gray-200">
                <div class="px-4 py-3 border-b border-gray-100 flex items-center gap-2">
                    <h2 class="text-sm font-semibold text-gray-700">Perlu Pembaruan</h2>
                    <span class="text-[11px] px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200">
                        {{ count($perluPembaruan ?? []) }}
                    </span>
                </div>

                <div class="p-4 space-y-3">
                    @forelse(($perluPembaruan ?? []) as $s)
                        <x-jadwal.item :title="$s->pelatihan->judul ?? '-'" :badges="['Pembaruan', 'Sertifikasi']" :meta="[
                            'Nomor' => $s->nomor_sertifikat,
                            'Kedaluwarsa' => optional($s->tanggal_kedaluwarsa)->format('d/m/Y'),
                        ]" :danger="true"
                            :actions="[
                                [
                                    'label' => 'Jadwalkan Ulang',
                                    'href' => route('pelatihan.index', ['prefill' => $s->pelatihan_id]),
                                    'style' => 'outline',
                                ],
                                [
                                    'label' => 'Upload Baru',
                                    'href' => route('sertifikat.index', [
                                        'upload' => 1,
                                        'pelatihan' => $s->pelatihan_id,
                                    ]),
                                    'style' => 'solid',
                                    'color' => 'emerald',
                                ],
                            ]" />
                    @empty
                        <div class="text-sm text-gray-500">Tidak ada item.</div>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="bg-blue-50 border border-blue-200 text-blue-800 rounded-2xl p-4 text-sm">
            <strong>Tips:</strong> gunakan tombol <em>Upload Sertifikat</em> segera setelah pelatihan selesai.
        </div>
    </div>
@endsection
