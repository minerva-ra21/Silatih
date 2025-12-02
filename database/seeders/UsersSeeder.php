<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Roles;
use App\Models\Departemen;
use App\Models\Jabatan;

class UsersSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {

            // --- Siapkan departemen & jabatan default (pakai yang pertama kalau sudah ada) ---
            $departemen = Departemen::first() ?? Departemen::create([
                'nama' => 'Sekretariat & Manajemen',
                'kode' => 'SISMAN',
            ]);

            $jabatanAdmin = Jabatan::first() ?? Jabatan::create([
                'nama' => 'Administrator',
                'kode' => 'ADMIN',
            ]);

            $jabatanLc = Jabatan::where('kode', 'LC')->first() ?? Jabatan::create([
                'nama' => 'Learning Champion',
                'kode' => 'LC',
            ]);

            $jabatanKaryawan = Jabatan::where('kode', 'STAF')->first() ?? Jabatan::create([
                'nama' => 'Staf',
                'kode' => 'STAF',
            ]);

            // --- Ambil role dari tabel roles (RoleSeeder harus sudah jalan) ---
            $roles = Roles::whereIn('slug', ['admin', 'lc', 'karyawan'])
                ->get()
                ->keyBy('slug');

            // --- Definisi user ---
            $dataUsers = [
                'admin' => [
                    'nama'          => 'Admin SISMAN',
                    'email'         => 'admin@sisman.test',
                    'nomor_badge'   => 'SIS-0001',
                    'password'      => 'password', // <— untuk testing
                    'departemen_id' => $departemen->id,
                    'jabatan_id'    => $jabatanAdmin->id,
                    'role_slug'     => 'admin',
                ],
                'lc' => [
                    'nama'          => 'Learning Champion',
                    'email'         => 'lc@sisman.test',
                    'nomor_badge'   => 'SIS-0002',
                    'password'      => 'password',
                    'departemen_id' => $departemen->id,
                    'jabatan_id'    => $jabatanLc->id,
                    'role_slug'     => 'lc',
                ],
                'user1' => [
                    'nama'          => 'Karyawan Satu',
                    'email'         => 'user1@sisman.test',
                    'nomor_badge'   => 'SIS-0003',
                    'password'      => 'password',
                    'departemen_id' => $departemen->id,
                    'jabatan_id'    => $jabatanKaryawan->id,
                    'role_slug'     => 'karyawan',
                ],
                'user2' => [
                    'nama'          => 'Karyawan Dua',
                    'email'         => 'user2@sisman.test',
                    'nomor_badge'   => 'SIS-0004',
                    'password'      => 'password',
                    'departemen_id' => $departemen->id,
                    'jabatan_id'    => $jabatanKaryawan->id,
                    'role_slug'     => 'karyawan',
                ],
            ];

            foreach ($dataUsers as $key => $u) {
                // Buat / update user berdasarkan email (supaya seeder idempotent)
                $user = User::updateOrCreate(
                    ['email' => $u['email']],
                    [
                        'nama'          => $u['nama'],
                        'email'         => $u['email'],
                        'nomor_badge'   => $u['nomor_badge'],
                        'password'      => Hash::make($u['password']),
                        'departemen_id' => $u['departemen_id'],
                        'jabatan_id'    => $u['jabatan_id'],
                    ]
                );

                // Pasangkan role di peran_pengguna
                $role = $roles[$u['role_slug']] ?? null;
                if ($role) {
                    DB::table('peran_pengguna')->updateOrInsert(
                        [
                            'pengguna_id' => $user->id,
                            'role_id' => $role->id,
                        ],
                        [
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );
                }
            }
        });
    }
}
