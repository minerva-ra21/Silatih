<?php

namespace App\Http\Controllers;

use App\Http\Requests\SertifikatStoreRequest;
use App\Models\PendaftaranPelatihan;
use App\Models\Sertifikat;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SertifikatController extends Controller
{
    /**
     * Tampilkan daftar sertifikat.
     * Admin/LC melihat semua, user biasa hanya miliknya.
     * Filter opsional: ?status=MENUNGGU|DISETUJUI|DITOLAK, ?q=kata, ?pelatihan_id=ID
     * Tambahan:
     *   - ?upload=1&pelatihan=ID → auto buka modal upload untuk pelatihan tsb.
     */
    public function index(Request $request)
    {
        $actor = $request->user();

        // Query dasar: admin/LC lihat semua, user biasa hanya miliknya
        $base = Sertifikat::query()
            ->with(['pelatihan', 'pengguna']);

        if (! $actor->hasAnyRole(['admin', 'lc'])) {
            $base->where('pengguna_id', $actor->id);
        }

        // Filter pencarian sederhana (?q=...)
        if ($request->filled('q')) {
            $term = trim($request->input('q'));
            $base->where(function ($q) use ($term) {
                $q->where('nomor_sertifikat', 'like', "%{$term}%")
                    ->orWhereHas('pelatihan', function ($qq) use ($term) {
                        $qq->where('judul', 'like', "%{$term}%");
                    });
            });
        }

        // (opsional) filter status dsb kalau mau, bisa ditambah di sini

        $today    = Carbon::today();
        $forStats = (clone $base)->get();

        $total    = $forStats->count();

        // Masih berlaku (termasuk yang akan habis & permanen)
        $berlaku  = $forStats->filter(function ($s) use ($today) {
            if (!$s->tanggal_kedaluwarsa) {
                return true; // permanen dianggap masih berlaku
            }
            return $s->tanggal_kedaluwarsa->gte($today);
        })->count();

        // Akan habis (misal <= 60 hari lagi)
        $akanHabis = $forStats->filter(function ($s) use ($today) {
            if (!$s->tanggal_kedaluwarsa) return false;
            $days = $today->diffInDays($s->tanggal_kedaluwarsa, false);
            return $days >= 0 && $days <= 60;
        })->count();

        // Permanen (tidak punya tanggal kedaluwarsa)
        $permanen = $forStats->whereNull('tanggal_kedaluwarsa')->count();

        // Data untuk kartu (pakai urutan tanggal terbit terbaru dulu)
        $items = $base->orderByDesc('tanggal_terbit')->get();

        return view('sertifikat.index', [
            'items'      => $items,
            'total'      => $total,
            'berlaku'    => $berlaku,
            'akanHabis'  => $akanHabis,
            'permanen'   => $permanen,
        ]);
    }

    /**
     * Unggah sertifikat.
     * Setelah upload:
     *  - Buat record sertifikat
     *  - Update status keikutsertaan → BERSERTIFIKAT
     */
    public function store(SertifikatStoreRequest $request)
    {
        $d     = $request->validated();
        $actor = $request->user();

        $isAdminOrLc = $actor->hasAnyRole(['admin', 'lc']);

        // Sertifikat ini untuk siapa?
        $targetUserId = isset($d['pengguna_id']) && $isAdminOrLc
            ? (int) $d['pengguna_id']
            : (int) $actor->id;

        if (! $isAdminOrLc && $targetUserId !== (int) $actor->id) {
            return $this->respond(
                $request,
                back()->with('error', 'Anda tidak berwenang mengunggah sertifikat untuk pengguna lain.'),
                ['message' => 'Forbidden'],
                403
            );
        }

        // Pastikan pendaftaran ada (kalau belum, buat)
        $pendaftaran = PendaftaranPelatihan::firstOrCreate(
            [
                'pelatihan_id' => $d['pelatihan_id'],
                'pengguna_id'  => $targetUserId,
            ],
            [
                'status_keikutsertaan' => PendaftaranPelatihan::KEIKUTSERTAAN_TERLAKSANA,
                'status_kehadiran'     => PendaftaranPelatihan::KEHADIRAN_HADIR,
            ]
        );

        // Cek duplicate
        $exists = Sertifikat::where('pelatihan_id', $d['pelatihan_id'])
            ->where('pengguna_id', $targetUserId)
            ->exists();

        if ($exists) {
            return $this->respond(
                $request,
                back()->with('error', 'Sertifikat sudah ada untuk pelatihan & pengguna ini.'),
                ['message' => 'Duplicate certificate'],
                422
            );
        }

        // Simpan file
        $disk = $d['berkas_disk'] ?? 'public';
        $path = $request->file('berkas')->store('sertifikat', $disk);

        // Buat sertifikat (langsung disetujui)
        $sertifikat = Sertifikat::create([
            'pelatihan_id'        => $d['pelatihan_id'],
            'pengguna_id'         => $targetUserId,
            'nomor_sertifikat'    => $d['nomor_sertifikat'] ?? null,
            'tanggal_terbit'      => $d['tanggal_terbit'],
            'tanggal_kedaluwarsa' => $d['tanggal_kedaluwarsa'] ?? null,
            'berkas_path'         => $path,
            'berkas_disk'         => $disk,
            'status'              => Sertifikat::DISETUJUI,
            'kode_verifikasi'     => (string) Str::uuid(),
            'pihak_penerbit'      => $d['pihak_penerbit'] ?? null,
            'catatan'             => $d['catatan'] ?? null,
        ]);

        // Update status pendaftaran → bersertifikat
        $pendaftaran->status_keikutsertaan = PendaftaranPelatihan::KEIKUTSERTAAN_BERSERTIFIKAT;
        $pendaftaran->save();

        // Tentukan redirect
        $redirectTo = $request->input('redirect_to') === 'pelatihan'
            ? route('pelatihan.index')
            : route('sertifikat.index');

        return $this->respond(
            $request,
            redirect($redirectTo)->with('success', 'Sertifikat berhasil diunggah.'),
            ['message' => 'Sertifikat diunggah', 'data' => $sertifikat],
            201
        );
    }

    /**
     * Verifikasi (approve/deny) sertifikat oleh Admin/LC.
     * (Masih dipertahankan kalau nanti kamu mau workflow persetujuan terpisah.)
     */
    public function approve(Request $request, Sertifikat $sertifikat)
    {
        $actor = $request->user();
        if (! $actor->hasAnyRole(['admin', 'lc'])) {
            return $this->respond(
                $request,
                redirect()->route('sertifikat.index')->with('error', 'Anda tidak berwenang memverifikasi sertifikat.'),
                ['message' => 'Forbidden'],
                403
            );
        }

        $data = $request->validate(['setuju' => 'required|boolean']);

        if ($sertifikat->status !== Sertifikat::MENUNGGU) {
            return $this->respond(
                $request,
                redirect()->route('sertifikat.index')->with('error', 'Sertifikat sudah pernah diverifikasi.'),
                ['message' => 'Already processed'],
                409
            );
        }

        $sertifikat->status = $data['setuju'] ? Sertifikat::DISETUJUI : Sertifikat::DITOLAK;
        $sertifikat->save();

        return $this->respond(
            $request,
            redirect()->route('sertifikat.index')->with('success', 'Status sertifikat diperbarui.'),
            ['message' => 'Status diperbarui', 'data' => $sertifikat]
        );
    }

    /**
     * Helper respons: JSON jika diminta, selain itu redirect/view.
     */
    private function respond(Request $request, $redirectResponse, array $jsonBody, int $jsonStatus = 200)
    {
        return $request->wantsJson()
            ? response()->json($jsonBody, $jsonStatus)
            : $redirectResponse;
    }
}
