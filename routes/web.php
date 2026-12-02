<?php

use App\Http\Controllers\SuperadminController;
use App\Http\Controllers\SuperadminPegawaiController;
use App\Http\Controllers\SuperadminPenugasanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PengajuanController;
use App\Http\Controllers\NotifikasiController;
use Illuminate\Support\Facades\Route;
use App\Models\SubBagianSeksi;
use App\Http\Controllers\DashboardKepalaController;
use App\Http\Controllers\MigrasiDataController;
use App\Http\Controllers\SuperadminPlhController;
use App\Http\Controllers\SuperadminAturanCutiController;
use App\Http\Controllers\SuperadminPengajuanController;

Route::get('/', function () {
    return redirect()->route('login');
});

// UPDATE: Perbaikan di Route Dashboard
Route::get('/dashboard', function () {
    $parakepala = [
        'Kepala Seksi',
        'Kepala Bagian',
        'Kepala Bidang',
        'Kepala Sub-Bagian',
        'Kepala TU',
        'Kepala Kantor'
    ];


        // Superadmin punya area sendiri, terpisah dari Admin Kepegawaian.
    if (auth()->user()->hasRole('Superadmin')) {
        return redirect()->route('superadmin.dashboard');
    }

    // Jika role adalah Admin Kepegawaian, arahkan ke dashboard admin yang asli
    // (yang route-nya terdaftar di grup middleware role:Admin Kepegawaian di bawah).
    if (auth()->user()->hasRole('Admin Kepegawaian')) {
        return redirect()->route('admin.dashboard');
    }

    // Jika role adalah salah satu dari Kepala
    if (auth()->user()->hasAnyRole($parakepala)){
        // Alihkan eksekusinya ke DashboardKepalaController untuk mengambil semua data EIS
        return app(\App\Http\Controllers\DashboardKepalaController::class)->index();
    }

    // Jika bukan Kepala maupun Admin (Pegawai biasa)
    return view('pegawai.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// ROUTE PEGAWAI (Semua wajib login)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/pengajuan', [PengajuanController::class, 'index'])->name('pengajuan.index');
    Route::post('/pengajuan', [PengajuanController::class, 'store'])->name('pengajuan.store');

    Route::get('/riwayat-pengajuan', [PengajuanController::class, 'riwayat'])->name('pengajuan.riwayat');
    Route::get('/pengajuan/{id}', [PengajuanController::class, 'show'])->whereNumber('id')->name('pengajuan.show');
    Route::get('/pengajuan/detail/{id}', [PengajuanController::class, 'show'])->whereNumber('id')->name('pegawai.detail');
    Route::post('/pengajuan/{id}/batal', [PengajuanController::class, 'batal'])->whereNumber('id')->name('pengajuan.batal');
    Route::get('/pengajuan/{id}/revisi', [PengajuanController::class, 'formRevisi'])->whereNumber('id')->name('pengajuan.revisi.form');
    Route::put('/pengajuan/{id}/revisi', [PengajuanController::class, 'kirimRevisi'])->whereNumber('id')->name('pengajuan.revisi.kirim');
    Route::get('/berkas/{pengajuan}/{jenis}/{index?}', [PengajuanController::class, 'unduhBerkas'])
    ->whereNumber('pengajuan')
    ->whereIn('jenis', ['surat', 'bukti', 'ttd', 'surat-cuti'])
    ->whereNumber('index')
    ->name('berkas.unduh');
    Route::post('/pengajuan/{id}/plh', [PengajuanController::class, 'simpanPlh'])->whereNumber('id')->name('pengajuan.plh.store');

    Route::get('/notifikasi', [PengajuanController::class, 'notifikasi'])->name('notifikasi');
    Route::post('/notifikasi/{id}/read', [NotifikasiController::class, 'markAsRead'])->name('notifikasi.read');
    Route::post('/notifikasi/read-all', [NotifikasiController::class, 'markAllAsRead'])->name('notifikasi.readAll');

    // Route Informasi Cuti untuk Pegawai (URL: /informasi-cuti)
    Route::get('/informasi-cuti', [PengajuanController::class, 'informasi'])->name('pegawai.informasi');
});

// Route API bebas akses
Route::middleware('auth')->get('/api/sub-bagian/{bagian_id}', function ($bagian_id) {
    return SubBagianSeksi::where('bagian_bidang_id', $bagian_id)->get(['id', 'nama']);
});


// ROUTE ADMIN (Wajib login)
    Route::middleware(['auth', 'verified', 'role:Admin Kepegawaian'])->group(function () {
    Route::get('/admin/migrasi-data', [MigrasiDataController::class, 'index'])
        ->middleware('password.confirm')->name('admin.migrasi.index');
    Route::post('/admin/migrasi-data/rekap', [MigrasiDataController::class, 'importRekap'])
    ->middleware('password.confirm')->name('admin.migrasi.rekap');
    Route::get('/admin/dashboard', [PengajuanController::class, 'dashboardAdmin'])->name('admin.dashboard');

    Route::get('/admin/approval', [PengajuanController::class, 'indexApproval'])->name('admin.approval.index');
    Route::get('/admin/approval/{id}', [PengajuanController::class, 'showApproval'])->name('admin.approval.show');
    Route::post('/admin/approval/{id}/verifikasi', [PengajuanController::class, 'verifikasiAdmin'])->name('admin.approval.verifikasi');
    Route::post('/admin/approval/{id}/surat-cuti', [PengajuanController::class, 'unggahSuratCuti'])->whereNumber('id')->name('admin.approval.surat-cuti');

    Route::get('/admin/notifikasi', [PengajuanController::class, 'notifikasiAdmin'])->name('admin.notifikasi');

    Route::get('/admin/profile', [ProfileController::class, 'showAdmin'])->name('admin.profile.show');
    Route::get('/admin/profile/edit', [ProfileController::class, 'editAdmin'])->name('admin.profile.edit');

    Route::get('/admin/rekap', [PengajuanController::class, 'rekapAdmin'])->name('admin.rekap.index');
    Route::post('/admin/rekap/update-jatah', [PengajuanController::class, 'updateJatahMassal'])->name('admin.rekap.update-jatah');
    Route::get('/admin/rekap/export', [PengajuanController::class, 'exportRekap'])->name('admin.rekap.export');
    Route::get('/admin/rekap/tutup-tahun', [PengajuanController::class, 'previewTutupTahun'])->name('admin.rekap.tutup-tahun.preview');
    Route::post('/admin/rekap/tutup-tahun', [PengajuanController::class, 'prosesTutupTahun'])->name('admin.rekap.tutup-tahun.proses');
    Route::get('/admin/rekap/{id}', [PengajuanController::class, 'showRekap'])->whereNumber('id')->name('admin.rekap.show');
    Route::post('/admin/rekap/{id}/update-jatah', [PengajuanController::class, 'updateJatahIndividu'])->whereNumber('id')->name('admin.rekap.update-jatah-individu');
});


// ==========================================
// ROUTE SUPERADMIN (Prefix: /superadmin, Name: superadmin.)
// ==========================================
Route::middleware(['auth', 'verified', 'role:Superadmin'])->prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/dashboard', [SuperadminController::class, 'dashboard'])->name('dashboard');

    // Data pegawai: koreksi info, email, password (role tidak bisa diubah)
    Route::get('/pegawai', [SuperadminPegawaiController::class, 'index'])->name('pegawai.index');
    Route::get('/pegawai/{id}/edit', [SuperadminPegawaiController::class, 'edit'])->whereNumber('id')->name('pegawai.edit');
    Route::put('/pegawai/{id}', [SuperadminPegawaiController::class, 'update'])->whereNumber('id')->name('pegawai.update');
    Route::put('/pegawai/{id}/password', [SuperadminPegawaiController::class, 'resetPassword'])->whereNumber('id')->name('pegawai.password');
    Route::post('/pegawai/{id}/jabatan', [SuperadminPegawaiController::class, 'ubahJabatan'])
    ->whereNumber('id')->name('pegawai.jabatan');
    Route::get('/pegawai/tambah', [SuperadminPegawaiController::class, 'create'])->name('pegawai.create');
    Route::post('/pegawai', [SuperadminPegawaiController::class, 'store'])->name('pegawai.store');
    Route::get('/pegawai/import', [SuperadminPegawaiController::class, 'importForm'])->name('pegawai.import.form');
    Route::get('/pegawai/import/template', [SuperadminPegawaiController::class, 'importTemplate'])->name('pegawai.import.template');
    Route::post('/pegawai/import', [SuperadminPegawaiController::class, 'importProses'])->name('pegawai.import.proses');
    // Plh & Plt
    Route::get('/penugasan', [SuperadminPenugasanController::class, 'index'])->name('penugasan.index');
    Route::get('/penugasan/create', [SuperadminPenugasanController::class, 'create'])->name('penugasan.create');
    Route::post('/penugasan', [SuperadminPenugasanController::class, 'store'])->name('penugasan.store');
    Route::get('/penugasan/{id}/tukar', [SuperadminPenugasanController::class, 'tukarForm'])->whereNumber('id')->name('penugasan.tukar.form');
    Route::post('/penugasan/{id}/tukar', [SuperadminPenugasanController::class, 'tukar'])->whereNumber('id')->name('penugasan.tukar');
    Route::put('/penugasan/{id}/cabut', [SuperadminPenugasanController::class, 'cabut'])->whereNumber('id')->name('penugasan.cabut');
    // PLH pilihan kepala: lihat & tukar
    Route::get('/plh', [SuperadminPlhController::class, 'index'])->name('plh.index');
    Route::get('/plh/{id}/tukar', [SuperadminPlhController::class, 'tukarForm'])->whereNumber('id')->name('plh.tukar.form');
    Route::post('/plh/{id}/tukar', [SuperadminPlhController::class, 'tukar'])->whereNumber('id')->name('plh.tukar');
    // Aturan cuti (jatah dasar & batas sisa dibawa)
    Route::get('/aturan-cuti', [SuperadminAturanCutiController::class, 'index'])->name('aturan-cuti.index');
    Route::put('/aturan-cuti', [SuperadminAturanCutiController::class, 'update'])->name('aturan-cuti.update');
    //Hari libur nasional & cuti bersama
    Route::get('/hari-libur', [SuperadminHariLiburController::class, 'index'])->name('hari-libur.index');
    Route::post('/hari-libur', [SuperadminHariLiburController::class, 'store'])->name('hari-libur.store');
    Route::delete('/hari-libur/{id}', [SuperadminHariLiburController::class, 'destroy'])->whereNumber('id')->name('hari-libur.destroy');
    Route::post('/hari-libur/sinkron', [SuperadminHariLiburController::class, 'sinkron'])->middleware('throttle:3,1')->name('hari-libur.sinkron');
    //Monitoring cuti pegawai
    Route::get('/pengajuan', [SuperadminPengajuanController::class, 'index'])->name('pengajuan.index');
    Route::get('/pengajuan/{id}', [SuperadminPengajuanController::class, 'show'])->whereNumber('id')->name('pengajuan.show');
    Route::post('/pengajuan/{id}/override', [SuperadminPengajuanController::class, 'override'])->whereNumber('id')->name('pengajuan.override');
});

// ==========================================
// ROUTE KEPALA (Prefix: /kepala, Name: kepala.)
// ==========================================
Route::middleware(['auth', 'verified', 'kepala.atau.plh'])->prefix('kepala')->name('kepala.')->group(function () {    
    Route::get('/approval', [PengajuanController::class, 'indexKepala'])->name('approval.index');
    Route::get('/approval/{id}', [PengajuanController::class, 'showKepala'])->name('approval.show');
    Route::put('/approval/{id}/approve', [PengajuanController::class, 'approveKepala'])->name('approval.approve');
    Route::put('/approval/{id}/reject', [PengajuanController::class, 'tolakKepala'])->name('approval.reject');
    Route::put('/approval/{id}/revisi', [PengajuanController::class, 'revisiKepala'])->name('approval.revisi');

    // Route Informasi Cuti untuk Kepala (URL: /kepala/informasi-cuti)
    // Otomatis bernama 'kepala.informasi' karena berada di dalam group name('kepala.')
    Route::get('/informasi-cuti', [PengajuanController::class, 'informasi'])->name('informasi');
});


// ==========================================
// ROUTE PROFIL BAWAAN BREEZE
// ==========================================
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profil/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__.'/auth.php';