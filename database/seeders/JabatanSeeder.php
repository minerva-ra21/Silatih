<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Jabatan;

class JabatanSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['nama' => 'Kepala Departemen', 'kode' => 'KABAG'],
            ['nama' => 'Learning Champion', 'kode' => 'LC'],
            ['nama' => 'Staff',             'kode' => 'STAFF'],
        ];

        foreach ($rows as $r) {
            Jabatan::updateOrCreate(['kode' => $r['kode']], $r);
        }
    }
}
