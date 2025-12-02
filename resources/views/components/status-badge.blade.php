@props(['value'])
@php
    $map = [
        'dipublikasi' => 'bg-blue-100 text-blue-800',
        'selesai'     => 'bg-green-100 text-green-800',
        'batal'       => 'bg-red-100 text-red-800',
        'draf'        => 'bg-gray-100 text-gray-800',
        'menunggu_verifikasi' => 'bg-yellow-100 text-yellow-800',
        'disetujui'   => 'bg-green-100 text-green-800',
        'ditolak'     => 'bg-red-100 text-red-800',
        'menunggu_sertifikat' => 'bg-yellow-100 text-yellow-800',
        'terlewat'    => 'bg-gray-100 text-gray-700',
    ];
    $cls = $map[$value] ?? 'bg-gray-100 text-gray-800';
@endphp
<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $cls }}">
  {{ str_replace('_',' ', $value) }}
</span>
