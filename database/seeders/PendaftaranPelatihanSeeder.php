<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Pelatihan;
use App\Models\PendaftaranPelatihan;

class PendaftaranPelatihanSeeder extends Seeder
{
    public function run(): void
    {
        // Ambil user 1 & 2 (pastikan UsersSeeder sudah jalan)
        $user1 = User::where('email', 'user1@sisman.test')->first();
        $user2 = User::where('email', 'user2@sisman.test')->first();

        if (! $user1 || ! $user2) {
            $this->command?->warn('UsersSeeder belum dijalankan atau email user1/user2 berbeda.');
            return;
        }

        // Ambil beberapa pelatihan dari PelatihanSeeder
        $pelatihan = Pelatihan::orderBy('tanggal_pelaksanaan')->get();

        if ($pelatihan->isEmpty()) {
            $this->command?->warn('Belum ada data pelatihan. Jalankan PelatihanSeeder dulu.');
            return;
        }

        $pel1 = $pelatihan->get(0);
        $pel2 = $pelatihan->get(1) ?? $pel1;

        // ============= USER 1 =============

        // User 1 ikut pelatihan 1, sudah terlaksana & hadir
        PendaftaranPelatihan::updateOrCreate(
            [
                'pengguna_id'  => $user1->id,
                'pelatihan_id' => $pel1->id,
            ],
            [
                'status_keikutsertaan' => 'terlaksana',       // ENUM dari migrasi
                'status_kehadiran'     => 'hadir',            // ENUM dari migrasi
                'is_benchmark'         => false,
                'benchmark'            => null,
                'surat_tugas_path'     => null,
                'surat_tugas_disk'     => 'public',
                'created_at'           => now(),
                'updated_at'           => now(),
            ]
        );

        // User 1 juga daftar pelatihan 2, masih belum terlaksana
        PendaftaranPelatihan::updateOrCreate(
            [
                'pengguna_id'  => $user1->id,
                'pelatihan_id' => $pel2->id,
            ],
            [
                'status_keikutsertaan' => 'belum_terlaksana',
                'status_kehadiran'     => 'belum_verifikasi',
                'is_benchmark'         => false,
                'benchmark'            => null,
                'surat_tugas_path'     => null,
                'surat_tugas_disk'     => 'public',
                'created_at'           => now(),
                'updated_at'           => now(),
            ]
        );

        // ============= USER 2 =============

        // User 2 ikut pelatihan 1 sebagai benchmark
        PendaftaranPelatihan::updateOrCreate(
            [
                'pengguna_id'  => $user2->id,
                'pelatihan_id' => $pel1->id,
            ],
            [
                'status_keikutsertaan' => 'belum_terlaksana',  // misal pelatihannya masih akan datang
                'status_kehadiran'     => 'belum_verifikasi',
                'is_benchmark'         => true,
                'benchmark'            => 'Benchmark: Kunjungan ke PT ABC yang sudah menerapkan sistem XYZ.',
                'surat_tugas_path'     => null,      // nanti diisi saat upload
                'surat_tugas_disk'     => 'public',
                'created_at'           => now(),
                'updated_at'           => now(),
            ]
        );
    }
}
