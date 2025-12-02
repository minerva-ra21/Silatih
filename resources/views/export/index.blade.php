@extends('layouts.app', ['title' => 'Export Data'])

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    {{-- Panel Filter --}}
    <section class="bg-white rounded-2xl border p-4 space-y-4">
        <h2 class="text-sm font-semibold text-gray-700">Filter Data</h2>

        <form id="form-export" class="space-y-4" method="POST" action="{{ route('export.store') }}">
            @csrf
            {{-- Jenis rentang --}}
            <div>
                <label class="text-sm font-medium text-gray-700">Rentang yang Difilter</label>
                <select name="ruang" class="mt-1 w-full rounded-xl border-gray-300 text-sm">
                    <option value="semua">Semua Data (tidak ada filter)</option>
                    <option value="pelatihan">Berdasarkan Tanggal Pelatihan</option>
                    <option value="sertifikat">Berdasarkan Tanggal Sertifikat</option>
                    <option value="keduanya">Keduanya</option>
                </select>
            </div>

            {{-- Range tanggal --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="text-sm text-gray-700">Dari Tanggal</label>
                    <input type="date" name="from" class="mt-1 w-full rounded-xl border-gray-300 text-sm">
                </div>
                <div>
                    <label class="text-sm text-gray-700">Sampai Tanggal</label>
                    <input type="date" name="to" class="mt-1 w-full rounded-xl border-gray-300 text-sm">
                </div>
            </div>

            <div>
                <label class="text-sm text-gray-700">Filter Tahun</label>
                <input type="number" name="tahun" min="2000" max="2100" placeholder="Contoh: 2024"
                       class="mt-1 w-full rounded-xl border-gray-300 text-sm">
            </div>

            {{-- Status pelaksanaan --}}
            <div>
                <div class="text-sm font-medium text-gray-700">Status Pelaksanaan</div>
                <label class="flex items-center gap-2 text-sm mt-1">
                    <input type="checkbox" name="status_pelaksanaan[]" value="terlaksana" class="rounded">
                    Terlaksana
                </label>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="status_pelaksanaan[]" value="belum_terlaksana" class="rounded">
                    Belum Terlaksana
                </label>
            </div>

            {{-- Jenis pelatihan --}}
            <div>
                <div class="text-sm font-medium text-gray-700">Jenis Pelatihan</div>
                <label class="flex items-center gap-2 text-sm mt-1">
                    <input type="checkbox" name="jenis[]" value="Pelatihan" class="rounded"> Pelatihan
                </label>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="jenis[]" value="Sertifikasi" class="rounded"> Sertifikasi
                </label>
            </div>

            {{-- Kolom export (checklist) --}}
            <div>
                <div class="text-sm font-medium text-gray-700">Pilih Kolom Export</div>
                <div class="mt-2 grid grid-cols-1 md:grid-cols-2 gap-1 text-sm">
                    @php
                        $cols = [
                            'nama_user' => 'Nama Karyawan',
                            'nomor_badge' => 'Nomor Badge',
                            'departemen' => 'Departemen',
                            'jabatan' => 'Posisi',
                            'nama_pelatihan' => 'Nama Pelatihan',
                            'nomor_sertifikat' => 'Nomor Sertifikat',
                            'tanggal_pelaksanaan' => 'Tanggal Pelaksanaan',
                            'tanggal_terbit' => 'Tanggal Terbit Sertifikat',
                            'masa_berlaku' => 'Masa Berlaku (Sertifikasi)',
                            'jenis' => 'Jenis Pelatihan',
                            'status_pelatihan' => 'Status Pelatihan',
                        ];
                    @endphp
                    @foreach($cols as $name => $label)
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="kolom[]" value="{{ $name }}" class="rounded" checked>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Format export --}}
            <input type="hidden" name="jenis" value="pelatihan"> {{-- dummy; nanti dinamis di controller --}}
            <select name="format" class="hidden">
                <option value="csv" selected>CSV</option>
                {{-- xlsx bisa diaktifkan saat siap --}}
            </select>

            <button type="submit" class="w-full md:w-auto px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm">
                Download Laporan
            </button>
        </form>
    </section>

    {{-- Panel Kanan: Ringkasan & Info --}}
    <section class="bg-white rounded-2xl border p-4 space-y-4">
        <h2 class="text-sm font-semibold text-gray-700">Export Data</h2>
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
            <div class="font-medium">Laporan Pelatihan dan Sertifikat</div>
            <div class="mt-1 text-xs">Data diekspor sesuai filter & kolom yang dipilih.</div>
        </div>

        <div class="rounded-xl bg-gray-50 border border-gray-200 p-4 text-sm">
            <div class="font-medium mb-2">Informasi Export</div>
            <ul class="list-disc pl-5 space-y-1">
                <li>File dapat dalam format CSV (XLSX bisa diaktifkan kemudian).</li>
                <li>Nama file mencakup tanggal & filter.</li>
                <li>Tanggal berformat DD-MM-YYYY pada sheet.</li>
            </ul>
        </div>
    </section>@extends('layouts.app', ['title' => 'Export Data'])

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    {{-- Panel Filter --}}
    <section class="bg-white rounded-2xl border p-4 space-y-4">
        <h2 class="text-sm font-semibold text-gray-700">Filter Data</h2>

        <form id="form-export" class="space-y-4" method="POST" action="{{ route('export.store') }}">
            @csrf
            {{-- Jenis rentang --}}
            <div>
                <label class="text-sm font-medium text-gray-700">Rentang yang Difilter</label>
                <select name="ruang" class="mt-1 w-full rounded-xl border-gray-300 text-sm">
                    <option value="semua">Semua Data (tidak ada filter)</option>
                    <option value="pelatihan">Berdasarkan Tanggal Pelatihan</option>
                    <option value="sertifikat">Berdasarkan Tanggal Sertifikat</option>
                    <option value="keduanya">Keduanya</option>
                </select>
            </div>

            {{-- Range tanggal --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="text-sm text-gray-700">Dari Tanggal</label>
                    <input type="date" name="from" class="mt-1 w-full rounded-xl border-gray-300 text-sm">
                </div>
                <div>
                    <label class="text-sm text-gray-700">Sampai Tanggal</label>
                    <input type="date" name="to" class="mt-1 w-full rounded-xl border-gray-300 text-sm">
                </div>
            </div>

            <div>
                <label class="text-sm text-gray-700">Filter Tahun</label>
                <input type="number" name="tahun" min="2000" max="2100" placeholder="Contoh: 2024"
                       class="mt-1 w-full rounded-xl border-gray-300 text-sm">
            </div>

            {{-- Status pelaksanaan --}}
            <div>
                <div class="text-sm font-medium text-gray-700">Status Pelaksanaan</div>
                <label class="flex items-center gap-2 text-sm mt-1">
                    <input type="checkbox" name="status_pelaksanaan[]" value="terlaksana" class="rounded">
                    Terlaksana
                </label>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="status_pelaksanaan[]" value="belum_terlaksana" class="rounded">
                    Belum Terlaksana
                </label>
            </div>

            {{-- Jenis pelatihan --}}
            <div>
                <div class="text-sm font-medium text-gray-700">Jenis Pelatihan</div>
                <label class="flex items-center gap-2 text-sm mt-1">
                    <input type="checkbox" name="jenis_pelatihan[]" value="Pelatihan" class="rounded"> Pelatihan
                </label>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="jenis_pelatihan[]" value="Sertifikasi" class="rounded"> Sertifikasi
                </label>
            </div>

            {{-- Kolom export (checklist) --}}
            <div>
                <div class="text-sm font-medium text-gray-700">Pilih Kolom Export</div>
                <div class="mt-2 grid grid-cols-1 md:grid-cols-2 gap-1 text-sm">
                    @php
                        $cols = [
                            'nama_user'           => 'Nama Karyawan',
                            'nomor_badge'         => 'Nomor Badge',
                            'departemen'          => 'Departemen',
                            'jabatan'             => 'Posisi',
                            'nama_pelatihan'      => 'Nama Pelatihan',
                            'nomor_sertifikat'    => 'Nomor Sertifikat',
                            'tanggal_pelaksanaan' => 'Tanggal Pelaksanaan',
                            'tanggal_terbit'      => 'Tanggal Terbit Sertifikat',
                            'masa_berlaku'        => 'Masa Berlaku (Sertifikasi)',
                            'jenis'               => 'Jenis Pelatihan',
                            'status_pelatihan'    => 'Status Pelatihan',
                        ];
                    @endphp
                    @foreach($cols as $name => $label)
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="kolom[]" value="{{ $name }}" class="rounded" checked>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Jenis laporan (dataset) & format --}}
            <input type="hidden" name="jenis" value="pendaftaran"> {{-- laporan berbasis pendaftaran user --}}
            <select name="format" class="hidden">
                <option value="csv" selected>CSV</option>
            </select>

            {{-- Supaya lebih aman di Excel Windows --}}
            <input type="hidden" name="excel_compat" value="1">

            <button type="submit" class="w-full md:w-auto px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm">
                Download Laporan
            </button>
        </form>
    </section>

    {{-- Panel Kanan: Ringkasan & Info --}}
    <section class="bg-white rounded-2xl border p-4 space-y-4">
        <h2 class="text-sm font-semibold text-gray-700">Export Data</h2>
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
            <div class="font-medium">Laporan Pelatihan dan Sertifikat</div>
            <div class="mt-1 text-xs">Data diekspor sesuai filter & kolom yang dipilih.</div>
        </div>

        <div class="rounded-xl bg-gray-50 border border-gray-200 p-4 text-sm">
            <div class="font-medium mb-2">Informasi Export</div>
            <ul class="list-disc pl-5 space-y-1">
                <li>File dalam format CSV (XLSX bisa diaktifkan kemudian).</li>
                <li>Nama file mencakup jenis laporan & waktu unduh.</li>
                <li>Tanggal diexport dalam format DD-MM-YYYY.</li>
            </ul>
        </div>
    </section>
</div>
@endsection

</div>
@endsection
