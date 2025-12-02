<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Departemen;

class DepartemenSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['nama' => 'SISMAN',         'kode' => 'SIS'],
            ['nama' => 'Human Capital',  'kode' => 'HC'],
            ['nama' => 'Keuangan',       'kode' => 'KEU'],
        ];

        foreach ($rows as $r) {
            Departemen::updateOrCreate(['kode' => $r['kode']], $r);
        }
    }
}
