<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            DepartemenSeeder::class,
            JabatanSeeder::class,
            UsersSeeder::class,
            PelatihanSeeder::class,
            PendaftaranPelatihanSeeder::class,
        ]);
    }
}
