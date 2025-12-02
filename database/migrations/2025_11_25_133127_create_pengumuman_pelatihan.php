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
        Schema::create('pengumuman_pelatihan', function (Blueprint $table) {
            $table->id();

            // Judul/tema singkat pengumuman
            $table->string('tema', 200);

            // Isi pengumuman bebas (LC tulis narasi:
            // tema, rencana waktu (Maret–April), moda (Zoom), jenis, CTA, dll)
            $table->longText('isi');

            // Status tampil pengumuman
            // draf        = belum tampil ke user
            // dipublikasi = tampil di halaman Pelatihan Mendatang
            // arsip       = disembunyikan (riwayat)
            $table->enum('status', ['draf', 'dipublikasi', 'arsip'])->default('draf');

            // Opsional: atur jadwal tampil otomatis
            $table->date('ditampilkan_mulai')->nullable();
            $table->date('ditampilkan_sampai')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index(['status', 'ditampilkan_mulai']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengumuman_pelatihan');
    }
};
