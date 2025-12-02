@extends('layouts.app', ['title'=>$pelatihan->judul])

@section('content')
<div class="bg-white rounded-xl shadow p-4">
  <div class="flex items-center justify-between">
    <div>
      <h1 class="text-xl font-semibold">{{ $pelatihan->judul }}</h1>
      <div class="text-sm text-gray-500">
        {{ $pelatihan->penyelenggara }} • {{ $pelatihan->moda }} • <x-status-badge :value="$pelatihan->status"/>
      </div>
      <div class="text-sm text-gray-500 mt-1">
        {{ \Illuminate\Support\Carbon::parse($pelatihan->tanggal_pelaksanaan)->format('d M Y') }}
        @if($pelatihan->tanggal_selesai) – {{ \Illuminate\Support\Carbon::parse($pelatihan->tanggal_selesai)->format('d M Y') }} @endif
      </div>
    </div>

    {{-- Tombol daftar untuk karyawan --}}
    @if(auth()->user()->hasAnyRole(['karyawan','lc','admin']))
      <form method="POST" action="{{ route('pendaftaran.store', $pelatihan->id) }}">
        @csrf
        <button class="px-3 py-2 rounded bg-green-600 text-white">Daftar</button>
      </form>
    @endif
  </div>

  <div class="mt-4 prose max-w-none">
    @if($pelatihan->pengumuman)
      <div class="p-3 rounded bg-yellow-50 border border-yellow-200 text-sm mb-3">
        <b>Pengumuman:</b> {{ $pelatihan->pengumuman }}
      </div>
    @endif
    {!! nl2br(e($pelatihan->deskripsi)) !!}
  </div>

  {{-- Untuk LC/Admin: panel verifikasi kehadiran --}}
  @if(auth()->user()->hasAnyRole(['admin','lc']))
  <div class="mt-6">
    <h2 class="font-semibold mb-2">Pendaftar</h2>
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead><tr class="text-left border-b"><th>Badge</th><th>Nama</th><th>Status Daftar</th><th>Kehadiran</th><th>Aksi</th></tr></thead>
        <tbody>
          @foreach($pelatihan->pendaftaran as $pd)
          <tr class="border-b">
            <td class="py-2">{{ $pd->pengguna->nomor_badge }}</td>
            <td>{{ $pd->pengguna->nama }}</td>
            <td><x-status-badge :value="$pd->status_pendaftaran"/></td>
            <td><x-status-badge :value="$pd->status_kehadiran"/></td>
            <td class="space-x-2">
              <form method="POST" action="{{ route('pendaftaran.verify', $pd->id) }}" class="inline">
                @csrf
                <input type="hidden" name="hadir" value="1">
                <button class="px-2 py-1 text-xs rounded bg-green-600 text-white">Tandai Hadir</button>
              </form>
              <form method="POST" action="{{ route('pendaftaran.verify', $pd->id) }}" class="inline">
                @csrf
                <input type="hidden" name="hadir" value="0">
                <button class="px-2 py-1 text-xs rounded bg-red-600 text-white">Tidak Hadir</button>
              </form>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
  @endif
</div>
@endsection
