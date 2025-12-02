<?php

namespace App\Http\Controllers;

use App\Http\Requests\PelatihanStoreRequest;
use App\Models\Pelatihan;
use App\Models\PendaftaranPelatihan;
use App\Models\Sertifikat;
use App\Models\LogAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PelatihanController extends Controller
{
    /**
     * LIST pelatihan milik user (berdasarkan pendaftaran miliknya).
     * Filter ringan: q (judul/lokasi), jenis (Pelatihan/Sertifikasi), from/to (tanggal_pelaksanaan).
     * Ringkasan: selesai / terjadwal / diperlukan / pembaruan (hanya milik user).
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // --- Normalisasi filter ---
        $qkey  = trim((string) $request->input('q'));
        $jenis = $request->input('jenis'); // Pelatihan | Sertifikasi
        $from  = $this->parseDate($request->input('from'));
        $to    = $this->parseDate($request->input('to'));
        if ($from && $to && $from->greaterThan($to)) {
            [$from, $to] = [$to, $from];
        }

        // --- Ambil pendaftaran milik user + pelatihannya ---
        $pendaftarans = PendaftaranPelatihan::query()
            ->where('pengguna_id', $user->id)
            ->whereHas('pelatihan', function ($q) use ($qkey, $jenis, $from, $to) {
                if ($qkey !== '') {
                    $q->where(function ($w) use ($qkey) {
                        $w->where('judul', 'like', "%{$qkey}%")
                            ->orWhere('lokasi', 'like', "%{$qkey}%");
                    });
                }
                if ($jenis) {
                    $q->where('jenis', $jenis);
                }
                if ($from) {
                    $q->whereDate('tanggal_pelaksanaan', '>=', $from->toDateString());
                }
                if ($to) {
                    $q->whereDate('tanggal_pelaksanaan', '<=', $to->toDateString());
                }
            })
            ->with('pelatihan') // eager load pelatihan
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        // --- Eager load sertifikat user untuk semua pelatihan di halaman ini ---
        $pelIds = collect($pendaftarans->items())->pluck('pelatihan_id')->all();
        $sertMap = Sertifikat::where('pengguna_id', $user->id)
            ->whereIn('pelatihan_id', $pelIds)
            ->get()
            ->keyBy('pelatihan_id');

        // --- Bentuk items untuk Blade (dipakai di kartu) ---
        $items = [];
        $today = Carbon::today();

        // PelatihanController@index

        foreach ($pendaftarans->items() as $pendaftaran) {
            $pel = $pendaftaran->pelatihan;
            if (! $pel) {
                continue;
            }

            $sert = $sertMap->get($pel->id);

            // Status ringkasan (kalau masih mau dipakai untuk statistik)
            $statusKartu = $this->hitStatusKartu($pel, $sert, $pendaftaran);

            // Hari sisa masa berlaku sertifikasi
            $hariSisa = null;
            if ($sert && $sert->tanggal_kedaluwarsa) {
                $hariSisa = $today->diffInDays(\Carbon\Carbon::parse($sert->tanggal_kedaluwarsa), false);
            }

            $items[] = (object) [
                'pelatihan_id'        => $pel->id,
                'pendaftaran_id'      => $pendaftaran->id,
                'judul'               => $pel->judul,
                'jenis'               => $pel->jenis,
                'tanggal_pelaksanaan' => $pel->tanggal_pelaksanaan,
                'status_keikutsertaan' => $pendaftaran->status_keikutsertaan,
                'status_kartu'        => $statusKartu,
                'hari_sisa'           => $hariSisa,
                'sertifikat'          => $sert,
                'moda'                => $pel->moda,
                'lokasi'              => $pel->lokasi,
                'deskripsi'           => $pel->deskripsi,
            ];
        }


        // --- Ringkasan (dari items) ---
        $statSelesai    = collect($items)->where('status', 'selesai')->count();
        $statTerjadwal  = collect($items)->where('status', 'terjadwal')->count();
        $statDiperlukan = collect($items)->where('status', 'diperlukan')->count();
        $statPembaruan  = collect($items)->where('status', 'pembaruan')->count();

        return view('pelatihan.index', [
            'items'           => $items,
            'filter'          => [
                'q'     => $qkey,
                'jenis' => $jenis,
                'from'  => $from?->toDateString(),
                'to'    => $to?->toDateString(),
            ],
            'statSelesai'     => $statSelesai,
            'statTerjadwal'   => $statTerjadwal,
            'statDiperlukan'  => $statDiperlukan,
            'statPembaruan'   => $statPembaruan,
            'paginator'       => $pendaftarans, // kalau nanti mau pakai ->links()
        ]);
    }

    /**
     * DETAIL pelatihan: user hanya boleh lihat jika dia punya pendaftaran
     * (LC/Admin nanti bisa kita longgarkan di level otorisasi).
     */
    public function show(Pelatihan $pelatihan, Request $request)
    {
        $user = $request->user();

        $punya = PendaftaranPelatihan::where('pengguna_id', $user->id)
            ->where('pelatihan_id', $pelatihan->id)
            ->exists();

        abort_unless($punya, 403, 'Anda tidak berhak melihat pelatihan ini.');

        // Untuk sementara, hanya tampilkan pendaftar = user sendiri
        $pendaftar = PendaftaranPelatihan::where('pelatihan_id', $pelatihan->id)
            ->where('pengguna_id', $user->id)
            ->with('pengguna:id,nomor_badge,nama')
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('pelatihan.show', compact('pelatihan', 'pendaftar'));
    }

    /**
     * SIMPAN pelatihan manual oleh USER:
     * - Validasi via PelatihanStoreRequest (judul, jenis, tanggal_pelaksanaan, moda, lokasi, deskripsi, status optional)
     * - Buat pelatihan
     * - Buat pendaftaran milik user (catatan = benchmark)
     * - Catat audit
     */
    public function store(PelatihanStoreRequest $request)
    {
        $user = $request->user();

        $data = $request->validated();
        // Kalau status tidak dikirim dari form → default draf (event “pribadi” user)
        $data['status'] = $data['status'] ?? Pelatihan::STATUS_DRAF;

        // Benchmark tidak disimpan di tabel pelatihan, tapi di pendaftaran (catatan)
        $benchmark = $request->input('benchmark');

        DB::transaction(function () use ($user, $data, $benchmark) {
            // 1) Buat pelatihan
            $pel = Pelatihan::create($data);

            // 2) Buat pendaftaran milik user
            PendaftaranPelatihan::create([
                'pelatihan_id'        => $pel->id,
                'pengguna_id'         => $user->id,
                'status_keikutsertaan' => PendaftaranPelatihan::KEIKUTSERTAAN_BELUM_TERLAKSANA,
                'status_kehadiran'    => PendaftaranPelatihan::KEHADIRAN_BELUM_VERIFIKASI,
                'diverifikasi_oleh'  => null,
                'diverifikasi_pada'  => null,
                'catatan'            => $benchmark,
            ]);

            // 3) Audit
            LogAudit::record('created', $pel, null, [
                'judul'       => $pel->judul,
                'jenis'       => $pel->jenis,
                'tanggal'     => $pel->tanggal_pelaksanaan?->toDateString(),
                'pengguna_id' => $user->id,
            ]);
        });

        return redirect()
            ->route('pelatihan.index')
            ->with('success', 'Pelatihan berhasil dibuat.');
    }

    /**
     * UPDATE pelatihan (lebih cocok dipakai LC/Admin untuk koreksi data master pelatihan).
     * Nanti bisa ditambah Gate/Policy supaya karyawan tidak bisa mengedit sembarangan.
     */
    public function update(Request $request, Pelatihan $pelatihan)
    {
        $before = $pelatihan->getOriginal();

        $data = $request->validate([
            'judul'               => ['sometimes', 'string', 'max:200'],
            'jenis'               => ['sometimes', 'in:Pelatihan,Sertifikasi'],
            'tanggal_pelaksanaan' => ['sometimes', 'date'],
            'moda'                => ['sometimes', 'in:Daring,Luring'],
            'lokasi'              => ['sometimes', 'string', 'max:200'],
            'deskripsi'           => ['sometimes', 'nullable', 'string'],
            'status'              => ['sometimes', 'in:draf,dipublikasi,batal'],
        ]);

        $pelatihan->update($data);

        LogAudit::record('updated', $pelatihan, null, [
            'before' => $before,
            'after'  => $pelatihan->getChanges(),
        ]);

        return back()->with('success', 'Pelatihan berhasil diperbarui.');
    }

    /**
     * HAPUS pelatihan (akan menghapus pendaftaran terkait via FK cascade kalau di-migrasi).
     * Nanti tinggal batasi di route/middleware untuk LC/Admin saja.
     */
    public function destroy(Request $request, Pelatihan $pelatihan)
    {
        $payload = [
            'id'    => $pelatihan->id,
            'judul' => $pelatihan->judul,
        ];

        LogAudit::record('deleted', $pelatihan, null, $payload);
        $pelatihan->delete();

        return redirect()
            ->route('pelatihan.index')
            ->with('success', 'Pelatihan berhasil dihapus.');
    }

    // ======================= Helpers =======================

    private function parseDate(?string $date): ?Carbon
    {
        if (!$date) return null;

        try {
            return Carbon::createFromFormat('Y-m-d', $date)->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Hitung status kartu untuk list:
     * - "pembaruan"  : punya sertifikat sertifikasi & kedaluwarsa <= 30 hari (atau sudah lewat)
     * - "selesai"    : punya sertifikat valid (non-sertifikasi atau sertifikasi masih berlaku)
     * - "terjadwal"  : belum ada sertifikat & tanggal pelaksanaan >= hari ini
     * - "diperlukan" : belum ada sertifikat & tanggal pelaksanaan kosong / sudah lewat
     */
    private function hitStatusKartu(Pelatihan $pel, ?Sertifikat $sert, PendaftaranPelatihan $pendaftaran): string
    {
        $today = Carbon::today();

        if ($sert) {
            if ($pel->jenis === Pelatihan::JENIS_SERTIFIKASI && $sert->tanggal_kedaluwarsa) {
                $days = $today->diffInDays(Carbon::parse($sert->tanggal_kedaluwarsa), false);
                if ($days <= 30) {
                    return 'pembaruan';
                }
            }
            return 'selesai';
        }

        if ($pel->tanggal_pelaksanaan && Carbon::parse($pel->tanggal_pelaksanaan)->greaterThanOrEqualTo($today)) {
            return 'terjadwal';
        }

        return 'diperlukan';
    }
}
