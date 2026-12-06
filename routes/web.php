<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BerkasController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DisposisiController;
use App\Http\Controllers\KlasifikasiController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PermohonanController;
use App\Http\Controllers\SuratKeluarController;
use App\Http\Controllers\SuratMasukController;
use App\Http\Controllers\TemplateSuratController;
use App\Http\Controllers\VerifikasiController;
use Illuminate\Support\Facades\Route;

Route::get('verifikasi/{kode}', VerifikasiController::class)->middleware('throttle:30,1')->name('verifikasi');

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'form'])->name('login');
    Route::post('login', [AuthController::class, 'masuk']);
});

Route::middleware('auth')->group(function () {
    Route::post('keluar', [AuthController::class, 'keluar'])->name('logout');
    Route::get('kata-sandi', [AuthController::class, 'formSandi'])->name('sandi');
    Route::put('kata-sandi', [AuthController::class, 'ubahSandi']);

    Route::get('/', DashboardController::class)->name('beranda');
    Route::get('berkas/{berkas}', [BerkasController::class, 'show'])->name('berkas.show');
    Route::delete('berkas/{berkas}', [BerkasController::class, 'destroy'])->middleware('can:kelola')->name('berkas.destroy');

    Route::middleware('can:pegawai')->group(function () {
        Route::get('disposisi', [DisposisiController::class, 'index'])->name('disposisi.index');
        Route::put('disposisi/{disposisi}', [DisposisiController::class, 'update'])->name('disposisi.update');
    });

    Route::get('permohonan', [PermohonanController::class, 'index'])->name('permohonan.index');
    Route::post('permohonan', [PermohonanController::class, 'store'])->middleware('can:mohon')->name('permohonan.store');
    Route::put('permohonan/{permohonan}/tolak', [PermohonanController::class, 'tolak'])->middleware('can:kelola')->name('permohonan.tolak');

    // Rute "kelola" didaftarkan lebih dulu agar /create tidak tertangkap {surat}.
    Route::middleware('can:kelola')->group(function () {
        Route::resource('surat-masuk', SuratMasukController::class)->parameters(['surat-masuk' => 'surat'])
            ->except(['index', 'show'])->names('masuk');
        Route::put('surat-masuk/{surat}/selesai', [SuratMasukController::class, 'selesai'])->name('masuk.selesai');

        Route::get('surat-keluar/subjek', [SuratKeluarController::class, 'subjek'])->name('keluar.subjek');
        Route::get('surat-keluar/siapkan', [SuratKeluarController::class, 'siapkan'])->name('keluar.siapkan');
        Route::resource('surat-keluar', SuratKeluarController::class)->parameters(['surat-keluar' => 'surat'])
            ->except(['index', 'show'])->names('keluar');
        Route::put('surat-keluar/{surat}/ajukan', [SuratKeluarController::class, 'ajukan'])->name('keluar.ajukan');
        Route::post('surat-keluar/{surat}/berkas', [SuratKeluarController::class, 'berkas'])->name('keluar.berkas');

        Route::resource('template', TemplateSuratController::class)->except('show');
        Route::resource('klasifikasi', KlasifikasiController::class)->parameters(['klasifikasi' => 'klasifikasi'])
            ->only(['index', 'store', 'update', 'destroy']);
    });

    Route::middleware('can:staf')->group(function () {
        Route::get('surat-masuk', [SuratMasukController::class, 'index'])->name('masuk.index');
        Route::post('surat-masuk/{surat}/disposisi', [DisposisiController::class, 'store'])->name('disposisi.store');
        Route::get('surat-masuk/{surat}/lembar-disposisi', [DisposisiController::class, 'lembar'])->name('disposisi.lembar');
        Route::get('surat-keluar', [SuratKeluarController::class, 'index'])->name('keluar.index');
        Route::get('surat-keluar/{surat}', [SuratKeluarController::class, 'show'])->name('keluar.show');
        Route::get('laporan', LaporanController::class)->name('laporan');
    });

    Route::middleware('can:setujui')->group(function () {
        Route::put('surat-keluar/{surat}/setujui', [SuratKeluarController::class, 'setujui'])->name('keluar.setujui');
        Route::put('surat-keluar/{surat}/revisi', [SuratKeluarController::class, 'revisi'])->name('keluar.revisi');
        Route::put('surat-keluar/{surat}/batal', [SuratKeluarController::class, 'batal'])->name('keluar.batal');
    });

    // Diperiksa per surat di controller: penerima disposisi & pemohon juga boleh.
    Route::get('surat-masuk/{surat}', [SuratMasukController::class, 'show'])->name('masuk.show');
    Route::get('surat-keluar/{surat}/pdf', [SuratKeluarController::class, 'pdf'])->name('keluar.pdf');

    Route::middleware('can:admin')->group(function () {
        Route::post('pengguna/sinkron', [PenggunaController::class, 'sinkron'])->name('pengguna.sinkron');
        Route::resource('pengguna', PenggunaController::class)->only(['index', 'store', 'update']);
        Route::get('pengaturan', [PengaturanController::class, 'edit'])->name('pengaturan');
        Route::put('pengaturan', [PengaturanController::class, 'update']);
    });
});
