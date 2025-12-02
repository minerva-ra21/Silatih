<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Roles;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['nama' => 'Administrator',     'slug' => Roles::ADMIN],
            ['nama' => 'Learning Champion', 'slug' => Roles::LC],
            ['nama' => 'Karyawan',          'slug' => Roles::KARYAWAN],
        ];

        foreach ($rows as $r) {
            Roles::updateOrCreate(['slug' => $r['slug']], $r);
        }
    }
}
