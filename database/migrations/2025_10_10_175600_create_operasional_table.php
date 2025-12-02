<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // --- PENDAFTARAN ---
        Schema::create('pendaftaran_pelatihan', function (Blueprint $table) {
            $table->id();

            // Relasi ke master pelatihan & user
            $table->foreignId('pelatihan_id')
                ->constrained('pelatihan')
                ->cascadeOnDelete();

            $table->foreignId('pengguna_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Status pelatihan per karyawan
            // - belum_terlaksana
            // - terlaksana
            // - bersertifikat   -> dipakai untuk kartu ringkasan "Selesai"
            // - tidak_terlaksana
            $table->enum('status_keikutsertaan', [
                'belum_terlaksana',
                'terlaksana',
                'bersertifikat',
                'tidak_terlaksana',
            ])->default('belum_terlaksana');

            // Status kehadiran (opsional tapi tetap kita simpan karena sudah terlanjur dipakai)
            $table->enum('status_kehadiran', [
                'belum_verifikasi',
                'hadir',
                'tidak_hadir',
            ])->default('belum_verifikasi');

            // Benchmark / surat tugas
            $table->boolean('is_benchmark')->default(false);
            $table->text('benchmark')->nullable();                // keterangan benchmark (opsional)
            $table->string('surat_tugas_path', 255)->nullable();  // path file surat tugas
            $table->string('surat_tugas_disk', 50)->default('public');

            // Verifikasi oleh LC/Admin
            $table->foreignId('diverifikasi_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('diverifikasi_pada')->nullable();
            $table->text('catatan')->nullable(); // catatan verifikasi (opsional)

            $table->timestamps();

            // Satu user hanya boleh satu pendaftaran per pelatihan
            $table->unique(['pelatihan_id', 'pengguna_id'], 'pendaftaran_unique');

            // Index untuk laporan & filter
            $table->index('status_keikutsertaan');
            $table->index('status_kehadiran');
            $table->index(['pengguna_id', 'status_keikutsertaan']);
            $table->index(['pelatihan_id', 'status_keikutsertaan']);
        });

        // --- SERTIFIKAT ---
        Schema::create('sertifikat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pelatihan_id')->constrained('pelatihan')->cascadeOnDelete();
            $table->foreignId('pengguna_id')->constrained('users')->cascadeOnDelete();
            $table->string('nomor_sertifikat', 120)->nullable();
            $table->date('tanggal_terbit');
            $table->date('tanggal_kedaluwarsa')->nullable();
            $table->string('berkas_path', 255);
            $table->string('berkas_disk', 50)->default('public');
            $table->enum('status', ['menunggu_verifikasi', 'disetujui', 'ditolak'])->default('menunggu_verifikasi');
            $table->string('kode_verifikasi', 64)->unique();
            $table->string('pihak_penerbit', 200)->nullable(); // informasi eksternal opsional
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Satu sertifikat per (pelatihan, pengguna)
            $table->unique(['pelatihan_id', 'pengguna_id']);

            // Indeks untuk monitoring kedaluwarsa & review status
            $table->index('tanggal_kedaluwarsa');
            $table->index('status');

            // Indeks tambahan untuk list milik user / per pelatihan
            $table->index('pengguna_id');
            $table->index('pelatihan_id');
            $table->index(['pengguna_id', 'status']);
        });

        // --- LOG AUDIT ---
        Schema::create('log_audit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 100);               // created/updated/deleted/approved/etc.
            $table->string('tipe_entitas', 100);       // App\Models\Pelatihan, dsb.
            $table->unsignedBigInteger('entitas_id');  // id entitas terkait
            $table->json('data')->nullable();          // before/after
            $table->timestamp('dibuat_pada')->useCurrent();

            $table->index(['tipe_entitas', 'entitas_id']);
            $table->index('pengguna_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('log_audit');
        Schema::dropIfExists('sertifikat');
        Schema::dropIfExists('pendaftaran_pelatihan');
    }
};
