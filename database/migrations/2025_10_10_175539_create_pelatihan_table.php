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
        Schema::create('pelatihan', function (Blueprint $table) {
            $table->id();

            // Inti pelatihan
            $table->string('judul', 200);
            $table->enum('jenis', ['Pelatihan', 'Sertifikasi']); // sesuai UI

            // Satu tanggal saja, bukan rentang
            $table->date('tanggal_pelaksanaan')->nullable();

            // Moda: Daring atau Luring (Hibrida bisa ditambah nanti kalau perlu)
            $table->enum('moda', ['Daring', 'Luring']);

            // Lokasi:
            // - Luring: nama ruangan/gedung
            // - Daring: misal "Zoom", "Google Meet", "Microsoft Teams"
            $table->string('lokasi', 200)->nullable();

            // Deskripsi (boleh kosong; default diisi di level aplikasi)
            $table->longText('deskripsi')->nullable();

            // Status publikasi pelatihan (bukan status keikutsertaan user)
            // draf        = belum terlihat user
            // dipublikasi = tampil di Pelatihan Mendatang
            // batal       = pelatihan dibatalkan
            $table->enum('status', ['draf', 'dipublikasi', 'batal'])->default('draf');

            $table->timestamps();
            $table->softDeletes();

            // Index untuk filter
            $table->index('status');
            $table->index('tanggal_pelaksanaan');
            $table->index(['status', 'tanggal_pelaksanaan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pelatihan');
    }
};
