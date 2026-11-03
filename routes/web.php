<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\PengajuancutiController;
use App\Http\Controllers\PengajuanlupaabsenController;
use App\Http\Controllers\PengajuansuratController;
use App\Http\Controllers\CutiTambahanController;
use App\Http\Controllers\LemburController;
use App\Http\Controllers\RekapabsensiController;
use App\Http\Controllers\RekaplemburController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PpnpnController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\PengajuanController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\ManajemenCutiController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Admin\AbsensiController as AdminAbsensiController;
use App\Http\Controllers\Admin\LupaAbsenController as AdminLupaAbsenController;
use App\Http\Controllers\Admin\SuratController as AdminSuratController;
use App\Http\Controllers\Admin\CutiController as AdminCutiController;
use App\Http\Controllers\Admin\LemburController as AdminLemburController;
use App\Http\Controllers\Admin\CutiLaluController as AdminCutiLaluController;
use App\Http\Controllers\Admin\LiburController as AdminLiburController;

// ROOT — Redirect ke dashboard atau login
Route::get('/', function () {
    if (auth()->check()) {
        return redirect('/dashboard');
    }
    return redirect('/login');
})->name('home');


// ============================================
// ROUTE PUBLIK (Belum login)
// ============================================
Route::get('/login',   [LoginController::class, 'index'])->name('login');
Route::post('/login',  [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/register',  [LoginController::class, 'register'])->name('register');
Route::post('/register', [LoginController::class, 'storeRegister'])->name('register.store');


// ============================================
// ROUTE TERLINDUNG (Wajib login)
// ============================================
Route::middleware('auth')->group(function () {

    // DASHBOARD
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ABSENSI (PPNPN)
    Route::get('/absensi',         [AbsensiController::class, 'index'])->name('absensi.index');
    Route::post('/absensi/masuk',  [AbsensiController::class, 'masuk'])->name('absensi.masuk');
    Route::post('/absensi/pulang', [AbsensiController::class, 'pulang'])->name('absensi.pulang');

    // CUTI (PPNPN)
    Route::get('/pengajuan_cuti',  [PengajuancutiController::class, 'index'])->name('pengajuan_cuti.index');
    Route::post('/pengajuan_cuti', [PengajuancutiController::class, 'store'])->name('pengajuan_cuti.store');
    Route::put('/pengajuan_cuti/{pengajuancuti}', [PengajuancutiController::class, 'update'])->name('pengajuan_cuti.update');

    // LUPA ABSEN
    Route::get('/lupa-absen',  [PengajuanlupaabsenController::class, 'index'])->name('lupa-absen.index');
    Route::post('/lupa-absen', [PengajuanlupaabsenController::class, 'store'])->name('lupa-absen.store');
    Route::post('/lupa-absen/{lupaAbsen}/approve', [PengajuanlupaabsenController::class, 'approve'])->name('lupa-absen.approve');
    Route::post('/lupa-absen/{lupaAbsen}/reject',  [PengajuanlupaabsenController::class, 'reject'])->name('lupa-absen.reject');

    // LEMBUR
    Route::get('/lembur',  [LemburController::class, 'index'])->name('lembur.index');
    Route::post('/lembur', [LemburController::class, 'store'])->name('lembur.store');
    Route::post('/lembur/{lembur}/approve', [LemburController::class, 'approve'])->name('lembur.approve');
    Route::post('/lembur/{lembur}/reject',  [LemburController::class, 'reject'])->name('lembur.reject');

    // SURAT LAINNYA (PPNPN)
    Route::get('/pengajuan_surat',  [PengajuansuratController::class, 'index'])->name('pengajuan_surat.index');
    Route::post('/pengajuan_surat', [PengajuansuratController::class, 'store'])->name('pengajuan_surat.store');
    Route::put('/pengajuan_surat/{pengajuanSurat}', [PengajuansuratController::class, 'update'])->name('pengajuan_surat.update');

    // PROFIL
    Route::get('/profil',      [ProfilController::class, 'index'])->name('profil.index');
    Route::get('/profil/edit', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil',      [ProfilController::class, 'update'])->name('profil.update');
    Route::put('/profil/password', [ProfilController::class, 'updatePassword'])->name('profil.password');

    // REKAP ABSENSI SAYA (PPNPN)
    Route::get('/rekap-saya',              [RekapabsensiController::class, 'rekapSaya'])->name('rekap-saya');
    Route::get('/rekap-saya/export/excel', [RekapabsensiController::class, 'exportExcelSaya'])->name('rekap-saya.export.excel');
    Route::get('/rekap-saya/export/pdf',   [RekapabsensiController::class, 'exportPdfSaya'])->name('rekap-saya.export.pdf');

    // Preview File
    Route::get('/file/{type}/{id}', [FileController::class, 'preview'])->name('file.preview');

    Route::middleware(['auth', 'force.change.password'])->group(function () {});
    
    // Toggle pendaftaran
    Route::post('/admin/toggle-pendaftaran', function () {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        $status = \App\Models\User::togglePendaftaran();

        return back()->with(
            'success',
            'Pendaftaran berhasil ' . ($status ? 'dibuka' : 'ditutup') . '.'
        );
    })->middleware('auth')->name('admin.toggle-pendaftaran');
});

    // PEGAWAI ONLY
    Route::middleware('role:pegawai')->group(function () {
        Route::get('/cuti-tambahan',  [CutiTambahanController::class, 'index'])->name('cuti_tambahan.index');
        Route::post('/cuti-tambahan', [CutiTambahanController::class, 'store'])->name('cuti_tambahan.store');
        Route::post('/cuti-tambahan/{cutiTambahan}/upload', [CutiTambahanController::class, 'uploadSurat'])->name('cuti_tambahan.upload');
        Route::post('/cuti-tambahan/{cutiTambahan}/cancel', [CutiTambahanController::class, 'cancel'])->name('cuti_tambahan.cancel');
        Route::post('/cuti-tambahan/{cutiTambahan}/batal-pending', [CutiTambahanController::class, 'batalPending'])->name('cuti_tambahan.batal_pending');
    });

    // ADMIN ONLY
    Route::middleware('role:admin')->group(function () {

        // DATA PPNPN
        Route::get('/ppnpn', [PpnpnController::class, 'index'])->name('ppnpn.index');
        Route::post('/ppnpn/{user}/nonaktifkan', [PpnpnController::class, 'nonaktifkan'])->name('ppnpn.nonaktifkan');
        Route::post('/ppnpn/{user}/aktifkan',    [PpnpnController::class, 'aktifkan'])->name('ppnpn.aktifkan');

        // MANAJEMEN CUTI (PPNPN)
        Route::get('/manajemen-cuti', [ManajemenCutiController::class, 'indexAll'])
            ->name('manajemen-cuti.index');

        Route::post('/ppnpn/reset-semua-cuti', [PpnpnController::class, 'resetSemuaCuti'])
            ->name('ppnpn.reset-semua-cuti');

        Route::post('/ppnpn/{user}/reset-cuti', [PpnpnController::class, 'resetCuti'])
            ->name('ppnpn.reset-cuti');

        Route::get('/ppnpn/{user}/manajemen-cuti', [ManajemenCutiController::class, 'index'])
            ->name('ppnpn.manajemen-cuti');

        Route::post('/ppnpn/{user}/manajemen-cuti', [ManajemenCutiController::class, 'store'])
            ->name('ppnpn.manajemen-cuti.store');

        Route::put('/manajemen-cuti/{cuti}', [ManajemenCutiController::class, 'update'])
            ->name('manajemen-cuti.update');

        Route::delete('/manajemen-cuti/{cuti}', [ManajemenCutiController::class, 'destroy'])
            ->name('manajemen-cuti.destroy');

        // MONITORING CUTI TAMBAHAN (PEGAWAI)
        Route::get('/monitoring-cuti-tambahan', [CutiTambahanController::class, 'adminIndex'])
            ->name('cuti_tambahan.admin.index');

        Route::get('/monitoring-cuti-tambahan/{cutiTambahan}/download', [CutiTambahanController::class, 'downloadSurat'])
            ->name('cuti_tambahan.admin.download');
        
        Route::put('/monitoring-cuti-tambahan/{cutiTambahan}', [CutiTambahanController::class, 'adminUpdate'])
            ->name('cuti_tambahan.admin.update');

        Route::post('/monitoring-cuti-tambahan/{cutiTambahan}/cancel', [CutiTambahanController::class, 'adminCancel'])
            ->name('cuti_tambahan.admin.cancel');
        // TAMBAH INI
        Route::post('/cuti-tambahan/{cutiTambahan}/upload', [CutiTambahanController::class, 'uploadSurat'])
            ->name('cuti_tambahan.upload');
    });

        // APPROVAL CENTER
        Route::get('/pengajuan', [PengajuanController::class, 'index'])->name('pengajuan.index');

        // REKAP ABSENSI
        Route::get('/rekap',              [RekapabsensiController::class, 'index'])->name('rekapabsensi.index');
        Route::get('/rekap/export/excel', [RekapabsensiController::class, 'exportExcel'])->name('rekapabsensi.export.excel');
        Route::get('/rekap/export/pdf',   [RekapabsensiController::class, 'exportPdf'])->name('rekapabsensi.export.pdf');

        // REKAP LEMBUR
        Route::get('/rekap-lembur',              [RekaplemburController::class, 'index'])->name('rekaplembur.index');
        Route::get('/rekap-lembur/export/excel', [RekaplemburController::class, 'exportExcel'])->name('rekaplembur.export.excel');
        Route::get('/rekap-lembur/export/pdf',   [RekaplemburController::class, 'exportPdf'])->name('rekaplembur.export.pdf');

        // LAPORAN
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');

        Route::middleware(['auth', 'admin'])->prefix('admin/control')->group(function () {

        // Halaman utama
        Route::get('/', [AdminController::class, 'index'])
            ->name('admin.control');

        // User management
        Route::post('/user', [AdminController::class, 'userStore'])
            ->name('admin.user.store');

        Route::put('/user/{user}', [AdminController::class, 'userUpdate'])
            ->name('admin.user.update');

        Route::delete('/user/{user}', [AdminController::class, 'userDestroy'])
            ->name('admin.user.destroy');

        // =====================================================
        // ABSENSI MANAGEMENT
        // =====================================================
        Route::post('/absensi', [AdminAbsensiController::class, 'store'])       // ⬅️ BARU
            ->name('admin.absensi.store');

        Route::put('/absensi/{absensi}', [AdminAbsensiController::class, 'update'])
            ->name('admin.absensi.update');

        Route::delete('/absensi/{absensi}', [AdminAbsensiController::class, 'destroy'])
            ->name('admin.absensi.destroy');

        // =====================================================
        // LUPA ABSEN MANAGEMENT
        // =====================================================
        Route::post('/lupa', [\App\Http\Controllers\Admin\LupaAbsenController::class, 'store'])
            ->name('admin.lupa.store');

        Route::post('/lupa/{id}/approve', [AdminLupaAbsenController::class, 'approve'])
            ->name('admin.lupa.approve');

        Route::post('/lupa/{id}/reject', [AdminLupaAbsenController::class, 'reject'])
            ->name('admin.lupa.reject');

        Route::put('/lupa/{id}', [AdminLupaAbsenController::class, 'update'])
            ->name('admin.lupa.update');

        Route::delete('/lupa/{id}', [\App\Http\Controllers\Admin\LupaAbsenController::class, 'destroy'])
            ->name('admin.lupa.destroy');

        Route::post('/lupa/{id}/cancel', [AdminLupaAbsenController::class, 'cancel'])
            ->name('admin.lupa.cancel');

        // =====================================================
        // SURAT MANAGEMENT
        // =====================================================
        Route::delete('/surat/{id}', [AdminSuratController::class, 'destroy'])
            ->name('admin.surat.destroy');

        // =====================================================
        // CUTI MANAGEMENT
        // =====================================================
        Route::put('/cuti/{id}', [AdminCutiController::class, 'update'])
            ->name('admin.cuti.update');

        Route::delete('/cuti/{id}', [AdminCutiController::class, 'destroy'])
            ->name('admin.cuti.destroy');

        // =====================================================
        // LEMBUR MANAGEMENT
        // =====================================================
        Route::post('/lembur/{id}/approve', [AdminLemburController::class, 'approve'])
            ->name('admin.lembur.approve');

        Route::post('/lembur/{id}/reject', [AdminLemburController::class, 'reject'])
            ->name('admin.lembur.reject');

        Route::post('/lembur/{id}/cancel', [AdminLemburController::class, 'cancel'])
            ->name('admin.lembur.cancel');

        Route::put('/lembur/{id}', [AdminLemburController::class, 'update'])
            ->name('admin.lembur.update');

        Route::delete('/lembur/{id}', [AdminLemburController::class, 'destroy'])
            ->name('admin.lembur.destroy');

        Route::post('/lembur', [\App\Http\Controllers\Admin\LemburController::class, 'store'])
            ->name('admin.lembur.store');

        // =====================================================
        // CUTI LALU MANAGEMENT
        // =====================================================
        Route::post('/cuti-lalu', [AdminCutiLaluController::class, 'store'])
            ->name('admin.cuti-lalu.store');

        Route::put('/cuti-lalu/{id}', [AdminCutiLaluController::class, 'update'])
            ->name('admin.cuti-lalu.update');

        Route::delete('/cuti-lalu/{id}', [AdminCutiLaluController::class, 'destroy'])
            ->name('admin.cuti-lalu.destroy');

        // =====================================================
        // LIBUR MANAGEMENT
        // =====================================================
        Route::post('/libur', [AdminLiburController::class, 'store'])
            ->name('admin.libur.store');

        Route::put('/libur/{id}', [AdminLiburController::class, 'update'])
            ->name('admin.libur.update');

        Route::delete('/libur/{id}', [AdminLiburController::class, 'destroy'])
            ->name('admin.libur.destroy');

        Route::post('/libur/import-nasional', [AdminLiburController::class, 'importNasional'])
            ->name('admin.libur.import');

        // Reset Password User
        Route::post('/user/{user}/reset-password', [AdminController::class, 'userResetPassword'])
            ->name('admin.user.reset-password');
});