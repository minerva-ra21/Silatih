<?php

namespace App\Http\Controllers;

use App\Models\Sertifikat;
use Illuminate\Http\Request;

class VerifikasiController extends Controller
{
    /**
     * Verifikasi sertifikat berdasarkan kode_verifikasi (publik).
     * - Jika request ingin JSON → balas JSON.
     * - Jika bukan, kirimkan ke view 'verifikasi.show' (akan kita buat saat giliran view).
     */
    public function show(Request $request, string $kode)
    {
        // Ambil sertifikat + relasi terkait
        $sertifikat = Sertifikat::with([
            'pengguna:id,nama,nomor_badge',
            'pelatihan:id,kode,judul,jenis,penyelenggara,tanggal_pelaksanaan,tanggal_selesai',
        ])->where('kode_verifikasi', $kode)->first();

        // Jika tidak ditemukan
        if (!$sertifikat) {
            $payload = [
                'valid'       => false,
                'message'     => 'Sertifikat tidak ditemukan.',
                'sertifikat'  => null,
                'pemilik'     => null,
                'pelatihan'   => null,
            ];

            return $request->wantsJson()
                ? response()->json($payload, 404)
                : response()->view('verifikasi.show', $payload, 404);
        }

        // Valid jika status disetujui
        $isValid = ($sertifikat->status === \App\Models\Sertifikat::DISETUJUI);

        $payload = [
            'valid'   => $isValid,
            'sertifikat' => [
                'nomor_sertifikat'    => $sertifikat->nomor_sertifikat,
                'tanggal_terbit'      => $sertifikat->tanggal_terbit,
                'tanggal_kedaluwarsa' => $sertifikat->tanggal_kedaluwarsa,
                'pihak_penerbit'      => $sertifikat->pihak_penerbit,
                'kode_verifikasi'     => $sertifikat->kode_verifikasi,
                'status'              => $sertifikat->status,
            ],
            'pemilik' => [
                'nama'        => $sertifikat->pengguna->nama ?? null,
                'nomor_badge' => $sertifikat->pengguna->nomor_badge ?? null,
            ],
            'pelatihan' => [
                'kode'            => $sertifikat->pelatihan->kode ?? null,
                'judul'           => $sertifikat->pelatihan->judul ?? null,
                'jenis'           => $sertifikat->pelatihan->jenis ?? null,
                'penyelenggara'   => $sertifikat->pelatihan->penyelenggara ?? null,
                'tanggal_pelaksanaan'   => $sertifikat->pelatihan->tanggal_pelaksanaan ?? null,
                'tanggal_selesai' => $sertifikat->pelatihan->tanggal_selesai ?? null,
            ],
        ];

        return $request->wantsJson()
            ? response()->json($payload)
            : view('verifikasi.show', $payload);
    }
}
