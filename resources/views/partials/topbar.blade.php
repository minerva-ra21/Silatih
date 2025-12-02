<div class="flex items-center justify-between py-5">
    <div class="flex items-center gap-2">
        {{-- (opsional) kalau mau ikon menu lagi, bisa tambahkan di sini --}}
        <div class="text-sm text-gray-500">Halo,</div>
        <div class="font-semibold">{{ auth()->user()->nama ?? 'Pengguna' }}</div>
    </div>
    <div class="text-sm text-gray-500">
        {{ now()->format('d M Y') }}
    </div>
</div>
