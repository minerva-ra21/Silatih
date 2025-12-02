<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;

class OrgSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void {
        DB::table('departemen')->insert([
            ['nama'=>'SISMAN','kode'=>'SIS','created_at'=>now(),'updated_at'=>now()],
        ]);

        DB::table('jabatan')->insert([
            ['nama'=>'Staff SISMAN','kode'=>'STF-SIS','created_at'=>now(),'updated_at'=>now()],
            ['nama'=>'Learning Champion','kode'=>'LC-SIS','created_at'=>now(),'updated_at'=>now()],
        ]);
    }
}
