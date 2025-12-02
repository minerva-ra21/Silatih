<?php

namespace App\Http\Controllers;

use App\Models\Pelatihan;
use App\Models\PendaftaranPelatihan;
use App\Models\Sertifikat;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    /**
     * Tampilkan form export.
     */
    public function index(Request $r)
    {
        return view('export.index');
    }

    /**
     * Proses export CSV.
     */
    public function store(Request $r): StreamedResponse
    {
        $validated = $r->validate([
            'jenis'        => 'required|in:pelatihan,pendaftaran,sertifikat',
            'format'       => 'required|in:csv,xlsx',
            'from'         => 'nullable|date',
            'to'           => 'nullable|date',
            'excel_compat' => 'nullable|boolean',
            // filter tambahan tidak wajib divalidasi ketat, tapi boleh:
            'ruang'                   => 'nullable|in:semua,pelatihan,sertifikat,keduanya',
            'tahun'                   => 'nullable|integer|min:2000|max:2100',
            'status_pelaksanaan'      => 'nullable|array',
            'status_pelaksanaan.*'    => 'in:terlaksana,belum_terlaksana',
            'jenis_pelatihan'         => 'nullable|array',
            'jenis_pelatihan.*'       => 'in:Pelatihan,Sertifikasi',
            'kolom'                   => 'nullable|array',
            'kolom.*'                 => 'in:nama_user,nomor_badge,departemen,jabatan,nama_pelatihan,nomor_sertifikat,tanggal_pelaksanaan,tanggal_terbit,masa_berlaku,jenis,status_pelatihan',
        ]);

        $jenis  = $validated['jenis'];
        $format = $validated['format'];

        if ($format === 'xlsx') {
            abort(501, 'Export XLSX belum diaktifkan. Gunakan CSV terlebih dahulu.');
        }

        // Normalisasi tanggal
        $from = !empty($validated['from'])
            ? date('Y-m-d', strtotime($validated['from']))
            : null;

        $to = !empty($validated['to'])
            ? date('Y-m-d', strtotime($validated['to']))
            : null;

        // Jika user isi tahun tapi tidak isi from/to → pakai 1 Jan s/d 31 Des tahun tsb.
        if (!$from && !$to && !empty($validated['tahun'])) {
            $tahun = (int) $validated['tahun'];
            $from  = sprintf('%04d-01-01', $tahun);
            $to    = sprintf('%04d-12-31', $tahun);
        }

        $filename = $jenis . '-' . now()->format('Ymd_His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma'              => 'no-cache',
        ];

        return response()->stream(function () use ($r, $jenis, $from, $to) {
            $out = fopen('php://output', 'w');

            // Tambahkan BOM agar Excel Windows membaca UTF-8 dengan benar (opsional)
            if ($r->boolean('excel_compat')) {
                echo "\xEF\xBB\xBF";
            }

            // Helper menulis baris CSV
            $write = function (array $row) use ($out) {
                fputcsv($out, $row);
            };

            // Helper membersihkan nilai (hilangkan newline/tab)
            $clean = function ($v) {
                if ($v === null) return '';
                $v = is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE);
                $v = str_replace(["\r\n", "\n", "\r", "\t"], ' ', $v);
                return trim($v);
            };

            $user = $r->user();
            $isAdminOrLc = $user && method_exists($user, 'hasAnyRole')
                && $user->hasAnyRole(['admin', 'lc']);

            $ruang              = $r->input('ruang', 'semua');
            $statusFilter       = (array) $r->input('status_pelaksanaan', []);
            $jenisPelatihan     = (array) $r->input('jenis_pelatihan', []);
            $requestedColumns   = (array) $r->input('kolom', []);

            switch ($jenis) {
                case 'pelatihan':
                    // Export master pelatihan (difilter per user jika bukan admin/LC)
                    $write([
                        'judul',
                        'jenis',
                        'tanggal_pelaksanaan',
                        'moda',
                        'lokasi',
                        'deskripsi',
                        'status',
                        'dibuat_pada',
                    ]);

                    Pelatihan::query()
                        ->when(!$isAdminOrLc, function ($q) use ($user) {
                            $q->whereHas('pendaftaran', function ($qp) use ($user) {
                                $qp->where('pengguna_id', $user->id);
                            });
                        })
                        ->when($from, fn($q) => $q->whereDate('tanggal_pelaksanaan', '>=', $from))
                        ->when($to,   fn($q) => $q->whereDate('tanggal_pelaksanaan', '<=', $to))
                        ->orderBy('tanggal_pelaksanaan')
                        ->chunk(1000, function ($chunk) use ($write, $clean) {
                            foreach ($chunk as $x) {
                                $write([
                                    $clean($x->judul),
                                    $clean($x->jenis),
                                    $clean(optional($x->tanggal_pelaksanaan)->format('d-m-Y')),
                                    $clean($x->moda),
                                    $clean($x->lokasi),
                                    $clean($x->deskripsi),
                                    $clean($x->status),
                                    $clean(optional($x->created_at)->format('d-m-Y H:i')),
                                ]);
                            }
                        });
                    break;

                case 'pendaftaran':
                    /**
                     * Laporan utama:
                     *  - basis data: pendaftaran_pelatihan
                     *  - difilter per user (karyawan hanya datanya sendiri; admin/LC bisa semua)
                     *  - bisa filter:
                     *      - status pelaksanaan
                     *      - jenis pelatihan
                     *      - tanggal (pelatihan / sertifikat / keduanya)
                     *  - kolom dinamis sesuai checkbox
                     */

                    // Definisi kolom yang tersedia
                    $columns = [
                        'nama_user' => [
                            'label' => 'Nama Karyawan',
                            'value' => function ($p) {
                                return optional($p->pengguna)->nama;
                            },
                        ],
                        'nomor_badge' => [
                            'label' => 'Nomor Badge',
                            'value' => function ($p) {
                                return optional($p->pengguna)->nomor_badge;
                            },
                        ],
                        'departemen' => [
                            'label' => 'Departemen',
                            'value' => function ($p) {
                                // sesuaikan dengan field sebenarnya di tabel users
                                return optional($p->pengguna)->departemen;
                            },
                        ],
                        'jabatan' => [
                            'label' => 'Posisi',
                            'value' => function ($p) {
                                // sesuaikan dengan field sebenarnya di tabel users
                                return optional($p->pengguna)->jabatan;
                            },
                        ],
                        'nama_pelatihan' => [
                            'label' => 'Nama Pelatihan',
                            'value' => function ($p) {
                                return optional($p->pelatihan)->judul;
                            },
                        ],
                        'nomor_sertifikat' => [
                            'label' => 'Nomor Sertifikat',
                            'value' => function ($p) {
                                return optional($p->sertifikat_for_export)->nomor_sertifikat ?? null;
                            },
                        ],
                        'tanggal_pelaksanaan' => [
                            'label' => 'Tanggal Pelaksanaan',
                            'value' => function ($p) {
                                $tgl = optional($p->pelatihan)->tanggal_pelaksanaan;
                                return $tgl ? $tgl->format('d-m-Y') : null;
                            },
                        ],
                        'tanggal_terbit' => [
                            'label' => 'Tanggal Terbit Sertifikat',
                            'value' => function ($p) {
                                $tgl = optional($p->sertifikat_for_export)->tanggal_terbit;
                                return $tgl ? $tgl->format('d-m-Y') : null;
                            },
                        ],
                        'masa_berlaku' => [
                            'label' => 'Masa Berlaku (Sertifikasi)',
                            'value' => function ($p) {
                                $sert = $p->sertifikat_for_export ?? null;
                                if (!$sert) {
                                    return null;
                                }
                                if ($sert->tanggal_kedaluwarsa) {
                                    return $sert->tanggal_kedaluwarsa->format('d-m-Y');
                                }
                                return 'Permanen';
                            },
                        ],
                        'jenis' => [
                            'label' => 'Jenis Pelatihan',
                            'value' => function ($p) {
                                return optional($p->pelatihan)->jenis;
                            },
                        ],
                        'status_pelatihan' => [
                            'label' => 'Status Pelatihan',
                            'value' => function ($p) {
                                return $p->status_keikutsertaan;
                            },
                        ],
                    ];

                    // Jika user tidak memilih kolom sama sekali → pakai semua
                    if (empty($requestedColumns)) {
                        $selected = array_keys($columns);
                    } else {
                        // Jaga-jaga: hanya ambil kolom yang dikenal
                        $selected = array_values(array_intersect(array_keys($columns), $requestedColumns));
                        if (empty($selected)) {
                            $selected = array_keys($columns);
                        }
                    }

                    // Tulis header sesuai kolom terpilih
                    $header = [];
                    foreach ($selected as $key) {
                        $header[] = $columns[$key]['label'];
                    }
                    $write($header);

                    // Bangun query pendaftaran
                    $q = PendaftaranPelatihan::with(['pengguna', 'pelatihan'])
                        ->when(!$isAdminOrLc, function ($qq) use ($user) {
                            $qq->where('pengguna_id', $user->id);
                        });

                    // Filter status pelaksanaan
                    if (!empty($statusFilter)) {
                        $allowedStatus = [];
                        if (in_array('terlaksana', $statusFilter, true)) {
                            $allowedStatus[] = PendaftaranPelatihan::KEIKUTSERTAAN_TERLAKSANA;
                            $allowedStatus[] = PendaftaranPelatihan::KEIKUTSERTAAN_BERSERTIFIKAT;
                        }
                        if (in_array('belum_terlaksana', $statusFilter, true)) {
                            $allowedStatus[] = PendaftaranPelatihan::KEIKUTSERTAAN_BELUM_TERLAKSANA;
                            $allowedStatus[] = PendaftaranPelatihan::KEIKUTSERTAAN_TIDAK_TERLAKSANA;
                        }
                        $allowedStatus = array_unique($allowedStatus);

                        if (!empty($allowedStatus)) {
                            $q->whereIn('status_keikutsertaan', $allowedStatus);
                        }
                    }

                    // Filter jenis pelatihan
                    if (!empty($jenisPelatihan)) {
                        $q->whereHas('pelatihan', function ($qp) use ($jenisPelatihan) {
                            $qp->whereIn('jenis', $jenisPelatihan);
                        });
                    }

                    // Filter tanggal berdasarkan "ruang"
                    if ($from || $to) {
                        if ($ruang === 'pelatihan') {
                            $q->whereHas('pelatihan', function ($qp) use ($from, $to) {
                                if ($from) {
                                    $qp->whereDate('tanggal_pelaksanaan', '>=', $from);
                                }
                                if ($to) {
                                    $qp->whereDate('tanggal_pelaksanaan', '<=', $to);
                                }
                            });
                        } elseif ($ruang === 'sertifikat') {
                            $q->whereHas('pelatihan.sertifikat', function ($qs) use ($from, $to, $user, $isAdminOrLc) {
                                if (!$isAdminOrLc) {
                                    $qs->where('pengguna_id', $user->id);
                                }
                                if ($from) {
                                    $qs->whereDate('tanggal_terbit', '>=', $from);
                                }
                                if ($to) {
                                    $qs->whereDate('tanggal_terbit', '<=', $to);
                                }
                            });
                        } elseif ($ruang === 'keduanya') {
                            $q->where(function ($outer) use ($from, $to, $user, $isAdminOrLc) {
                                $outer->whereHas('pelatihan', function ($qp) use ($from, $to) {
                                    if ($from) {
                                        $qp->whereDate('tanggal_pelaksanaan', '>=', $from);
                                    }
                                    if ($to) {
                                        $qp->whereDate('tanggal_pelaksanaan', '<=', $to);
                                    }
                                })->orWhereHas('pelatihan.sertifikat', function ($qs) use ($from, $to, $user, $isAdminOrLc) {
                                    if (!$isAdminOrLc) {
                                        $qs->where('pengguna_id', $user->id);
                                    }
                                    if ($from) {
                                        $qs->whereDate('tanggal_terbit', '>=', $from);
                                    }
                                    if ($to) {
                                        $qs->whereDate('tanggal_terbit', '<=', $to);
                                    }
                                });
                            });
                        }
                        // ruang === 'semua' → tidak ada filter tanggal
                    }

                    $pendaftaran = $q->orderByDesc('id')->get();

                    // Ambil sertifikat terkait untuk user ini (per pelatihan & pengguna)
                    if ($isAdminOrLc) {
                        // admin/LC: sertifikat untuk semua pengguna yang ada di koleksi pendaftaran
                        $sertMap = Sertifikat::whereIn('pengguna_id', $pendaftaran->pluck('pengguna_id')->unique())
                            ->whereIn('pelatihan_id', $pendaftaran->pluck('pelatihan_id')->unique())
                            ->get()
                            ->groupBy(function ($s) {
                                return $s->pengguna_id . '-' . $s->pelatihan_id;
                            });
                    } else {
                        // karyawan biasa: cukup sertifikat miliknya
                        $sertMap = Sertifikat::where('pengguna_id', $user->id)
                            ->whereIn('pelatihan_id', $pendaftaran->pluck('pelatihan_id')->unique())
                            ->get()
                            ->keyBy('pelatihan_id');
                    }

                    // Tulis data baris per baris
                    foreach ($pendaftaran as $p) {
                        // Cari sertifikat yang cocok
                        if ($isAdminOrLc) {
                            $key  = $p->pengguna_id . '-' . $p->pelatihan_id;
                            $sert = optional($sertMap->get($key))->first();
                        } else {
                            $sert = $sertMap->get($p->pelatihan_id);
                        }

                        // inject sertifikat sebagai property sementara agar mudah diakses di closure
                        $p->setRelation('sertifikat_for_export', $sert);

                        $row = [];
                        foreach ($selected as $key) {
                            $valueCallback = $columns[$key]['value'];
                            $row[] = $clean($valueCallback($p));
                        }
                        $write($row);
                    }

                    break;

                case 'sertifikat':
                    // Export sertifikat saja (tetap difilter per user kecuali admin/LC)
                    $write([
                        'pelatihan',
                        'badge',
                        'nama',
                        'nomor_sertifikat',
                        'tanggal_terbit',
                        'tanggal_kedaluwarsa',
                        'status',
                        'kode_verifikasi',
                        'pihak_penerbit',
                    ]);

                    Sertifikat::with([
                            'pengguna:id,nomor_badge,nama',
                            'pelatihan:id,judul',
                        ])
                        ->when(!$isAdminOrLc, function ($q) use ($user) {
                            $q->where('pengguna_id', $user->id);
                        })
                        ->when($from, fn($q) => $q->whereDate('tanggal_terbit', '>=', $from))
                        ->when($to,   fn($q) => $q->whereDate('tanggal_terbit', '<=', $to))
                        ->orderByDesc('tanggal_terbit')
                        ->chunk(1000, function ($chunk) use ($write, $clean) {
                            foreach ($chunk as $x) {
                                $write([
                                    $clean(optional($x->pelatihan)->judul),
                                    $clean(optional($x->pengguna)->nomor_badge),
                                    $clean(optional($x->pengguna)->nama),
                                    $clean($x->nomor_sertifikat),
                                    $clean(optional($x->tanggal_terbit)->format('d-m-Y')),
                                    $clean(optional($x->tanggal_kedaluwarsa)->format('d-m-Y')),
                                    $clean($x->status),
                                    $clean($x->kode_verifikasi),
                                    $clean($x->pihak_penerbit),
                                ]);
                            }
                        });
                    break;
            }

            fclose($out);
        }, 200, $headers);
    }
}
