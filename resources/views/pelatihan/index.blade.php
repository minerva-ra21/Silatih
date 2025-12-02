@php
    use App\Models\PendaftaranPelatihan;
@endphp

@extends('layouts.app', ['title' => 'Pelatihan'])

@section('content')
    {{-- ===== Header + tombol ===== --}}
    <div class="mb-4 flex items-start justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Pelatihan</h1>
            <p class="text-sm text-gray-500">Kelola pelatihan dan sertifikat Anda</p>
        </div>
        <button id="btnOpenPelatihanModal"
            class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-700 active:bg-blue-800 shadow-sm">
            <x-heroicon-o-plus class="w-5 h-5" />
            Tambah Pelatihan
        </button>
    </div>

    <div class="space-y-6">
        {{-- ===== Box bantuan biru ===== --}}
        <div class="rounded-2xl border border-blue-200 bg-blue-50/60 p-5">
            <div class="flex items-start gap-3">
                <div class="mt-0.5">
                    <x-heroicon-o-book-open class="w-5 h-5 text-blue-600" />
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-blue-900">Cara Penggunaan:</p>
                    <p class="mt-2 text-sm leading-6 text-blue-900">
                        Klik <span class="font-semibold">"Tambah Pelatihan"</span> untuk menginput pelatihan baru, kemudian
                        jika sudah memiliki sertifikat, unggah sertifikat langsung dari kartu pelatihan.
                    </p>
                </div>
            </div>
        </div>

        {{-- ===== Search + Filter (sementara hanya search) ===== --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-3">
            <form action="{{ route('pelatihan.index') }}" method="GET"
                class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <div class="relative flex-1">
                    <x-heroicon-o-magnifying-glass
                        class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" />
                    <input type="text" name="q" value="{{ $filter['q'] ?? '' }}"
                        placeholder="Cari nama pelatihan atau lokasi..."
                        class="w-full rounded-2xl border-gray-300 bg-gray-50 pl-10 pr-4 py-2.5 text-sm
                                  focus:border-blue-400 focus:bg-white focus:ring-blue-400" />
                </div>
                <div class="flex items-center gap-2">
                    {{-- Placeholder tombol filter, nanti bisa diisi --}}
                    <button type="button"
                        class="inline-flex items-center gap-2 rounded-2xl border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                        <x-heroicon-o-funnel class="w-4 h-4" />
                        <span>Semua Status</span>
                        <x-heroicon-o-chevron-down class="w-4 h-4 text-gray-400" />
                    </button>
                    <button type="button"
                        class="inline-flex items-center gap-2 rounded-2xl border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                        <span>Semua Jenis</span>
                        <x-heroicon-o-chevron-down class="w-4 h-4 text-gray-400" />
                    </button>
                </div>
            </form>
        </div>

        {{-- ===== Daftar Pelatihan ===== --}}
        <div class="space-y-4">
            @forelse(($items ?? []) as $p)
                @php
                    $judul = $p->judul ?? 'Nama Pelatihan';
                    $jenis = $p->jenis ?? 'Pelatihan';
                    $tanggal = $p->tanggal_pelaksanaan
                        ? \Carbon\Carbon::parse($p->tanggal_pelaksanaan)->format('j/n/Y')
                        : null;

                    $sert = $p->sertifikat ?? null;
                    $hasSertifikat = (bool) $sert;
                    $hariTersisa = $p->hari_sisa ?? null;

                    $statusOptions = PendaftaranPelatihan::statusOptions();
                    $statusDb = $p->status_keikutsertaan ?? PendaftaranPelatihan::KEIKUTSERTAAN_BELUM_TERLAKSANA;
                    $labelStatus = $hasSertifikat
                        ? $statusOptions[PendaftaranPelatihan::KEIKUTSERTAAN_BERSERTIFIKAT]
                        : $statusOptions[$statusDb] ??
                            $statusOptions[PendaftaranPelatihan::KEIKUTSERTAAN_BELUM_TERLAKSANA];
                @endphp

                <div class="rounded-2xl border border-gray-200 bg-white">
                    <div class="pt-4 px-4 sm:p-3">
                        <div class="flex flex-col gap-2">
                            {{-- Baris atas: info + status --}}
                            <div class="flex items-start justify-between gap-3">
                                {{-- Kiri: info pelatihan --}}
                                <div class="min-w-0">
                                    <h3 class="text-lg font-semibold text-gray-900">{{ $judul }}</h3>

                                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-2 text-sm text-gray-600">
                                        {{-- Tanggal --}}
                                        <span class="inline-flex items-center gap-1.5">
                                            <x-heroicon-o-calendar class="w-4 h-4" />
                                            {{ $tanggal ?? '—' }}
                                        </span>

                                        {{-- Jenis --}}
                                        <span
                                            class="inline-flex items-center rounded-full bg-purple-50 px-2 py-0.5 text-[11px] font-medium text-purple-700 ring-1 ring-inset ring-purple-200">
                                            {{ $jenis }}
                                        </span>

                                        {{-- Moda --}}
                                        @if (!empty($p->moda))
                                            <span class="inline-flex items-center gap-1.5">
                                                <x-heroicon-o-computer-desktop class="w-4 h-4" />
                                                {{ $p->moda }}
                                            </span>
                                        @endif

                                        {{-- Lokasi --}}
                                        @if (!empty($p->lokasi))
                                            <span class="inline-flex items-center gap-1.5">
                                                <x-heroicon-o-map-pin class="w-4 h-4" />
                                                {{ $p->lokasi }}
                                            </span>
                                        @endif

                                        {{-- Hari tersisa khusus sertifikasi --}}
                                        @if ($hariTersisa !== null && $jenis === 'Sertifikasi')
                                            <span class="inline-flex items-center gap-1.5 text-emerald-700 text-xs">
                                                <x-heroicon-o-clock class="w-4 h-4" />
                                                {{ $hariTersisa >= 0 ? $hariTersisa . ' hari tersisa' : abs($hariTersisa) . ' hari lewat' }}
                                            </span>
                                        @endif
                                    </div>

                                    {{-- Deskripsi singkat --}}
                                    @if (!empty($p->deskripsi))
                                        <p class="mt-2 text-sm text-gray-600 line-clamp-2">
                                            {{ $p->deskripsi }}
                                        </p>
                                    @endif
                                </div>

                                {{-- Kanan: status --}}
                                <div class="flex flex-col items-end gap-2">
                                    <div class="text-right">
                                        <label class="block text-[11px] font-medium text-gray-500 mb-1">Status</label>

                                        @if ($hasSertifikat)
                                            {{-- Sudah bersertifikat → status dikunci --}}
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200">
                                                <x-heroicon-o-check-circle class="w-4 h-4" />
                                                {{ $labelStatus }}
                                            </span>
                                        @else
                                            {{-- Dropdown yang tersambung ke DB --}}
                                            <form method="POST"
                                                action="{{ route('pendaftaran.update-status', $p->pendaftaran_id) }}">
                                                @csrf
                                                @method('PATCH')
                                                <select name="status_keikutsertaan"
                                                    class="w-44 rounded-xl border border-gray-300 bg-gray-50 pr-3 pl-2 py-1.5 text-xs text-gray-800 focus:border-gray-900 focus:ring-gray-900/60"
                                                    onchange="this.form.submit()">
                                                    @foreach ($statusOptions as $value => $label)
                                                        @continue($value === PendaftaranPelatihan::KEIKUTSERTAAN_BERSERTIFIKAT)
                                                        <option value="{{ $value }}" @selected($value === $statusDb)>
                                                            {{ $label }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- Box detail sertifikat --}}
                            @if ($sert)
                                @php
                                    $serJudul = $sert->judul ?? $judul;
                                    $serNomor = $sert->nomor_sertifikat ?? ($sert->nomor ?? null);
                                    $serTerbitText = $sert->tanggal_terbit
                                        ? \Carbon\Carbon::parse($sert->tanggal_terbit)->format('j/n/Y')
                                        : '—';
                                    $serExpText = $sert->tanggal_kedaluwarsa
                                        ? \Carbon\Carbon::parse($sert->tanggal_kedaluwarsa)->format('j/n/Y')
                                        : null;
                                @endphp

                                <div
                                    class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-900">
                                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="space-y-0.5">
                                            <div><span class="font-semibold">Sertifikat:</span> {{ $serJudul }}</div>
                                            <div><span class="font-semibold">Nomor:</span> {{ $serNomor ?? '—' }}</div>
                                            <div class="text-[12px] text-emerald-800/90">
                                                Diterbitkan: {{ $serTerbitText }}
                                                @if ($serExpText)
                                                    · Berlaku hingga: {{ $serExpText }}
                                                @endif
                                            </div>
                                        </div>
                                        <div class="mt-2 sm:mt-0">
                                            <a href="{{ route('sertifikat.download', $sert) }}"
                                                class="inline-flex items-center gap-2 rounded-xl border border-emerald-300 bg-white px-3 py-2 text-sm font-medium text-emerald-800 hover:bg-emerald-100">
                                                <x-heroicon-o-arrow-down-tray class="w-5 h-5" />
                                                Unduh
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            {{-- Baris bawah: tombol aksi --}}
                            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-gray-100 py-3">
                                @if ($sert)
                                    {{-- sudah ada sertifikat --}}
                                    <a href="{{ route('sertifikat.download', $sert) }}"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-1.5 text-xs font-medium text-white hover:bg-emerald-700">
                                        <x-heroicon-o-arrow-down-tray class="w-4 h-4" />
                                        Unduh Sertifikat
                                    </a>
                                @else
                                    {{-- BELUM ada sertifikat --}}
                                    <button type="button"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-gray-900 px-4 py-1.5 text-xs font-medium text-white hover:bg-black"
                                        data-upload-trigger data-pelatihan-id="{{ $p->pelatihan_id ?? $p->id }}"
                                        data-pelatihan-judul="{{ $judul }}"
                                        data-jenis-pelatihan="{{ $jenis }}">
                                        Upload Sertifikat
                                    </button>
                                @endif

                                <button type="button"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-gray-300 bg-white px-4 py-1.5 text-xs font-medium text-gray-800 hover:bg-gray-50"
                                    data-edit-trigger data-pelatihan-id="{{ $p->pelatihan_id ?? $p->id }}"
                                    data-judul="{{ $judul }}" data-jenis="{{ $jenis }}"
                                    data-tanggal="{{ $p->tanggal_pelaksanaan ? \Carbon\Carbon::parse($p->tanggal_pelaksanaan)->format('Y-m-d') : '' }}"
                                    data-moda="{{ $p->moda }}" data-lokasi="{{ $p->lokasi }}"
                                    data-deskripsi="{{ data_get($p, 'deskripsi', '') }}"
                                    data-benchmark="{{ data_get($p, 'benchmark', '') }}">
                                    Edit
                                </button>

                                <form action="{{ route('pelatihan.destroy', $p->pelatihan_id) }}" method="POST"
                                    onsubmit="return confirm('Yakin ingin menghapus pelatihan ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-rose-300 bg-rose-50 px-4 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-100">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-gray-200 bg-white p-6 text-center text-sm text-gray-500">
                    Belum ada data pelatihan.
                </div>
            @endforelse
        </div>

        {{-- =============== MODAL: UPLOAD SERTIFIKAT =============== --}}
        <div id="modalUploadSertifikat" class="fixed inset-0 z-[70] hidden items-center justify-center">
            {{-- backdrop --}}
            <div class="absolute inset-0 bg-black/40" data-close-upload></div>

            {{-- panel --}}
            <div
                class="relative w-full max-w-xl mx-4 sm:mx-0 rounded-2xl bg-white shadow-2xl
                max-h-[90vh] overflow-y-auto">
                {{-- header --}}
                <div class="flex items-start justify-between px-6 pt-6">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Upload Sertifikat</h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Upload sertifikat untuk pelatihan:
                            <span id="uploadNamaPelatihan" class="font-semibold text-gray-800">-</span>
                        </p>
                    </div>
                    <button type="button" class="p-2 rounded-full text-gray-500 hover:bg-gray-100" data-close-upload>
                        <x-heroicon-o-x-mark class="w-5 h-5" />
                    </button>
                </div>

                {{-- form --}}
                @if ($errors->has('pelatihan_id'))
                    <div class="mb-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
                        {{ $errors->first('pelatihan_id') }}
                    </div>
                @endif

                <form action="{{ route('sertifikat.store') }}" method="POST" enctype="multipart/form-data"
                    class="px-6 pb-6 pt-4 space-y-4">
                    @csrf

                    {{-- hidden --}}
                    <input type="hidden" name="pelatihan_id" id="uploadPelatihanId">
                    <input type="hidden" name="pengguna_id" value="{{ auth()->id() }}">
                    <input type="hidden" name="redirect_to" value="pelatihan">

                    {{-- Nomor sertifikat --}}
                    <div>
                        <label for="fieldNomorSertifikat" class="block text-sm font-medium text-gray-900">
                            Nomor Sertifikat (Opsional)
                        </label>
                        <input id="fieldNomorSertifikat" name="nomor_sertifikat" type="text"
                            placeholder="Contoh: ISO9001-2024-001"
                            class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm
                              placeholder:text-gray-400 focus:border-gray-900 focus:ring-1 focus:ring-gray-900/60">
                        <p class="mt-1 text-xs text-gray-500">
                            Kosongkan jika sertifikat tidak memiliki nomor.
                        </p>
                        @error('nomor_sertifikat')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Tanggal terbit --}}
                    <div>
                        <label for="fieldTanggalTerbit" class="block text-sm font-medium text-gray-900">
                            Tanggal Terbit Sertifikat <span class="text-rose-600">*</span>
                        </label>
                        <input id="fieldTanggalTerbit" name="tanggal_terbit" type="date"
                            class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm
                              placeholder:text-gray-400 focus:border-gray-900 focus:ring-1 focus:ring-gray-900/60">
                        @error('tanggal_terbit')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Tanggal berakhir: HANYA untuk jenis Sertifikasi --}}
                    <div id="wrapTanggalBerakhir">
                        <label for="fieldTanggalBerakhir" class="block text-sm font-medium text-gray-900">
                            Tanggal Berakhir (Opsional)
                        </label>
                        <input id="fieldTanggalBerakhir" name="tanggal_kedaluwarsa" type="date"
                            class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm
                              placeholder:text-gray-400 focus:border-gray-900 focus:ring-1 focus:ring-gray-900/60"
                            placeholder="hh/bb/tttt">
                        @error('tanggal_kedaluwarsa')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- File sertifikat --}}
                    <div>
                        <label for="fieldBerkas" class="block text-sm font-medium text-gray-900">
                            File Sertifikat <span class="text-rose-600">*</span>
                        </label>
                        <input id="fieldBerkas" name="berkas" type="file"
                            class="mt-1 block w-full text-sm text-gray-900
                              file:mr-4 file:rounded-lg file:border-0
                              file:bg-gray-900 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-white
                              hover:file:bg-black">
                        <p class="mt-1 text-xs text-gray-500">
                            Format yang didukung: PDF, PNG, JPG, JPEG, DOCX (maks. 5MB)
                        </p>
                        @error('berkas')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- footer --}}
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button"
                            class="rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-800 hover:bg-gray-50"
                            data-close-upload>
                            Batal
                        </button>
                        <button type="submit"
                            class="rounded-xl bg-gray-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-black">
                            Upload Sertifikat
                        </button>
                    </div>
                </form>
            </div>
        </div>


        {{-- ===================== MODAL: TAMBAH PELATIHAN BARU ===================== --}}
        <div id="pelatihanModal" class="fixed inset-0 z-[60] hidden items-start justify-center overflow-y-auto">
            {{-- Backdrop --}}
            <div class="fixed inset-0 bg-black/40" data-close-modal></div>

            {{-- Panel --}}
            <div
                class="relative w-full max-w-xl mx-4 sm:mx-0 my-10 rounded-2xl bg-white shadow-2xl
                max-h-[90vh] overflow-y-auto">

                {{-- Header --}}
                <div class="flex items-start justify-between px-6 pt-6">
                    <div>
                        <h3 class="text-xl font-semibold text-gray-900">Tambah Pelatihan Baru</h3>
                        <p class="mt-1 text-sm text-gray-500">
                            Isi form di bawah untuk menambahkan pelatihan yang akan atau sudah Anda ikuti.
                        </p>
                    </div>
                    <button type="button" class="p-2 rounded-full text-gray-500 hover:bg-gray-100" title="Tutup"
                        data-close-modal>
                        <x-heroicon-o-x-mark class="w-5 h-5" />
                    </button>
                </div>

                {{-- Form --}}
                <form id="pelatihanForm" action="{{ route('pelatihan.store') }}" method="POST"
                    class="px-6 pb-6 pt-4 space-y-5">
                    @csrf
                    <input type="hidden" id="pelatihanFormMethod" name="_method" value="POST">
                    <input type="hidden" id="editPelatihanId" name="pelatihan_id">


                    {{-- Nama Pelatihan --}}
                    <div>
                        <label for="fieldJudul" class="block text-sm font-medium text-gray-900">
                            Nama Pelatihan <span class="text-rose-600">*</span>
                        </label>
                        <input id="fieldJudul" name="judul" value="{{ old('judul') }}" required
                            placeholder="Contoh: ISO 9001:2015 Quality Management"
                            class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm
                                  placeholder:text-gray-400 focus:border-gray-900 focus:ring-1 focus:ring-gray-900/60">
                        @error('judul')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Jenis Pelatihan --}}
                    <div>
                        <label for="fieldJenisPelatihan" class="block text-sm font-medium text-gray-900">
                            Jenis Pelatihan <span class="text-rose-600">*</span>
                        </label>
                        <select id="fieldJenisPelatihan" name="jenis"
                            class="mt-1 w-full rounded-xl border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900
                                   focus:border-gray-900 focus:ring-1 focus:ring-gray-900/60">
                            <option value="Pelatihan" @selected(old('jenis', 'Pelatihan') === 'Pelatihan')>Pelatihan</option>
                            <option value="Sertifikasi" @selected(old('jenis') === 'Sertifikasi')>Sertifikasi</option>
                        </select>
                        <p id="helpJenisPelatihan" class="mt-1 text-sm text-gray-500">
                            Pelatihan tidak memiliki masa berlaku. Sertifikasi biasanya memiliki masa berlaku tertentu.
                        </p>
                        @error('jenis')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Tanggal Pelaksanaan (Opsional) --}}
                    <div>
                        <label for="fieldTanggalPelaksanaan" class="block text-sm font-medium text-gray-900">
                            Tanggal Pelaksanaan (Opsional)
                        </label>
                        <div class="relative">
                            <x-heroicon-o-calendar
                                class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" />
                            {{-- Trik: default text agar placeholder terlihat, berubah jadi date saat fokus --}}
                            <input id="fieldTanggalPelaksanaan" name="tanggal_pelaksanaan" type="text"
                                placeholder="Pilih tanggal pelaksanaan" value="{{ old('tanggal_pelaksanaan') }}"
                                class="w-full rounded-xl border border-gray-300 bg-white pl-10 pr-4 py-2.5 text-sm
                                      placeholder:text-gray-400 focus:border-gray-900 focus:ring-1 focus:ring-gray-900/60">
                        </div>
                        <p class="mt-1 text-sm text-gray-500">
                            Tanggal ini dapat diisi nanti jika belum ada jadwal pasti.
                        </p>
                        @error('tanggal_pelaksanaan')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Moda Pelatihan --}}
                    <div>
                        <label for="fieldModa" class="block text-sm font-medium text-gray-900">
                            Moda Pelatihan <span class="text-rose-600">*</span>
                        </label>
                        <select id="fieldModa" name="moda"
                            class="mt-1 w-full rounded-xl border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900
                                   focus:border-gray-900 focus:ring-1 focus:ring-gray-900/60">
                            <option value="Daring" @selected(old('moda', 'Daring') === 'Daring')>Daring</option>
                            <option value="Luring" @selected(old('moda') === 'Luring')>Luring</option>
                        </select>
                        <p class="mt-1 text-sm text-gray-500">
                            Jika daring, lokasinya bisa berupa platform seperti Zoom, Google Meet, atau Microsoft Teams.
                        </p>
                        @error('moda')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Lokasi --}}
                    <div>
                        <label for="fieldLokasi" class="block text-sm font-medium text-gray-900">
                            Lokasi <span class="text-rose-600">*</span>
                        </label>
                        <input id="fieldLokasi" name="lokasi" value="{{ old('lokasi') }}"
                            placeholder="Contoh: Ruang Rapat 3 Lantai 2 / Zoom"
                            class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm
                                  placeholder:text-gray-400 focus:border-gray-900 focus:ring-1 focus:ring-gray-900/60">
                        @error('lokasi')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Deskripsi Pelatihan --}}
                    <div>
                        <label for="fieldDeskripsi" class="block text-sm font-medium text-gray-900">
                            Deskripsi Pelatihan
                        </label>
                        <textarea id="fieldDeskripsi" name="deskripsi" rows="3"
                            class="mt-1 w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm
                                     placeholder:text-gray-400 focus:border-gray-900 focus:ring-1 focus:ring-gray-900/60"
                            placeholder="Tuliskan deskripsi singkat pelatihan">{{ old('deskripsi', 'Pelatihan peningkatan kompetensi karyawan.') }}</textarea>
                        @error('deskripsi')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Benchmark (Opsional) --}}
                    <div>
                        <label for="fieldBenchmark" class="block text-sm font-medium text-gray-900">
                            Benchmark (Opsional)
                        </label>
                        <textarea id="fieldBenchmark" name="benchmark" rows="3"
                            placeholder="Contoh: Kunjungan ke PT ABC yang telah menerapkan teknologi XYZ"
                            class="mt-1 w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm
                                     placeholder:text-gray-400 focus:border-gray-900 focus:ring-1 focus:ring-gray-900/60">{{ old('benchmark') }}</textarea>
                        <p class="mt-1 text-sm text-gray-500">
                            Isi jika pelatihan ini merupakan bagian dari benchmark atau studi banding (dengan surat tugas).
                        </p>
                        @error('benchmark')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Footer --}}
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button"
                            class="rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-800 hover:bg-gray-50"
                            data-close-modal>
                            Batal
                        </button>
                        <button type="submit"
                            class="rounded-xl bg-gray-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-black">
                            Simpan Pelatihan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ===== Script modal & UX kecil (tanpa library) ===== --}}
        <script>
            (function() {
                // ===== Elemen umum =====
                const modal = document.getElementById('pelatihanModal');
                const openBtn = document.getElementById('btnOpenPelatihanModal');
                const jenis = document.getElementById('fieldJenisPelatihan');
                const jenisHelp = document.getElementById('helpJenisPelatihan');
                const dateEl = document.getElementById('fieldTanggalPelaksanaan');

                const form = document.getElementById('pelatihanForm');
                const formMethodInput = document.getElementById('pelatihanFormMethod');
                const editIdInput = document.getElementById('editPelatihanId');

                const judulInput = document.getElementById('fieldJudul');
                const jenisSelect = document.getElementById('fieldJenisPelatihan');
                const tanggalInput = document.getElementById('fieldTanggalPelaksanaan');
                const modaSelect = document.getElementById('fieldModa');
                const lokasiInput = document.getElementById('fieldLokasi');
                const deskripsiInput = document.getElementById('fieldDeskripsi');
                const benchmarkInput = document.getElementById('fieldBenchmark');

                const editButtons = document.querySelectorAll('[data-edit-trigger]');

                // ===== Helper jenis pelatihan =====
                const refreshJenisHelp = () => {
                    if (!jenisHelp || !jenisSelect) return;
                    if (jenisSelect.value === 'Sertifikasi') {
                        jenisHelp.textContent = 'Sertifikasi biasanya memiliki masa berlaku tertentu.';
                    } else {
                        jenisHelp.textContent = 'Pelatihan tidak memiliki masa berlaku.';
                    }
                };

                // ===== Mode form: create vs edit =====
                const setFormForCreate = () => {
                    if (!form) return;
                    form.action = "{{ route('pelatihan.store') }}";
                    if (formMethodInput) formMethodInput.value = 'POST';
                    if (editIdInput) editIdInput.value = '';

                    // reset nilai (supaya benar-benar form baru)
                    if (judulInput) judulInput.value = '';
                    if (jenisSelect) jenisSelect.value = 'Pelatihan';
                    if (tanggalInput) {
                        tanggalInput.type = 'text';
                        tanggalInput.value = '';
                    }
                    if (modaSelect) modaSelect.value = 'Daring';
                    if (lokasiInput) lokasiInput.value = '';
                    if (deskripsiInput) deskripsiInput.value = '';
                    if (benchmarkInput) benchmarkInput.value = '';

                    refreshJenisHelp();
                };

                const setFormForEdit = (data) => {
                    if (!form) return;
                    form.action = "{{ url('/pelatihan') }}/" + data.id;
                    if (formMethodInput) formMethodInput.value = 'PUT';
                    if (editIdInput) editIdInput.value = data.id || '';

                    if (judulInput) judulInput.value = data.judul || '';
                    if (jenisSelect) jenisSelect.value = data.jenis || 'Pelatihan';
                    if (tanggalInput) {
                        tanggalInput.type = 'date';
                        tanggalInput.value = data.tanggal || '';
                    }
                    if (modaSelect) modaSelect.value = data.moda || 'Daring';
                    if (lokasiInput) lokasiInput.value = data.lokasi || '';
                    if (deskripsiInput) deskripsiInput.value = data.deskripsi || '';
                    if (benchmarkInput) benchmarkInput.value = data.benchmark || '';

                    refreshJenisHelp();
                };

                // ===== Modal Pelatihan =====
                const openPelatihan = () => {
                    if (!modal) return;
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                    document.body.style.overflow = 'hidden';

                    requestAnimationFrame(() => {
                        judulInput?.focus();
                    });
                };

                const closePelatihan = () => {
                    if (!modal) return;
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                    document.body.style.overflow = '';
                };

                // Tombol "Tambah Pelatihan"
                openBtn?.addEventListener('click', () => {
                    setFormForCreate();
                    openPelatihan();
                });

                // Klik backdrop / tombol batal
                modal?.addEventListener('click', (e) => {
                    if (e.target.matches('[data-close-modal], [data-close-modal] * , .bg-black\\/40')) {
                        closePelatihan();
                    }
                });

                // Placeholder-date UX
                if (dateEl) {
                    const toText = () => {
                        if (!dateEl.value) dateEl.type = 'text';
                    };
                    const toDate = () => {
                        dateEl.type = 'date';
                    };
                    toText();
                    dateEl.addEventListener('focus', toDate);
                    dateEl.addEventListener('blur', toText);
                }

                // Bantuan jenis pelatihan
                jenisSelect?.addEventListener('change', refreshJenisHelp);
                refreshJenisHelp();

                // ===== Modal Upload Sertifikat =====
                const uploadModal = document.getElementById('modalUploadSertifikat');
                const uploadIdInput = document.getElementById('uploadPelatihanId');
                const uploadTitleSpan = document.getElementById('uploadNamaPelatihan');
                const wrapTanggalBerakhir = document.getElementById('wrapTanggalBerakhir');
                const inputTanggalBerakhir = document.getElementById('fieldTanggalBerakhir');
                const uploadOpeners = document.querySelectorAll('[data-upload-trigger]');

                const openUpload = (id, title, jenisPelatihan) => {
                    if (!uploadModal) return;

                    uploadModal.classList.remove('hidden');
                    uploadModal.classList.add('flex');
                    document.body.style.overflow = 'hidden';

                    if (uploadIdInput) uploadIdInput.value = id || '';
                    if (uploadTitleSpan) uploadTitleSpan.textContent = title || '';

                    const j = (jenisPelatihan || '').toLowerCase();

                    if (wrapTanggalBerakhir) {
                        if (j === 'sertifikasi') {
                            wrapTanggalBerakhir.classList.remove('hidden');
                        } else {
                            wrapTanggalBerakhir.classList.add('hidden');
                            if (inputTanggalBerakhir) inputTanggalBerakhir.value = '';
                        }
                    }
                };

                const closeUpload = () => {
                    if (!uploadModal) return;
                    uploadModal.classList.add('hidden');
                    uploadModal.classList.remove('flex');
                    document.body.style.overflow = '';
                };

                uploadOpeners.forEach(btn => {
                    btn.addEventListener('click', () => {
                        openUpload(
                            btn.dataset.pelatihanId,
                            btn.dataset.pelatihanJudul,
                            btn.dataset.jenisPelatihan
                        );
                    });
                });

                uploadModal?.addEventListener('click', (e) => {
                    if (e.target.matches('[data-close-upload], [data-close-upload] * , .bg-black\\/40')) {
                        closeUpload();
                    }
                });

                // ===== Tombol Edit → buka modal pelatihan dalam mode edit =====
                editButtons.forEach(btn => {
                    btn.addEventListener('click', () => {
                        setFormForEdit({
                            id: btn.dataset.pelatihanId,
                            judul: btn.dataset.judul,
                            jenis: btn.dataset.jenis,
                            tanggal: btn.dataset.tanggal,
                            moda: btn.dataset.moda,
                            lokasi: btn.dataset.lokasi,
                            deskripsi: btn.dataset.deskripsi,
                            benchmark: btn.dataset.benchmark,
                        });
                        openPelatihan();
                    });
                });

                // ===== ESC menutup kedua modal =====
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') {
                        if (!modal?.classList.contains('hidden')) closePelatihan();
                        if (!uploadModal?.classList.contains('hidden')) closeUpload();
                    }
                });

                // ===== Buka modal yang sesuai kalau validasi gagal =====
                @if ($errors->any())
                    @if (old('judul'))
                        // error dari form tambah/edit pelatihan
                        openPelatihan();
                    @elseif (old('pelatihan_id'))
                        const failedId = @json(old('pelatihan_id'));
                        const btnFailed = Array.from(uploadOpeners)
                            .find(b => b.dataset.pelatihanId === String(failedId));
                        if (btnFailed) {
                            openUpload(
                                btnFailed.dataset.pelatihanId,
                                btnFailed.dataset.pelatihanJudul,
                                btnFailed.dataset.jenisPelatihan
                            );
                        } else {
                            openUpload(failedId, '', '');
                        }
                    @endif
                @endif
            })();
        </script>
    </div>
@endsection
