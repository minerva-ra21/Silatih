<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi.
     */
    public function up(): void
    {
        // --- Master Organisasi ---
        Schema::create('departemen', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('kode', 20)->unique();
            $table->timestamps();
            $table->softDeletes();

            $table->index('nama');
        });

        Schema::create('jabatan', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('kode', 30)->unique();
            $table->timestamps();
            $table->softDeletes();

            $table->index('nama');
        });

        // --- Pengguna (tetap pakai nama tabel 'users' demi kompatibel auth Laravel) ---
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable(); // <— tambahkan ini
            $table->string('password');
            $table->string('nomor_badge', 30)->unique();
            $table->foreignId('departemen_id')->nullable()->constrained('departemen')->nullOnDelete();
            $table->foreignId('jabatan_id')->nullable()->constrained('jabatan')->nullOnDelete();
            $table->string('avatar_path')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();

            $table->index('departemen_id');
            $table->index('jabatan_id');
            $table->index('nama');
        });


        // --- RBAC Sederhana ---
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 50);
            $table->string('slug', 50)->unique(); // admin|lc|karyawan
            $table->timestamps();

            $table->index('nama');
        });

        Schema::create('peran_pengguna', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['pengguna_id', 'role_id']);
            $table->index('role_id');
        });
    }

    /**
     * Rollback migrasi.
     */
    public function down(): void
    {
        // Urutan drop disesuaikan ketergantungan FK
        Schema::dropIfExists('peran_pengguna');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('users');
        Schema::dropIfExists('jabatan');
        Schema::dropIfExists('departemen');
    }
};
