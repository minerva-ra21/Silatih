<?php

namespace App\Http\Controllers;

use App\Models\Pelatihan;
use App\Models\PendaftaranPelatihan;
use App\Models\Sertifikat;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user  = $request->user();
        $today = Carbon::today();
        $limit14 = $today->copy()->addDays(14);

        // =========================
        // SERTIFIKAT MILIK USER
        // =========================
        $sertifikatQuery = Sertifikat::query()
            ->with('pelatihan')
            ->where('pengguna_id', $user->id)
            ->where('status', Sertifikat::DISETUJUI);

        $sertifikatKadaluarsa = (clone $sertifikatQuery)->kadaluarsa()->get();
        $sertifikatAkanHabis  = (clone $sertifikatQuery)->akanKedaluwarsa(30)->get();

        // =========================
        // PENDAFTARAN + PELATIHAN USER
        // =========================
        $pendaftarans = PendaftaranPelatihan::query()
            ->where('pengguna_id', $user->id)
            ->with('pelatihan')
            ->get();

        // Map sertifikat by pelatihan_id (hanya milik user ini)
        $pelIds = $pendaftarans->pluck('pelatihan_id')->all();
        $sertMap = Sertifikat::where('pengguna_id', $user->id)
            ->whereIn('pelatihan_id', $pelIds)
            ->where('status', Sertifikat::DISETUJUI)
            ->get()
            ->keyBy('pelatihan_id');

        $selesai         = 0;
        $terjadwal       = 0;
        $diperlukan      = 0;
        $perluPembaruan  = 0;
        $pelatihanDekat  = collect();

        foreach ($pendaftarans as $pendaftaran) {
            $pel = $pendaftaran->pelatihan;
            if (!$pel) {
                continue;
            }

            $sert = $sertMap->get($pel->id);
            $statusKartu = null;

            // === logika sama dengan PelatihanController::hitStatusKartu ===
            if ($sert) {
                // Punya sertifikat
                if ($pel->jenis === Pelatihan::JENIS_SERTIFIKASI && $sert->tanggal_kedaluwarsa) {
                    $days = $today->diffInDays(Carbon::parse($sert->tanggal_kedaluwarsa), false);
                    if ($days <= 30) {
                        $statusKartu = 'pembaruan';
                        $perluPembaruan++;
                    } else {
                        $statusKartu = 'selesai';
                        $selesai++;
                    }
                } else {
                    $statusKartu = 'selesai';
                    $selesai++;
                }
            } else {
                // Belum punya sertifikat
                if (
                    $pel->tanggal_pelaksanaan &&
                    Carbon::parse($pel->tanggal_pelaksanaan)->greaterThanOrEqualTo($today)
                ) {
                    $statusKartu = 'terjadwal';
                    $terjadwal++;
                } else {
                    $statusKartu = 'diperlukan';
                    $diperlukan++;
                }
            }
            // === end logika status kartu ===

            // Kumpulkan pelatihan mendatang ≤ 14 hari (hanya yang "terjadwal")
            if (
                $statusKartu === 'terjadwal' &&
                $pel->tanggal_pelaksanaan
            ) {
                $tgl = Carbon::parse($pel->tanggal_pelaksanaan);
                if ($tgl->betweenIncluded($today, $limit14)) {
                    $pelatihanDekat->push($pel);
                }
            }
        }

        // Progress = selesai / (selesai + diperlukan + pembaruan)
        $denominator = max($selesai + $diperlukan + $perluPembaruan, 1);
        $progres = (int) round(($selesai / $denominator) * 100);

        return view('dashboard.index', [
            'progres'              => $progres,
            'selesai'              => $selesai,
            'terjadwal'            => $terjadwal,
            'diperlukan'           => $diperlukan,
            'perluPembaruan'       => $perluPembaruan,
            'pelatihanDekat'       => $pelatihanDekat,
            'sertifikatAkanHabis'  => $sertifikatAkanHabis,
            'sertifikatKadaluarsa' => $sertifikatKadaluarsa,
        ]);
    }
}
