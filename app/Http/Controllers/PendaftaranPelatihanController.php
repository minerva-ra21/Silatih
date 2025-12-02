<?php

namespace App\Http\Controllers;

use App\Http\Requests\PendaftaranStoreRequest;
use App\Http\Requests\VerifikasiKehadiranRequest;
use App\Models\PendaftaranPelatihan;
use App\Models\Pelatihan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PendaftaranPelatihanController extends Controller
{
    /**
     * Karyawan mendaftar ke pelatihan.
     * - Cegah duplikasi pendaftaran.
     * - Hanya untuk pelatihan berstatus "dipublikasi".
     * - Jika request JSON (AJAX), balas JSON; selain itu redirect + flash.
     */
    public function store(PendaftaranStoreRequest $request, Pelatihan $pelatihan)
    {
        $user = $request->user();

        // Hanya bisa daftar jika pelatihan dipublikasi
        if ($pelatihan->status !== Pelatihan::STATUS_DIPUBLIKASI) {
            return $this->respond(
                $request,
                back()->with('error', 'Pendaftaran gagal: pelatihan belum dipublikasi atau tidak tersedia.'),
                ['message' => 'Pendaftaran gagal: pelatihan tidak dipublikasi.'],
                422
            );
        }

        // Cegah pendaftaran ganda
        $sudahAda = PendaftaranPelatihan::where('pelatihan_id', $pelatihan->id)
            ->where('pengguna_id', $user->id)
            ->exists();

        if ($sudahAda) {
            return $this->respond(
                $request,
                back()->with('error', 'Anda sudah terdaftar pada pelatihan ini.'),
                ['message' => 'Sudah terdaftar pada pelatihan ini.'],
                409
            );
        }

        $validated = $request->validated();

        $data = [
            'pelatihan_id'         => $pelatihan->id,
            'pengguna_id'          => $user->id,
            // status awal
            'status_keikutsertaan' => PendaftaranPelatihan::KEIKUTSERTAAN_BELUM_TERLAKSANA,
            'status_kehadiran'     => PendaftaranPelatihan::KEHADIRAN_BELUM_VERIFIKASI,
            // optional
            'is_benchmark'         => (bool) ($validated['is_benchmark'] ?? false),
            'benchmark'            => $validated['benchmark'] ?? null,
            'catatan'              => $validated['catatan'] ?? null,
        ];

        $pendaftaran = PendaftaranPelatihan::create($data);

        return $this->respond(
            $request,
            back()->with('success', 'Pendaftaran berhasil diajukan.'),
            ['message' => 'Pendaftaran diajukan', 'data' => $pendaftaran],
            201
        );
    }

    /**
     * Karyawan membatalkan pendaftaran miliknya.
     */
    public function cancel(Request $request, PendaftaranPelatihan $pendaftaran)
    {
        $this->authorizeOwner($request->user()->id, $pendaftaran->pengguna_id);

        // Jika sudah diverifikasi hadir/tidak_hadir, tidak bisa dibatalkan
        if ($pendaftaran->status_kehadiran !== PendaftaranPelatihan::KEHADIRAN_BELUM_VERIFIKASI) {
            return $this->respond(
                $request,
                back()->with('error', 'Tidak dapat membatalkan karena kehadiran sudah diverifikasi.'),
                ['message' => 'Tidak dapat membatalkan: sudah diverifikasi.'],
                422
            );
        }

        $pendaftaran->delete();

        return $this->respond(
            $request,
            back()->with('success', 'Pendaftaran berhasil dibatalkan.'),
            ['message' => 'Pendaftaran dibatalkan']
        );
    }

    /**
     * LC/Admin melakukan verifikasi kehadiran.
     * - hadir  → keikutsertaan "terlaksana"
     * - tidak hadir → keikutsertaan "tidak_terlaksana"
     */
    public function verify(VerifikasiKehadiranRequest $request, PendaftaranPelatihan $pendaftaran)
    {
        $isHadir = (bool) $request->validated('hadir');

        // Jika sudah pernah diverifikasi, cegah perubahan berulang.
        if ($pendaftaran->status_kehadiran !== PendaftaranPelatihan::KEHADIRAN_BELUM_VERIFIKASI) {
            return $this->respond(
                $request,
                back()->with('error', 'Pendaftaran ini sudah diverifikasi sebelumnya.'),
                ['message' => 'Sudah diverifikasi.'],
                409
            );
        }

        DB::transaction(function () use ($pendaftaran, $isHadir, $request) {
            if ($isHadir) {
                $pendaftaran->status_kehadiran     = PendaftaranPelatihan::KEHADIRAN_HADIR;
                $pendaftaran->status_keikutsertaan = PendaftaranPelatihan::KEIKUTSERTAAN_TERLAKSANA;
            } else {
                $pendaftaran->status_kehadiran     = PendaftaranPelatihan::KEHADIRAN_TIDAK_HADIR;
                $pendaftaran->status_keikutsertaan = PendaftaranPelatihan::KEIKUTSERTAAN_TIDAK_TERLAKSANA;
            }

            $pendaftaran->diverifikasi_oleh = $request->user()->id;
            $pendaftaran->diverifikasi_pada = now();
            $pendaftaran->save();
        });

        return $this->respond(
            $request,
            back()->with('success', 'Verifikasi kehadiran tersimpan.'),
            ['message' => 'Verifikasi tersimpan', 'data' => $pendaftaran->fresh()]
        );
    }

    /**
     * Update status_keikutsertaan oleh pemilik pendaftaran (dropdown di kartu pelatihan).
     * Tidak boleh mengubah kalau sudah bersertifikat.
     */
    public function updateStatus(Request $request, PendaftaranPelatihan $pendaftaran)
    {
        $this->authorizeOwner($request->user()->id, $pendaftaran->pengguna_id);

        // Jika sudah bersertifikat, kunci status
        if ($pendaftaran->status_keikutsertaan === PendaftaranPelatihan::KEIKUTSERTAAN_BERSERTIFIKAT) {
            return $this->respond(
                $request,
                back()->with('error', 'Status tidak bisa diubah karena pelatihan sudah bersertifikat.'),
                ['message' => 'Status terkunci (bersertifikat).'],
                422
            );
        }

        $validStatus = [
            PendaftaranPelatihan::KEIKUTSERTAAN_BELUM_TERLAKSANA,
            PendaftaranPelatihan::KEIKUTSERTAAN_TERLAKSANA,
            PendaftaranPelatihan::KEIKUTSERTAAN_TIDAK_TERLAKSANA,
            // BERSERTIFIKAT sengaja tidak disertakan
        ];

        $data = $request->validate([
            'status_keikutsertaan' => 'required|in:' . implode(',', $validStatus),
        ]);

        $pendaftaran->status_keikutsertaan = $data['status_keikutsertaan'];
        $pendaftaran->save();

        return $this->respond(
            $request,
            back()->with('success', 'Status pelatihan diperbarui.'),
            ['message' => 'Status diperbarui', 'data' => $pendaftaran],
        );
    }

    /**
     * Hanya pemilik data yang boleh mengubah pendaftaran miliknya.
     */
    private function authorizeOwner(int $actorId, int $ownerId): void
    {
        if ($actorId !== $ownerId) {
            abort(403, 'Anda tidak berhak mengubah pendaftaran ini.');
        }
    }

    /**
     * Helper: kembalikan JSON jika request ingin JSON, selain itu redirect.
     */
    private function respond(Request $request, $redirectResponse, array $jsonBody, int $jsonStatus = 200)
    {
        return $request->wantsJson()
            ? response()->json($jsonBody, $jsonStatus)
            : $redirectResponse;
    }
}
