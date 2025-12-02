<?php

namespace Database\Factories;

use App\Models\Departemen;
use App\Models\Jabatan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    public function definition(): array
    {
        // Pastikan ada departemen & jabatan; jika belum ada, biarkan null (bisa diisi Seeder)
        $departemenId = Departemen::query()->inRandomOrder()->value('id');
        $jabatanId    = Jabatan::query()->inRandomOrder()->value('id');

        // Nomor badge unik format SIS-XXXX
        $badgeNumber = 'SIS-' . str_pad((string) fake()->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT);

        return [
            'nama'              => fake()->name(),
            'email'             => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password'          => 'password', // otomatis di-hash oleh cast 'hashed' di model
            'remember_token'    => Str::random(10),
            'nomor_badge'       => $badgeNumber,
            'departemen_id'     => $departemenId,
            'jabatan_id'        => $jabatanId,
            'avatar_path'       => null,
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
