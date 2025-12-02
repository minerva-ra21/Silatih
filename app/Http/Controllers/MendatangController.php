<?php

namespace App\Http\Controllers;

use App\Models\Pelatihan;
use Illuminate\Http\Request;

class MendatangController extends Controller
{
    /**
     * Halaman "Pelatihan Mendatang"
     * - Menampilkan daftar pelatihan berstatus DIPUBLIKASI
     * - Default: hanya yang tanggal_pelaksanaan >= hari ini
     * - Opsional: pencarian judul, filter jenis, toggle tampilkan yang sudah berlalu
     */
    public function index(Request $request)
    {
        $hariIni = now()->toDateString();

        // --- Query dasar pelatihan mendatang ---
        $q = Pelatihan::query()
            ->where('status', Pelatihan::STATUS_DIPUBLIKASI)
            ->whereNotNull('tanggal_pelaksanaan');

        // Filter "tampilkan_berlalu=1" → sertakan yang sudah lewat (untuk arsip)
        $tampilkanBerlalu = $request->boolean('tampilkan_berlalu', false);

        if ($tampilkanBerlalu) {
            // tampil semua yang dipublikasi, urut terbaru dulu
            $q->orderByDesc('tanggal_pelaksanaan');
        } else {
            // hanya yang akan datang (>= hari ini)
            $q->whereDate('tanggal_pelaksanaan', '>=', $hariIni)
                ->orderBy('tanggal_pelaksanaan');
        }

        // Pencarian judul (opsional): ?q=...
        if ($request->filled('q')) {
            $keyword = trim($request->string('q')->toString());
            if ($keyword !== '') {
                $q->where('judul', 'like', '%' . $keyword . '%');
            }
        }

        // Filter jenis (opsional): ?jenis=Pelatihan|Sertifikasi
        if ($request->filled('jenis')) {
            $jenis = $request->string('jenis')->toString();
            $allowed = [Pelatihan::JENIS_PELATIHAN, Pelatihan::JENIS_SERTIFIKASI];

            // boleh case-insensitive
            foreach ($allowed as $opt) {
                if (strcasecmp($jenis, $opt) === 0) {
                    $q->where('jenis', $opt);
                    break;
                }
            }
        }

        // Ambil data (kalau mau pagination, ganti ke paginate(..)->withQueryString())
        $items = $q->limit(6)->get();

        // TODO: nanti kalau tabel pengumuman sudah jadi,
        // ambil pengumuman LC dari tabel tersebut.
        $pengumuman = null;

        return view('mendatang.index', compact('items', 'pengumuman', 'tampilkanBerlalu'));
    }
}
