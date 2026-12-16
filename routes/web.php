<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DokterController;
use App\Http\Controllers\KasirController;
use App\Http\Middleware\Role;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'form'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => redirect('/'.auth()->user()->role));

    Route::prefix('admin')->middleware(Role::class.':admin')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard']);
        Route::get('/pendaftaran', [AdminController::class, 'pendaftaran']);
        Route::get('/pasien/baru', [AdminController::class, 'formPasien']);
        Route::post('/pasien', [AdminController::class, 'simpanPasien']);
        Route::post('/pasien/{pasien}/polis', [AdminController::class, 'tambahPolis']);
        Route::post('/polis/{polis}/toggle', [AdminController::class, 'togglePolis']);
        Route::post('/daftar', [AdminController::class, 'daftar']);
        Route::post('/batal/{kunjungan}', [AdminController::class, 'batal']);

        Route::get('/kehadiran', [AdminController::class, 'kehadiran']);
        Route::post('/kehadiran/{jadwal}', [AdminController::class, 'ubahKehadiran']);
        Route::post('/pindah/{kunjungan}', [AdminController::class, 'pindah']);
        Route::get('/laporan', [AdminController::class, 'laporan']);
        Route::get('/laporan/pdf', [AdminController::class, 'laporanPdf']);
        Route::get('/laporan/excel', [AdminController::class, 'laporanExcel']);
        Route::get('/riwayat', [AdminController::class, 'riwayat']);
        Route::get('/obat', [AdminController::class, 'obat']);
        Route::post('/obat', [AdminController::class, 'simpanObat']);
        Route::put('/obat/{obat}', [AdminController::class, 'ubahObat']);
        Route::delete('/obat/{obat}', [AdminController::class, 'hapusObat']);

        Route::get('/jadwal', [AdminController::class, 'jadwal']);
        Route::post('/dokter', [AdminController::class, 'simpanDokter']);
        Route::post('/jadwal', [AdminController::class, 'simpanJadwal']);
        Route::delete('/jadwal/{jadwal}', [AdminController::class, 'hapusJadwal']);

    });

    Route::prefix('dokter')->middleware(Role::class.':dokter')->group(function () {
        Route::get('/', [DokterController::class, 'index']);
        Route::get('/periksa/{kunjungan}', [DokterController::class, 'periksa']);
        Route::post('/periksa/{kunjungan}/diagnosis', [DokterController::class, 'tambahDiagnosis']);
        Route::post('/periksa/{kunjungan}', [DokterController::class, 'simpan']);
        Route::get('/riwayat', [DokterController::class, 'riwayat']);
        Route::post('/diagnosis/{detail}/revisi', [DokterController::class, 'revisi']);
        Route::get('/jadwal', [DokterController::class, 'jadwal']);
    });

    Route::prefix('kasir')->middleware(Role::class.':kasir')->group(function () {
        Route::get('/', [KasirController::class, 'index']);
        Route::get('/penebusan', [KasirController::class, 'penebusan']);
        Route::get('/riwayat', [KasirController::class, 'riwayat']);
        Route::post('/penebusan/{resep}/serahkan', [KasirController::class, 'serahkan']);
        Route::get('/{tagihan}/struk', [KasirController::class, 'struk'])->name('kasir.struk');
        Route::get('/{tagihan}', [KasirController::class, 'show']);
        Route::post('/{tagihan}/asuransi', [KasirController::class, 'asuransi']);
        Route::post('/{tagihan}/tunai', [KasirController::class, 'tunai']);
        Route::post('/{tagihan}/tutup', [KasirController::class, 'tutup']);
    });
});
