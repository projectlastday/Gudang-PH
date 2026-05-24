<?php

use App\Http\Controllers\AdminAkunController;
use App\Http\Controllers\AdminWebsiteSettingsController;
use App\Http\Controllers\AiChatController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\BarangMasukController;
use App\Http\Controllers\DatabaseBackupController;
use App\Http\Controllers\HalamanController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\LogEditController;
use App\Http\Controllers\LogHapusController;
use App\Http\Controllers\LogTambahController;
use App\Http\Controllers\PindahBarangController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PenarikanController;
use App\Http\Controllers\RuanganController;
use App\Http\Controllers\StokOpnameController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/login/otp/request', [AuthController::class, 'requestOtpForm'])->name('login.otp.request');
    Route::post('/login/otp', [AuthController::class, 'kirimOtpLogin'])->name('login.otp.send');
    Route::get('/login/otp', [AuthController::class, 'formOtpLogin'])->name('login.otp.form');
    Route::post('/login/otp/verify', [AuthController::class, 'verifikasiOtpLogin'])->name('login.otp.verify');
    Route::get('/auth/google', [AuthController::class, 'redirectGoogleLogin'])->name('google.login');
});

Route::get('/auth/google/callback', [AuthController::class, 'callbackGoogleLogin'])->name('google.callback');

Route::get('/', function (Request $request) {
    $user = $request->user();

    if (! $user) {
        return redirect()->route('login');
    }

    return redirect()->route($user->preferredHomeRoute());
});

Route::middleware('auth')->group(function () {
    Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/onboarding', [OnboardingController::class, 'start'])->name('onboarding.start');
    Route::post('/onboarding', [OnboardingController::class, 'kirimOtp'])->name('onboarding.submit');
    Route::get('/onboarding/verify', [OnboardingController::class, 'verifyForm'])->name('onboarding.verify');
    Route::post('/onboarding/verify', [OnboardingController::class, 'verify'])->name('onboarding.verify.submit');
    Route::post('/onboarding/resend-otp', [OnboardingController::class, 'resendOtp'])->name('onboarding.resend');
    Route::get('/onboarding/google', [OnboardingController::class, 'google'])->name('onboarding.google');
    Route::get('/onboarding/google/redirect', [AuthController::class, 'redirectGoogleConnect'])->name('onboarding.google.redirect');
    Route::get('/onboarding/google/callback', [AuthController::class, 'callbackGoogleConnect'])->name('onboarding.google.callback');
    Route::delete('/akun/google', [AuthController::class, 'putuskanGoogle'])->name('akun.google.putuskan');
    Route::post('/onboarding/google/skip', [OnboardingController::class, 'skipGoogle'])->name('onboarding.google.skip');
});

Route::middleware(['auth', 'onboarding'])->group(function () {
    Route::get('/dasbor', [HalamanController::class, 'dasbor'])->middleware('permission:dashboard.view')->name('dasbor');
    Route::get('/akun/pengaturan', [AkunController::class, 'pengaturan'])->name('akun.pengaturan');
    Route::get('/akun/edit', [AkunController::class, 'edit'])->middleware('permission:akun.manage|akun_log_modifikasi.view')->name('akun.edit');
    Route::get('/akun/edit/export/docx', [AkunController::class, 'exportDocx'])->middleware('permission:akun.manage|akun_log_modifikasi.view,export.docx')->name('akun.edit.export.docx');
    Route::get('/akun/edit/export/pdf', [AkunController::class, 'exportPdf'])->middleware(['permission:akun.manage|akun_log_modifikasi.view,export.pdf'])->name('akun.edit.export.pdf');
    Route::delete('/akun/edit/hapus-massal', [AkunController::class, 'hapusMassal'])->middleware('permission:akun_log_modifikasi.view')->name('akun.edit.hapus-massal');
    Route::put('/akun/edit', [AkunController::class, 'update'])->name('akun.update');
    // Backward compatibility for old update route
    Route::put('/akun/pengaturan', [AkunController::class, 'update'])->name('akun.pengaturan.update');

    Route::get('/kategori', [KategoriController::class, 'index'])->middleware('permission:kategori.view')->name('kategori');
    Route::get('/kategori/export/docx', [KategoriController::class, 'exportDocx'])->middleware('permission:kategori.view,export.docx')->name('kategori.export.docx');
    Route::get('/kategori/export/pdf', [KategoriController::class, 'exportPdf'])->middleware(['permission:kategori.view,export.pdf'])->name('kategori.export.pdf');
    Route::get('/kategori/tambah', [KategoriController::class, 'tambah'])->middleware('permission:kategori.manage')->name('kategori.tambah');
    Route::post('/kategori/tambah', [KategoriController::class, 'simpan'])->middleware('permission:kategori.manage')->name('kategori.simpan');
    Route::get('/kategori/detail/{id}', [KategoriController::class, 'detail'])->whereNumber('id')->middleware('permission:kategori.manage')->name('kategori.detail');
    Route::get('/kategori/edit/{id}', [KategoriController::class, 'edit'])->whereNumber('id')->middleware('permission:kategori.manage')->name('kategori.edit');
    Route::put('/kategori/edit/{id}', [KategoriController::class, 'update'])->whereNumber('id')->middleware('permission:kategori.manage')->name('kategori.update');
    Route::delete('/kategori/hapus-massal', [KategoriController::class, 'hapusMassal'])->middleware('permission:kategori.bulk_delete')->name('kategori.hapus-massal');
    Route::delete('/kategori/hapus/{id}', [KategoriController::class, 'hapus'])->whereNumber('id')->middleware('permission:kategori.manage')->name('kategori.hapus');
    Route::patch('/kategori/pulihkan/{id}', [KategoriController::class, 'pulihkan'])->whereNumber('id')->middleware('permission:kategori.manage')->name('kategori.pulihkan');

    Route::get('/barang', [BarangController::class, 'index'])->middleware('permission:barang.view')->name('barang');
    Route::get('/barang/export/docx', [BarangController::class, 'exportDocx'])->middleware('permission:barang.view,export.docx')->name('barang.export.docx');
    Route::get('/barang/export/pdf', [BarangController::class, 'exportPdf'])->middleware(['permission:barang.view,export.pdf'])->name('barang.export.pdf');
    Route::get('/barang/tambah', [BarangController::class, 'tambah'])->middleware('permission:barang.manage')->name('barang.tambah');
    Route::post('/barang/tambah', [BarangController::class, 'simpan'])->middleware('permission:barang.manage')->name('barang.simpan');
    Route::get('/barang/edit/{id}', [BarangController::class, 'edit'])->whereNumber('id')->middleware('permission:barang.manage')->name('barang.edit');
    Route::put('/barang/edit/{id}', [BarangController::class, 'update'])->whereNumber('id')->middleware('permission:barang.manage')->name('barang.update');
    Route::delete('/barang/hapus-massal', [BarangController::class, 'hapusMassal'])->middleware('permission:barang.bulk_delete')->name('barang.hapus-massal');
    Route::delete('/barang/hapus/{id}', [BarangController::class, 'hapus'])->whereNumber('id')->middleware('permission:barang.manage')->name('barang.hapus');
    Route::patch('/barang/pulihkan/{id}', [BarangController::class, 'pulihkan'])->whereNumber('id')->middleware('permission:barang.manage')->name('barang.pulihkan');

    Route::get('/barang-masuk', [BarangMasukController::class, 'index'])->middleware('permission:barang_masuk.view_own|barang_masuk.view')->name('barang-masuk');
    Route::post('/barang-masuk/tambah', [BarangMasukController::class, 'simpan'])->middleware('permission:barang_masuk.request')->name('barang-masuk.simpan');
    Route::get('/barang-masuk/export/docx', [BarangMasukController::class, 'exportDocx'])->middleware('permission:barang_masuk.view_own|barang_masuk.view,export.docx')->name('barang-masuk.export.docx');
    Route::get('/barang-masuk/export/pdf', [BarangMasukController::class, 'exportPdf'])->middleware(['permission:barang_masuk.view_own|barang_masuk.view,export.pdf'])->name('barang-masuk.export.pdf');
    Route::get('/barang-masuk/{id}/export/docx', [BarangMasukController::class, 'exportDetailDocx'])->whereNumber('id')->middleware('permission:barang_masuk.view,export.docx')->name('barang-masuk.detail.export.docx');
    Route::get('/barang-masuk/{id}/export/pdf', [BarangMasukController::class, 'exportDetailPdf'])->whereNumber('id')->middleware(['permission:barang_masuk.view,export.pdf'])->name('barang-masuk.detail.export.pdf');
    Route::get('/barang-masuk/edit/{id}', [BarangMasukController::class, 'edit'])->whereNumber('id')->middleware('permission:barang_masuk.manage')->name('barang-masuk.edit');
    Route::put('/barang-masuk/edit/{id}', [BarangMasukController::class, 'update'])->whereNumber('id')->middleware('permission:barang_masuk.manage')->name('barang-masuk.update');
    Route::delete('/barang-masuk/hapus-massal', [BarangMasukController::class, 'hapusMassal'])->middleware('permission:barang_masuk.bulk_delete')->name('barang-masuk.hapus-massal');
    Route::delete('/barang-masuk/hapus/{id}', [BarangMasukController::class, 'hapus'])->whereNumber('id')->middleware('permission:barang_masuk.manage')->name('barang-masuk.hapus');
    Route::patch('/barang-masuk/setujui/{id}', [BarangMasukController::class, 'setujui'])->whereNumber('id')->middleware('permission:barang_masuk.review')->name('barang-masuk.setujui');
    Route::patch('/barang-masuk/tolak/{id}', [BarangMasukController::class, 'tolak'])->whereNumber('id')->middleware('permission:barang_masuk.review')->name('barang-masuk.tolak');

    Route::get('/ruangan', [RuanganController::class, 'index'])->middleware('permission:ruangan.view_own|ruangan.manage')->name('ruangan');
    Route::get('/ruangan/tambah', [RuanganController::class, 'tambah'])->middleware('permission:ruangan.manage')->name('ruangan.tambah');
    Route::post('/ruangan/tambah', [RuanganController::class, 'simpan'])->middleware('permission:ruangan.manage')->name('ruangan.simpan');
    Route::put('/ruangan/{id}', [RuanganController::class, 'update'])->whereNumber('id')->middleware('permission:ruangan.manage')->name('ruangan.update');
    Route::delete('/ruangan/hapus-massal', [RuanganController::class, 'hapusMassal'])->middleware('permission:ruangan.bulk_delete')->name('ruangan.hapus-massal');
    Route::delete('/ruangan/{id}', [RuanganController::class, 'hapus'])->whereNumber('id')->middleware('permission:ruangan.manage')->name('ruangan.hapus');
    Route::get('/ruangan/export/docx', [RuanganController::class, 'exportDocx'])->middleware('permission:ruangan.manage,export.docx')->name('ruangan.export.docx');
    Route::get('/ruangan/export/pdf', [RuanganController::class, 'exportPdf'])->middleware(['permission:ruangan.manage,export.pdf'])->name('ruangan.export.pdf');
    Route::get('/ruangan/{id}/stok/export/docx', [RuanganController::class, 'exportDetailStokDocx'])->whereNumber('id')->middleware('permission:ruangan.manage,export.docx')->name('ruangan.detail.stok.export.docx');
    Route::get('/ruangan/{id}/stok/export/pdf', [RuanganController::class, 'exportDetailStokPdf'])->whereNumber('id')->middleware(['permission:ruangan.manage,export.pdf'])->name('ruangan.detail.stok.export.pdf');
    Route::get('/ruangan/{id}/riwayat/export/docx', [RuanganController::class, 'exportDetailRiwayatDocx'])->whereNumber('id')->middleware('permission:ruangan.manage,export.docx')->name('ruangan.detail.riwayat.export.docx');
    Route::get('/ruangan/{id}/riwayat/export/pdf', [RuanganController::class, 'exportDetailRiwayatPdf'])->whereNumber('id')->middleware(['permission:ruangan.manage,export.pdf'])->name('ruangan.detail.riwayat.export.pdf');

    Route::get('/pindah-barang', [PindahBarangController::class, 'index'])->middleware('permission:pindah_barang.view_own|pindah_barang.view')->name('pindah-barang');
    Route::get('/pindah-barang/tambah', [PindahBarangController::class, 'tambah'])->middleware('permission:pindah_barang.request')->name('pindah-barang.tambah');
    Route::post('/pindah-barang/tambah', [PindahBarangController::class, 'simpan'])->middleware('permission:pindah_barang.request')->name('pindah-barang.simpan');
    Route::patch('/pindah-barang/{id}', [PindahBarangController::class, 'update'])->whereNumber('id')->middleware('permission:pindah_barang.manage')->name('pindah-barang.update');
    Route::patch('/pindah-barang/setujui/{id}', [PindahBarangController::class, 'setujui'])->whereNumber('id')->middleware('permission:pindah_barang.review')->name('pindah-barang.setujui');
    Route::patch('/pindah-barang/tolak/{id}', [PindahBarangController::class, 'tolak'])->whereNumber('id')->middleware('permission:pindah_barang.review')->name('pindah-barang.tolak');
    Route::delete('/pindah-barang/hapus/{id}', [PindahBarangController::class, 'hapus'])->whereNumber('id')->middleware('permission:pindah_barang.manage')->name('pindah-barang.hapus');
    Route::delete('/pindah-barang/hapus-massal', [PindahBarangController::class, 'hapusMassal'])->middleware('permission:pindah_barang.bulk_delete')->name('pindah-barang.hapus-massal');
    Route::get('/pindah-barang/export/docx', [PindahBarangController::class, 'exportDocx'])->middleware('permission:pindah_barang.view,export.docx')->name('pindah-barang.export.docx');
    Route::get('/pindah-barang/export/pdf', [PindahBarangController::class, 'exportPdf'])->middleware(['permission:pindah_barang.view,export.pdf'])->name('pindah-barang.export.pdf');
    Route::get('/pindah-barang/{id}/export/docx', [PindahBarangController::class, 'exportDetailDocx'])->whereNumber('id')->middleware('permission:pindah_barang.view,export.docx')->name('pindah-barang.detail.export.docx');
    Route::get('/pindah-barang/{id}/export/pdf', [PindahBarangController::class, 'exportDetailPdf'])->whereNumber('id')->middleware(['permission:pindah_barang.view,export.pdf'])->name('pindah-barang.detail.export.pdf');

    // Backward compatibility redirect
    Route::redirect('/mutasi-ruangan', '/pindah-barang');
    Route::redirect('/mutasi-ruangan/tambah', '/pindah-barang/tambah');

    Route::get('/barang-keluar', [PenarikanController::class, 'index'])->middleware('permission:barang_keluar.view_own|barang_keluar.view')->name('barang-keluar');
    Route::post('/barang-keluar/tambah', [PenarikanController::class, 'simpan'])->middleware('permission:barang_keluar.request')->name('barang-keluar.simpan');
    Route::get('/barang-keluar/export/docx', [PenarikanController::class, 'exportDocx'])->middleware('permission:barang_keluar.view_own|barang_keluar.view,export.docx')->name('barang-keluar.export.docx');
    Route::get('/barang-keluar/export/pdf', [PenarikanController::class, 'exportPdf'])->middleware(['permission:barang_keluar.view_own|barang_keluar.view,export.pdf'])->name('barang-keluar.export.pdf');
    Route::get('/barang-keluar/{id}/export/docx', [PenarikanController::class, 'exportDetailDocx'])->whereNumber('id')->middleware('permission:barang_keluar.view_own|barang_keluar.view,export.docx')->name('barang-keluar.detail.export.docx');
    Route::get('/barang-keluar/{id}/export/pdf', [PenarikanController::class, 'exportDetailPdf'])->whereNumber('id')->middleware(['permission:barang_keluar.view_own|barang_keluar.view,export.pdf'])->name('barang-keluar.detail.export.pdf');
    Route::get('/barang-keluar/edit/{id}', [PenarikanController::class, 'edit'])->whereNumber('id')->middleware('permission:barang_keluar.manage')->name('barang-keluar.edit');
    Route::put('/barang-keluar/edit/{id}', [PenarikanController::class, 'update'])->whereNumber('id')->middleware('permission:barang_keluar.manage')->name('barang-keluar.update');
    Route::delete('/barang-keluar/hapus-massal', [PenarikanController::class, 'hapusMassal'])->middleware('permission:barang_keluar.bulk_delete')->name('barang-keluar.hapus-massal');
    Route::delete('/barang-keluar/hapus/{id}', [PenarikanController::class, 'hapus'])->whereNumber('id')->middleware('permission:barang_keluar.manage')->name('barang-keluar.hapus');
    Route::get('/barang-keluar/permintaan', function () {
        return redirect()->route('barang-keluar', ['status' => ['pending']]);
    })->name('barang-keluar.permintaan');
    Route::patch('/barang-keluar/setujui/{id}', [PenarikanController::class, 'setujui'])->whereNumber('id')->middleware('permission:barang_keluar.review')->name('barang-keluar.setujui');
    Route::patch('/barang-keluar/tolak/{id}', [PenarikanController::class, 'tolak'])->whereNumber('id')->middleware('permission:barang_keluar.review')->name('barang-keluar.tolak');

    Route::redirect('/penarikan', '/barang-keluar');
    Route::redirect('/penarikan/tambah', '/barang-keluar/tambah');

    Route::get('/stok-opname', [StokOpnameController::class, 'index'])->middleware('permission:stok_opname.view')->name('stok-opname');
    Route::get('/stok-opname/export/docx', [StokOpnameController::class, 'exportDocx'])->middleware('permission:stok_opname.view,export.docx')->name('stok-opname.export.docx');
    Route::get('/stok-opname/export/pdf', [StokOpnameController::class, 'exportPdf'])->middleware(['permission:stok_opname.view,export.pdf'])->name('stok-opname.export.pdf');
    Route::get('/stok-opname/tambah', [StokOpnameController::class, 'tambah'])->middleware('permission:stok_opname.manage')->name('stok-opname.tambah');
    Route::post('/stok-opname/tambah', [StokOpnameController::class, 'simpan'])->middleware('permission:stok_opname.manage')->name('stok-opname.simpan');
    Route::get('/stok-opname/edit/{id}', [StokOpnameController::class, 'edit'])->whereNumber('id')->middleware('permission:stok_opname.manage')->name('stok-opname.edit');
    Route::put('/stok-opname/edit/{id}', [StokOpnameController::class, 'update'])->whereNumber('id')->middleware('permission:stok_opname.manage')->name('stok-opname.update');
    Route::delete('/stok-opname/hapus-massal', [StokOpnameController::class, 'hapusMassal'])->middleware('permission:stok_opname.bulk_delete')->name('stok-opname.hapus-massal');
    Route::delete('/stok-opname/hapus/{id}', [StokOpnameController::class, 'hapus'])->whereNumber('id')->middleware('permission:stok_opname.manage')->name('stok-opname.hapus');

    Route::get('/ai-chat', fn () => abort(404));
    Route::post('/ai-chat', [AiChatController::class, 'kirim'])->middleware(['permission:ai_chat.use', 'feature:ai_chat_enabled'])->name('ai-chat.kirim');

    Route::get('/log-tambah', [LogTambahController::class, 'index'])->middleware('permission:log_tambah.view')->name('log-tambah');
    Route::get('/log-tambah/export/docx', [LogTambahController::class, 'exportDocx'])->middleware('permission:log_tambah.view,export.docx')->name('log-tambah.export.docx');
    Route::get('/log-tambah/export/pdf', [LogTambahController::class, 'exportPdf'])->middleware(['permission:log_tambah.view,export.pdf'])->name('log-tambah.export.pdf');
    Route::delete('/log-tambah/hapus-massal', [LogTambahController::class, 'hapusMassal'])->middleware('permission:log_tambah.manage')->name('log-tambah.hapus-massal');
    Route::get('/log-edit', [LogEditController::class, 'index'])->middleware('permission:log_edit.view')->name('log-edit');
    Route::get('/log-edit/export/docx', [LogEditController::class, 'exportDocx'])->middleware('permission:log_edit.view,export.docx')->name('log-edit.export.docx');
    Route::get('/log-edit/export/pdf', [LogEditController::class, 'exportPdf'])->middleware(['permission:log_edit.view,export.pdf'])->name('log-edit.export.pdf');
    Route::delete('/log-edit/hapus-massal', [LogEditController::class, 'hapusMassal'])->middleware('permission:log_edit.manage')->name('log-edit.hapus-massal');
    Route::get('/log-hapus', [LogHapusController::class, 'index'])->middleware('permission:log_hapus.view')->name('log-hapus');
    Route::get('/log-hapus/export/docx', [LogHapusController::class, 'exportDocx'])->middleware('permission:log_hapus.view,export.docx')->name('log-hapus.export.docx');
    Route::get('/log-hapus/export/pdf', [LogHapusController::class, 'exportPdf'])->middleware(['permission:log_hapus.view,export.pdf'])->name('log-hapus.export.pdf');
    Route::delete('/log-hapus/hapus-log-massal', [LogHapusController::class, 'hapusLogMassal'])->middleware('permission:log_hapus.manage')->name('log-hapus.hapus-log-massal');
    Route::patch('/log-hapus/pulihkan-semua', [LogHapusController::class, 'pulihkanSemua'])->middleware('permission:log_hapus.manage')->name('log-hapus.pulihkan-semua');
    Route::patch('/log-hapus/pulihkan-massal', [LogHapusController::class, 'pulihkanMassal'])->middleware('permission:log_hapus.manage')->name('log-hapus.pulihkan-massal');
    Route::patch('/log-hapus/pulihkan/kategori/{id}', [LogHapusController::class, 'pulihkanKategori'])->whereNumber('id')->middleware('permission:log_hapus.manage')->name('log-hapus.pulihkan-kategori');
    Route::patch('/log-hapus/pulihkan/ruangan/{id}', [LogHapusController::class, 'pulihkanRuangan'])->whereNumber('id')->middleware('permission:log_hapus.manage')->name('log-hapus.pulihkan-ruangan');
    Route::patch('/log-hapus/pulihkan/barang/{id}', [LogHapusController::class, 'pulihkanBarang'])->whereNumber('id')->middleware('permission:log_hapus.manage')->name('log-hapus.pulihkan-barang');
    Route::patch('/log-hapus/pulihkan/barang-masuk/{id}', [LogHapusController::class, 'pulihkanBarangMasuk'])->whereNumber('id')->middleware('permission:log_hapus.manage')->name('log-hapus.pulihkan-barang-masuk');
    Route::patch('/log-hapus/pulihkan/barang-keluar/{id}', [LogHapusController::class, 'pulihkanPenarikan'])->whereNumber('id')->middleware('permission:log_hapus.manage')->name('log-hapus.pulihkan-penarikan');
    Route::patch('/log-hapus/pulihkan/stok-opname/{id}', [LogHapusController::class, 'pulihkanStokOpname'])->whereNumber('id')->middleware('permission:log_hapus.manage')->name('log-hapus.pulihkan-stok-opname');
    Route::patch('/log-hapus/pulihkan/pindah-barang/{id}', [LogHapusController::class, 'pulihkanPindahBarang'])->whereNumber('id')->middleware('permission:log_hapus.manage')->name('log-hapus.pulihkan-pindah-barang');
    Route::delete('/log-hapus/hapus/kategori/{id}', [LogHapusController::class, 'hapusKategori'])->whereNumber('id')->middleware('permission:log_hapus.manage')->name('log-hapus.hapus-kategori');
    Route::delete('/log-hapus/hapus/ruangan/{id}', [LogHapusController::class, 'hapusRuangan'])->whereNumber('id')->middleware('permission:log_hapus.manage')->name('log-hapus.hapus-ruangan');
    Route::delete('/log-hapus/hapus/barang/{id}', [LogHapusController::class, 'hapusBarang'])->whereNumber('id')->middleware('permission:log_hapus.manage')->name('log-hapus.hapus-barang');
    Route::delete('/log-hapus/hapus/barang-masuk/{id}', [LogHapusController::class, 'hapusBarangMasuk'])->whereNumber('id')->middleware('permission:log_hapus.manage')->name('log-hapus.hapus-barang-masuk');
    Route::delete('/log-hapus/hapus/barang-keluar/{id}', [LogHapusController::class, 'hapusPenarikan'])->whereNumber('id')->middleware('permission:log_hapus.manage')->name('log-hapus.hapus-penarikan');
    Route::delete('/log-hapus/hapus/stok-opname/{id}', [LogHapusController::class, 'hapusStokOpname'])->whereNumber('id')->middleware('permission:log_hapus.manage')->name('log-hapus.hapus-stok-opname');
    Route::delete('/log-hapus/hapus/pindah-barang/{id}', [LogHapusController::class, 'hapusPindahBarang'])->whereNumber('id')->middleware('permission:log_hapus.manage')->name('log-hapus.hapus-pindah-barang');

    Route::get('/database/backup', [DatabaseBackupController::class, 'download'])->middleware('permission:system_settings.manage')->name('admin.database.backup');
    Route::get('/website/pengaturan', [AdminWebsiteSettingsController::class, 'index'])->middleware('permission:system_settings.manage')->name('admin.website-settings');
    Route::post('/website/pengaturan/import/preview', [AdminWebsiteSettingsController::class, 'importPreview'])->middleware('permission:system_settings.manage,data_import.docx')->name('admin.website-settings.import.preview');
    Route::post('/website/pengaturan/import/confirm', [AdminWebsiteSettingsController::class, 'importConfirm'])->middleware('permission:system_settings.manage,data_import.docx')->name('admin.website-settings.import.confirm');
    Route::get('/website/pengaturan/export/docx', [AdminWebsiteSettingsController::class, 'exportDocx'])->middleware('permission:system_settings.manage,export.docx')->name('admin.website-settings.export.docx');
    Route::get('/website/pengaturan/export/pdf', [AdminWebsiteSettingsController::class, 'exportPdf'])->middleware(['permission:system_settings.manage,export.pdf'])->name('admin.website-settings.export.pdf');
    Route::post('/website/pengaturan/logo', [AdminWebsiteSettingsController::class, 'updateLogo'])->middleware('permission:system_settings.manage')->name('admin.website-settings.logo.update');
    Route::post('/website/pengaturan/identitas', [AdminWebsiteSettingsController::class, 'updateIdentity'])->middleware('permission:system_settings.manage')->name('admin.website-settings.identity.update');
    Route::post('/website/pengaturan/fitur', [AdminWebsiteSettingsController::class, 'updateFeatures'])->middleware('permission:system_settings.manage')->name('admin.website-settings.features.update');
    Route::post('/website/pengaturan/hak-akses', [AdminWebsiteSettingsController::class, 'updatePermissions'])->middleware('permission:system_settings.manage')->name('admin.website-settings.permissions.update');
    Route::post('/website/pengaturan/role', [AdminWebsiteSettingsController::class, 'createRole'])->middleware('permission:system_settings.manage')->name('admin.website-settings.roles.create');
    Route::put('/website/pengaturan/role/{id}', [AdminWebsiteSettingsController::class, 'updateRole'])->whereNumber('id')->middleware('permission:system_settings.manage')->name('admin.website-settings.roles.update');
    Route::delete('/website/pengaturan/role/{id}', [AdminWebsiteSettingsController::class, 'deleteRole'])->whereNumber('id')->middleware('permission:system_settings.manage')->name('admin.website-settings.roles.delete');

    Route::get('/akun', [AdminAkunController::class, 'index'])->middleware('permission:akun.manage')->name('admin.akun.index');
    Route::get('/akun/export/docx', [AdminAkunController::class, 'exportDocx'])->middleware('permission:akun.manage,export.docx')->name('admin.akun.export.docx');
    Route::get('/akun/export/pdf', [AdminAkunController::class, 'exportPdf'])->middleware(['permission:akun.manage,export.pdf'])->name('admin.akun.export.pdf');
    Route::get('/akun/tambah', [AdminAkunController::class, 'tambah'])->middleware('permission:akun.manage')->name('admin.akun.tambah');
    Route::post('/akun/tambah', [AdminAkunController::class, 'simpan'])->middleware('permission:akun.manage')->name('admin.akun.simpan');
    Route::delete('/akun/hapus-massal', [AdminAkunController::class, 'hapusMassal'])->middleware('permission:akun.manage')->name('admin.akun.hapus-massal');
    Route::get('/akun/log-reset', [AdminAkunController::class, 'logReset'])->middleware('permission:akun.manage')->name('admin.akun.log-reset');
    Route::get('/akun/log-reset/export/docx', [AdminAkunController::class, 'exportLogResetDocx'])->middleware('permission:akun.manage,export.docx')->name('admin.akun.log-reset.export.docx');
    Route::get('/akun/log-reset/export/pdf', [AdminAkunController::class, 'exportLogResetPdf'])->middleware(['permission:akun.manage,export.pdf'])->name('admin.akun.log-reset.export.pdf');
    Route::delete('/akun/log-reset/hapus-massal', [AdminAkunController::class, 'hapusLogResetMassal'])->middleware('permission:akun.manage,akun_log_reset.manage')->name('admin.akun.log-reset.hapus-massal');
    Route::get('/akun/log-hapus', [AdminAkunController::class, 'logHapus'])->middleware('permission:akun.manage')->name('admin.akun.log-hapus');
    Route::get('/akun/log-hapus/export/docx', [AdminAkunController::class, 'exportLogHapusDocx'])->middleware('permission:akun.manage,export.docx')->name('admin.akun.log-hapus.export.docx');
    Route::get('/akun/log-hapus/export/pdf', [AdminAkunController::class, 'exportLogHapusPdf'])->middleware(['permission:akun.manage,export.pdf'])->name('admin.akun.log-hapus.export.pdf');
    Route::delete('/akun/log-hapus/hapus-massal', [AdminAkunController::class, 'hapusLogHapusMassal'])->middleware('permission:akun.manage,akun_log_hapus.manage')->name('admin.akun.log-hapus.hapus-massal');
    Route::patch('/akun/log-hapus/pulihkan-semua', [AdminAkunController::class, 'pulihkanSemua'])->middleware('permission:akun.manage,akun_log_hapus.manage')->name('admin.akun.log-hapus.pulihkan-semua');
    Route::patch('/akun/log-hapus/pulihkan-massal', [AdminAkunController::class, 'pulihkanMassal'])->middleware('permission:akun.manage,akun_log_hapus.manage')->name('admin.akun.log-hapus.pulihkan-massal');
    Route::get('/akun/{id}', [AdminAkunController::class, 'detail'])->whereNumber('id')->middleware('permission:akun.manage')->name('admin.akun.detail');
    Route::patch('/akun/{id}/role', [AdminAkunController::class, 'updateRole'])->whereNumber('id')->middleware('permission:akun.manage')->name('admin.akun.role.update');
    Route::patch('/akun/{id}/ruangan', [AdminAkunController::class, 'updateRuangan'])->whereNumber('id')->middleware('permission:akun.manage')->name('admin.akun.ruangan.update');
    Route::patch('/akun/{id}/reset', [AdminAkunController::class, 'reset'])->whereNumber('id')->middleware('permission:akun.manage')->name('admin.akun.reset');
    Route::patch('/akun/{id}/pulihkan', [AdminAkunController::class, 'pulihkan'])->whereNumber('id')->middleware('permission:akun.manage')->name('admin.akun.pulihkan');
    Route::delete('/akun/{id}/hapus-permanen', [AdminAkunController::class, 'hapusPermanen'])->whereNumber('id')->middleware('permission:akun.manage')->name('admin.akun.hapus-permanen');
    Route::delete('/akun/{id}', [AdminAkunController::class, 'hapus'])->whereNumber('id')->middleware('permission:akun.manage')->name('admin.akun.hapus');
});
