<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{
    DashboardController,
    PelatihanController,
    PendaftaranPelatihanController,
    MendatangController,
    JadwalController,
    SertifikatController,
    ExportController,
    VerifikasiController
};

// Halaman publik (opsional)
Route::get('/', fn() => view('welcome'))->name('welcome');

// ===== RUTE YANG WAJIB LOGIN (USER/KARYAWAN) =====
Route::middleware(['auth'])->group(function () {

    /**
     * 1) Dashboard
     */
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    /**
     * 2) Pendaftaran Pelatihan (relasi user <-> pelatihan)
     */
    // Karyawan daftar ke pelatihan
    Route::post('/pelatihan/{pelatihan}/pendaftaran', [PendaftaranPelatihanController::class, 'store'])
        ->name('pendaftaran.store');

    // Ubah status keikutsertaan via dropdown di kartu pelatihan
    Route::patch('/pendaftaran/{pendaftaran}/status', [PendaftaranPelatihanController::class, 'updateStatus'])
        ->name('pendaftaran.update-status');

    // Batalkan pendaftaran milik sendiri
    Route::post('/pendaftaran/{pendaftaran}/cancel', [PendaftaranPelatihanController::class, 'cancel'])
        ->name('pendaftaran.cancel');

    // Verifikasi kehadiran oleh admin/LC
    Route::post('/pendaftaran/{pendaftaran}/verify', [PendaftaranPelatihanController::class, 'verify'])
        ->name('pendaftaran.verify');

    /**
     * 3) Pelatihan (CRUD milik user sendiri)
     */
    Route::get('/pelatihan', [PelatihanController::class, 'index'])
        ->name('pelatihan.index');

    Route::post('/pelatihan', [PelatihanController::class, 'store'])
        ->name('pelatihan.store');

    Route::get('/pelatihan/{pelatihan}', [PelatihanController::class, 'show'])
        ->name('pelatihan.show');

    Route::put('/pelatihan/{pelatihan}', [PelatihanController::class, 'update'])
        ->name('pelatihan.update');

    Route::delete('/pelatihan/{pelatihan}', [PelatihanController::class, 'destroy'])
        ->name('pelatihan.destroy');

    /**
     * 4) Pelatihan Mendatang (informasi dari LC)
     */
    Route::get('/pelatihan-mendatang', [MendatangController::class, 'index'])
        ->name('mendatang.index');

    /**
     * 5) Jadwal
     */
    Route::get('/jadwal', [JadwalController::class, 'index'])
        ->name('jadwal.index');

    /**
     * 6) Sertifikat (list + upload milik user)
     */
    Route::get('/sertifikat', [SertifikatController::class, 'index'])
        ->name('sertifikat.index');

    Route::get('/sertifikat/{sertifikat}', [SertifikatController::class, 'show'])
        ->name('sertifikat.show');

    Route::post('/sertifikat', [SertifikatController::class, 'store'])
        ->name('sertifikat.store');

    Route::get('/sertifikat/{sertifikat}/download', [SertifikatController::class, 'download'])
        ->name('sertifikat.download');

    // Verifikasi / approve sertifikat oleh admin/LC (kalau sudah dipakai di controller)
    Route::post('/sertifikat/{sertifikat}/approve', [SertifikatController::class, 'approve'])
        ->name('sertifikat.approve');

    /**
     * 7) Export Data
     */
    Route::get('/export', fn() => view('export.index'))
        ->name('export.index');

    Route::post('/export', [ExportController::class, 'store'])
        ->name('export.store');
});

// Verifikasi publik via kode (tanpa login)
Route::get('/verifikasi/{kode}', [VerifikasiController::class, 'show'])
    ->name('verifikasi.show');

// Rute auth (login/daftar/lupa password dari Breeze)
require __DIR__ . '/auth.php';
