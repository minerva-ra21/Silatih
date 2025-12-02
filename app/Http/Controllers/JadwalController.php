<?php

namespace App\Http\Controllers;

use App\Models\Pelatihan;
use App\Models\PendaftaranPelatihan;
use App\Models\Sertifikat;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class JadwalController extends Controller
{
    /**
     * Halaman Jadwal:
     * - Kolom kiri: pelatihan milik user yang BELUM_TERLAKSANA dan punya tanggal_pelaksanaan
     *               (difilter by rentang tanggal_pelaksanaan [from..to])
     * - Kolom kanan: sertifikat SERTIFIKASI milik user yang tanggal_kedaluwarsanya
     *               berada dalam rentang [from..to] (baik akan habis maupun sudah kedaluwarsa)
     */
    public function index(Request $r)
    {
        $user = $r->user();

        $from = $this->parseDate($r->input('from')) ?? now()->startOfMonth();
        $to   = $this->parseDate($r->input('to'))   ?? now()->endOfMonth();

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to, $from];
        }

        $today = Carbon::today();

        // 1) Pendaftaran milik user yang BELUM TERLAKSANA dalam rentang tanggal pelaksanaan
        $pendaftaranBelum = PendaftaranPelatihan::query()
            ->with('pelatihan')
            ->where('pengguna_id', $user->id)
            ->where('status_keikutsertaan', PendaftaranPelatihan::KEIKUTSERTAAN_BELUM_TERLAKSANA)
            ->whereHas('pelatihan', function ($q) use ($from, $to) {
                $q->whereNotNull('tanggal_pelaksanaan')
                    ->when($from, fn($qq) => $qq->whereDate('tanggal_pelaksanaan', '>=', $from->toDateString()))
                    ->when($to,   fn($qq) => $qq->whereDate('tanggal_pelaksanaan', '<=', $to->toDateString()));
            })
            ->get();

        // Bawa sekaligus pelatihan + pendaftarannya ke view
        $belumDilakukan = $pendaftaranBelum
            ->filter(fn($pd) => $pd->pelatihan)            // buang yang tidak punya pelatihan
            ->map(function ($pd) {
                return (object) [
                    'pendaftaran' => $pd,
                    'pelatihan'   => $pd->pelatihan,
                ];
            })
            ->sortBy(fn($row) => $row->pelatihan->tanggal_pelaksanaan)
            ->values();

        // 2) Sertifikat sertifikasi yang perlu pembaruan (seperti sebelumnya)
        $sertifikatExp = Sertifikat::query()
            ->with('pelatihan')
            ->where('pengguna_id', $user->id)
            ->where('status', Sertifikat::DISETUJUI)
            ->whereNotNull('tanggal_kedaluwarsa')
            ->whereHas('pelatihan', function ($q) {
                $q->where('jenis', Pelatihan::JENIS_SERTIFIKASI);
            })
            ->when($from, fn($q) => $q->whereDate('tanggal_kedaluwarsa', '>=', $from->toDateString()))
            ->when($to,   fn($q) => $q->whereDate('tanggal_kedaluwarsa', '<=', $to->toDateString()))
            ->get();

        $perluPembaruan = $sertifikatExp
            ->sortBy('tanggal_kedaluwarsa')
            ->values();

        return view('jadwal.index', [
            'belumDilakukan' => $belumDilakukan,
            'perluPembaruan' => $perluPembaruan,
            'from'           => $from->toDateString(),
            'to'             => $to->toDateString(),
        ]);
    }

    /**
     * Parse tanggal format Y-m-d menjadi Carbon atau null bila invalid.
     */
    private function parseDate(?string $date): ?Carbon
    {
        if (! $date) return null;

        try {
            return Carbon::createFromFormat('Y-m-d', $date)->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
