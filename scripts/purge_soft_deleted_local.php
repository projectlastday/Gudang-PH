<?php

use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\DetailBarangMasuk;
use App\Models\DetailPenarikan;
use App\Models\DetailPindahBarang;
use App\Models\Kategori;
use App\Models\Penarikan;
use App\Models\PindahBarang;
use App\Models\Ruangan;
use App\Models\StokOpname;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$models = [
    'kategori' => Kategori::class,
    'barang' => Barang::class,
    'barang_masuk' => BarangMasuk::class,
    'detail_barang_masuk' => DetailBarangMasuk::class,
    'barang_keluar' => Penarikan::class,
    'detail_barang_keluar' => DetailPenarikan::class,
    'pindah_barang' => PindahBarang::class,
    'detail_pindah_barang' => DetailPindahBarang::class,
    'stok_opname' => StokOpname::class,
    'ruangan' => Ruangan::class,
    'users' => User::class,
];

$before = [];
foreach ($models as $key => $class) {
    $before[$key] = $class::onlyTrashed()->count();
}

$trashedKategoriIds = Kategori::onlyTrashed()->pluck('id');
$trashedBarangIds = Barang::onlyTrashed()->pluck('id');
$trashedBarangMasukIds = BarangMasuk::onlyTrashed()->pluck('id');
$trashedPenarikanIds = Penarikan::onlyTrashed()->pluck('id');
$trashedPindahIds = PindahBarang::onlyTrashed()->pluck('id');
$trashedRuanganIds = Ruangan::onlyTrashed()->pluck('id');
$trashedUserIds = User::onlyTrashed()->pluck('id');

$cleanupCounts = [
    'ruangan_user' => 0,
    'stok_ruangan' => 0,
    'log_audit' => 0,
];

DB::transaction(function () use (
    $trashedKategoriIds,
    $trashedBarangIds,
    $trashedBarangMasukIds,
    $trashedPenarikanIds,
    $trashedPindahIds,
    $trashedRuanganIds,
    $trashedUserIds,
    &$cleanupCounts
) {
    DB::statement('SET FOREIGN_KEY_CHECKS=0');

    if ($trashedRuanganIds->isNotEmpty() || $trashedUserIds->isNotEmpty()) {
        $query = DB::table('ruangan_user');
        if ($trashedRuanganIds->isNotEmpty()) {
            $query->whereIn('ruangan_id', $trashedRuanganIds);
        }
        if ($trashedUserIds->isNotEmpty()) {
            $query->orWhereIn('user_id', $trashedUserIds);
        }
        $cleanupCounts['ruangan_user'] = $query->delete();
    }

    if ($trashedBarangIds->isNotEmpty() || $trashedRuanganIds->isNotEmpty()) {
        $query = DB::table('stok_ruangan');
        if ($trashedBarangIds->isNotEmpty()) {
            $query->whereIn('barang_id', $trashedBarangIds);
        }
        if ($trashedRuanganIds->isNotEmpty()) {
            $query->orWhereIn('ruangan_id', $trashedRuanganIds);
        }
        $cleanupCounts['stok_ruangan'] = $query->delete();
    }

    if ($trashedKategoriIds->isNotEmpty()) {
        $cleanupCounts['log_audit'] += DB::table('log_audit')->where('nama_tabel', 'kategori')->whereIn('data_id', $trashedKategoriIds)->delete();
    }
    if ($trashedBarangIds->isNotEmpty()) {
        $cleanupCounts['log_audit'] += DB::table('log_audit')->where('nama_tabel', 'barang')->whereIn('data_id', $trashedBarangIds)->delete();
        $cleanupCounts['log_audit'] += DB::table('log_audit')->where('nama_tabel', 'stok_opname')->whereIn('data_id', StokOpname::onlyTrashed()->pluck('id'))->delete();
    }
    if ($trashedBarangMasukIds->isNotEmpty()) {
        $cleanupCounts['log_audit'] += DB::table('log_audit')->where('nama_tabel', 'barang_masuk')->whereIn('data_id', $trashedBarangMasukIds)->delete();
    }
    if ($trashedPenarikanIds->isNotEmpty()) {
        $cleanupCounts['log_audit'] += DB::table('log_audit')->where('nama_tabel', 'barang_keluar')->whereIn('data_id', $trashedPenarikanIds)->delete();
    }
    if ($trashedPindahIds->isNotEmpty()) {
        $cleanupCounts['log_audit'] += DB::table('log_audit')->where('nama_tabel', 'pindah_barang')->whereIn('data_id', $trashedPindahIds)->delete();
    }
    if ($trashedRuanganIds->isNotEmpty()) {
        $cleanupCounts['log_audit'] += DB::table('log_audit')->where('nama_tabel', 'ruangan')->whereIn('data_id', $trashedRuanganIds)->delete();
    }
    if ($trashedUserIds->isNotEmpty()) {
        $cleanupCounts['log_audit'] += DB::table('log_audit')->where('nama_tabel', 'akun')->whereIn('data_id', $trashedUserIds)->delete();
    }

    DetailBarangMasuk::onlyTrashed()->forceDelete();
    DetailPenarikan::onlyTrashed()->forceDelete();
    DetailPindahBarang::onlyTrashed()->forceDelete();
    StokOpname::onlyTrashed()->forceDelete();
    BarangMasuk::onlyTrashed()->forceDelete();
    Penarikan::onlyTrashed()->forceDelete();
    PindahBarang::onlyTrashed()->forceDelete();
    Barang::onlyTrashed()->forceDelete();
    Kategori::onlyTrashed()->forceDelete();
    Ruangan::onlyTrashed()->forceDelete();
    User::onlyTrashed()->forceDelete();

    DB::statement('SET FOREIGN_KEY_CHECKS=1');
});

$after = [];
foreach ($models as $key => $class) {
    $after[$key] = $class::onlyTrashed()->count();
}

$result = [
    'before' => $before,
    'after' => $after,
    'cleanup' => $cleanupCounts,
];

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
