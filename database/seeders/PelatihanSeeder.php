<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Carbon\Carbon;
use App\Models\Pelatihan;

class PelatihanSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [
                'judul'               => 'Keselamatan Kerja Dasar',
                'jenis'               => Pelatihan::JENIS_PELATIHAN,      // "Pelatihan"
                'tanggal_pelaksanaan' => Carbon::today()->addDays(3),
                'moda'                => Pelatihan::MODA_LURING,         // "Luring"
                'lokasi'              => 'Ruang Pelatihan SISMAN',
                'deskripsi'           => 'Pelatihan peningkatan kompetensi karyawan terkait dasar-dasar K3, APD, evakuasi, dan pertolongan pertama.',
                'status'              => 'dipublikasi',
            ],
            [
                'judul'               => 'Audit Internal ISO 9001',
                'jenis'               => Pelatihan::JENIS_SERTIFIKASI,   // "Sertifikasi"
                'tanggal_pelaksanaan' => Carbon::today()->addDays(10),
                'moda'                => Pelatihan::MODA_DARING,         // "Daring"
                'lokasi'              => 'Zoom',
                'deskripsi'           => 'Teknik audit, penyusunan checklist, pelaporan temuan, dan tindak lanjut.',
                'status'              => 'dipublikasi',
            ],
        ];

        foreach ($rows as $r) {
            // Supaya kalau seeder dijalankan dua kali tidak dobel
            Pelatihan::firstOrCreate(
                [
                    'judul'               => $r['judul'],
                    'tanggal_pelaksanaan' => $r['tanggal_pelaksanaan'],
                ],
                $r
            );
        }
    }
}
