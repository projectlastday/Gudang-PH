<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

$now = Carbon::now(config('app.timezone'));
$keepUserIds = [1, 2, 3, 19];

DB::statement('SET FOREIGN_KEY_CHECKS=0');

foreach ([
    'detail_pindah_barang',
    'pindah_barang',
    'detail_penarikan',
    'penarikan',
    'detail_barang_masuk',
    'barang_masuk',
    'stok_opname',
    'stok_ruangan',
    'ruangan_user',
    'audit_log',
    'barang',
    'kategori',
    'ruangan',
    'sessions',
    'password_reset_tokens',
    'cache',
    'cache_locks',
    'jobs',
    'job_batches',
    'failed_jobs',
] as $table) {
    DB::table($table)->truncate();
}

DB::table('users')->whereNotIn('id', $keepUserIds)->delete();
DB::table('users')->whereIn('id', $keepUserIds)->update([
    'ruangan_id' => null,
    'deleted_at' => null,
    'otp_code' => null,
    'otp_email' => null,
    'otp_expires_at' => null,
]);

$kategoriRows = [
    ['nama_kategori' => 'Elektronik'],
    ['nama_kategori' => 'ATK'],
    ['nama_kategori' => 'Kebersihan'],
    ['nama_kategori' => 'Olahraga'],
    ['nama_kategori' => 'Meubel'],
    ['nama_kategori' => 'Laboratorium'],
];
foreach ($kategoriRows as &$row) {
    $row['created_at'] = $now;
    $row['updated_at'] = $now;
}
DB::table('kategori')->insert($kategoriRows);
$kategori = DB::table('kategori')->pluck('id', 'nama_kategori');

$barangRows = [
    ['kategori_id' => $kategori['Elektronik'], 'nama_barang' => 'Proyektor Epson', 'stok_baik' => 8, 'stok_kurang_baik' => 1, 'stok_rusak' => 0, 'stok_minimum_baik' => 2],
    ['kategori_id' => $kategori['Elektronik'], 'nama_barang' => 'Speaker Aktif', 'stok_baik' => 6, 'stok_kurang_baik' => 1, 'stok_rusak' => 0, 'stok_minimum_baik' => 2],
    ['kategori_id' => $kategori['Elektronik'], 'nama_barang' => 'Laptop Inventaris', 'stok_baik' => 10, 'stok_kurang_baik' => 2, 'stok_rusak' => 1, 'stok_minimum_baik' => 3],
    ['kategori_id' => $kategori['ATK'], 'nama_barang' => 'Kertas A4', 'stok_baik' => 120, 'stok_kurang_baik' => 0, 'stok_rusak' => 0, 'stok_minimum_baik' => 20],
    ['kategori_id' => $kategori['ATK'], 'nama_barang' => 'Pulpen Biru', 'stok_baik' => 80, 'stok_kurang_baik' => 0, 'stok_rusak' => 0, 'stok_minimum_baik' => 15],
    ['kategori_id' => $kategori['Kebersihan'], 'nama_barang' => 'Sapu Lantai', 'stok_baik' => 14, 'stok_kurang_baik' => 1, 'stok_rusak' => 0, 'stok_minimum_baik' => 3],
    ['kategori_id' => $kategori['Olahraga'], 'nama_barang' => 'Bola Basket', 'stok_baik' => 9, 'stok_kurang_baik' => 1, 'stok_rusak' => 0, 'stok_minimum_baik' => 2],
    ['kategori_id' => $kategori['Meubel'], 'nama_barang' => 'Kursi Lipat', 'stok_baik' => 24, 'stok_kurang_baik' => 3, 'stok_rusak' => 1, 'stok_minimum_baik' => 5],
    ['kategori_id' => $kategori['Laboratorium'], 'nama_barang' => 'Mikroskop', 'stok_baik' => 5, 'stok_kurang_baik' => 1, 'stok_rusak' => 0, 'stok_minimum_baik' => 1],
    ['kategori_id' => $kategori['Laboratorium'], 'nama_barang' => 'Tabung Reaksi', 'stok_baik' => 50, 'stok_kurang_baik' => 0, 'stok_rusak' => 0, 'stok_minimum_baik' => 10],
];
foreach ($barangRows as &$row) {
    $row['created_at'] = $now;
    $row['updated_at'] = $now;
}
DB::table('barang')->insert($barangRows);
$barang = DB::table('barang')->pluck('id', 'nama_barang');

$ruanganRows = [
    ['nama_ruangan' => 'Gudang Pusat', 'tipe_ruangan' => 'utama', 'pic_user_id' => 2],
    ['nama_ruangan' => 'Lab Komputer 1', 'tipe_ruangan' => 'laboratorium', 'pic_user_id' => 19],
    ['nama_ruangan' => 'Kelas XI IPA 1', 'tipe_ruangan' => 'kelas', 'pic_user_id' => 3],
    ['nama_ruangan' => 'Ruang Multimedia', 'tipe_ruangan' => 'pendukung', 'pic_user_id' => 19],
    ['nama_ruangan' => 'UKS', 'tipe_ruangan' => 'pendukung', 'pic_user_id' => 2],
];
foreach ($ruanganRows as &$row) {
    $row['created_at'] = $now;
    $row['updated_at'] = $now;
}
DB::table('ruangan')->insert($ruanganRows);
$ruangan = DB::table('ruangan')->pluck('id', 'nama_ruangan');

DB::table('users')->where('id', 2)->update(['ruangan_id' => $ruangan['Gudang Pusat']]);
DB::table('users')->where('id', 3)->update(['ruangan_id' => $ruangan['Kelas XI IPA 1']]);
DB::table('users')->where('id', 19)->update(['ruangan_id' => $ruangan['Lab Komputer 1']]);

DB::table('ruangan_user')->insert([
    ['user_id' => 2, 'ruangan_id' => $ruangan['Gudang Pusat'], 'is_primary' => 1, 'is_pic' => 1, 'created_at' => $now, 'updated_at' => $now],
    ['user_id' => 2, 'ruangan_id' => $ruangan['UKS'], 'is_primary' => 0, 'is_pic' => 0, 'created_at' => $now, 'updated_at' => $now],
    ['user_id' => 3, 'ruangan_id' => $ruangan['Kelas XI IPA 1'], 'is_primary' => 1, 'is_pic' => 1, 'created_at' => $now, 'updated_at' => $now],
    ['user_id' => 3, 'ruangan_id' => $ruangan['Ruang Multimedia'], 'is_primary' => 0, 'is_pic' => 0, 'created_at' => $now, 'updated_at' => $now],
    ['user_id' => 19, 'ruangan_id' => $ruangan['Lab Komputer 1'], 'is_primary' => 1, 'is_pic' => 1, 'created_at' => $now, 'updated_at' => $now],
    ['user_id' => 19, 'ruangan_id' => $ruangan['Ruang Multimedia'], 'is_primary' => 0, 'is_pic' => 0, 'created_at' => $now, 'updated_at' => $now],
]);

$stokRuanganRows = [
    ['ruangan_id' => $ruangan['Gudang Pusat'], 'barang_id' => $barang['Kertas A4'], 'stok_baik' => 40, 'stok_kurang_baik' => 0, 'stok_rusak' => 0],
    ['ruangan_id' => $ruangan['Gudang Pusat'], 'barang_id' => $barang['Pulpen Biru'], 'stok_baik' => 30, 'stok_kurang_baik' => 0, 'stok_rusak' => 0],
    ['ruangan_id' => $ruangan['Lab Komputer 1'], 'barang_id' => $barang['Laptop Inventaris'], 'stok_baik' => 6, 'stok_kurang_baik' => 1, 'stok_rusak' => 0],
    ['ruangan_id' => $ruangan['Lab Komputer 1'], 'barang_id' => $barang['Proyektor Epson'], 'stok_baik' => 2, 'stok_kurang_baik' => 0, 'stok_rusak' => 0],
    ['ruangan_id' => $ruangan['Kelas XI IPA 1'], 'barang_id' => $barang['Kursi Lipat'], 'stok_baik' => 10, 'stok_kurang_baik' => 1, 'stok_rusak' => 0],
    ['ruangan_id' => $ruangan['Kelas XI IPA 1'], 'barang_id' => $barang['Bola Basket'], 'stok_baik' => 3, 'stok_kurang_baik' => 0, 'stok_rusak' => 0],
    ['ruangan_id' => $ruangan['Ruang Multimedia'], 'barang_id' => $barang['Speaker Aktif'], 'stok_baik' => 3, 'stok_kurang_baik' => 0, 'stok_rusak' => 0],
    ['ruangan_id' => $ruangan['Ruang Multimedia'], 'barang_id' => $barang['Proyektor Epson'], 'stok_baik' => 1, 'stok_kurang_baik' => 0, 'stok_rusak' => 0],
    ['ruangan_id' => $ruangan['UKS'], 'barang_id' => $barang['Sapu Lantai'], 'stok_baik' => 4, 'stok_kurang_baik' => 0, 'stok_rusak' => 0],
];
foreach ($stokRuanganRows as &$row) {
    $row['created_at'] = $now;
    $row['updated_at'] = $now;
}
DB::table('stok_ruangan')->insert($stokRuanganRows);

$barangMasukRows = [
    ['tanggal_masuk' => $now->copy()->subDays(12), 'sumber_toko' => 'CV Cemerlang', 'dana_keluar' => 4500000, 'catatan' => 'Pembelian awal semester', 'status' => 'approved', 'reviewed_by' => 1, 'reviewed_at' => $now->copy()->subDays(12)->addHour()],
    ['tanggal_masuk' => $now->copy()->subDays(8), 'sumber_toko' => 'PT Edukasi', 'dana_keluar' => 2100000, 'catatan' => 'Tambahan alat multimedia', 'status' => 'approved', 'reviewed_by' => 19, 'reviewed_at' => $now->copy()->subDays(8)->addHour()],
    ['tanggal_masuk' => $now->copy()->subDays(3), 'sumber_toko' => 'Toko Serba Ada', 'dana_keluar' => 350000, 'catatan' => 'ATK bulanan', 'status' => 'pending', 'reviewed_by' => null, 'reviewed_at' => null],
];
foreach ($barangMasukRows as &$row) {
    $row['created_at'] = $row['tanggal_masuk'];
    $row['updated_at'] = $row['tanggal_masuk'];
}
DB::table('barang_masuk')->insert($barangMasukRows);
$barangMasukIds = DB::table('barang_masuk')->orderBy('id')->pluck('id')->all();
DB::table('detail_barang_masuk')->insert([
    ['barang_masuk_id' => $barangMasukIds[0], 'barang_id' => $barang['Proyektor Epson'], 'qty_baik' => 2, 'qty_kurang_baik' => 0, 'qty_rusak' => 0, 'created_at' => $now, 'updated_at' => $now],
    ['barang_masuk_id' => $barangMasukIds[0], 'barang_id' => $barang['Laptop Inventaris'], 'qty_baik' => 3, 'qty_kurang_baik' => 0, 'qty_rusak' => 0, 'created_at' => $now, 'updated_at' => $now],
    ['barang_masuk_id' => $barangMasukIds[1], 'barang_id' => $barang['Speaker Aktif'], 'qty_baik' => 2, 'qty_kurang_baik' => 1, 'qty_rusak' => 0, 'created_at' => $now, 'updated_at' => $now],
    ['barang_masuk_id' => $barangMasukIds[1], 'barang_id' => $barang['Mikroskop'], 'qty_baik' => 1, 'qty_kurang_baik' => 0, 'qty_rusak' => 0, 'created_at' => $now, 'updated_at' => $now],
    ['barang_masuk_id' => $barangMasukIds[2], 'barang_id' => $barang['Kertas A4'], 'qty_baik' => 20, 'qty_kurang_baik' => 0, 'qty_rusak' => 0, 'created_at' => $now, 'updated_at' => $now],
    ['barang_masuk_id' => $barangMasukIds[2], 'barang_id' => $barang['Pulpen Biru'], 'qty_baik' => 25, 'qty_kurang_baik' => 0, 'qty_rusak' => 0, 'created_at' => $now, 'updated_at' => $now],
]);

$penarikanRows = [
    ['tanggal_penarikan' => $now->copy()->subDays(6), 'ulasan' => 'Kebutuhan presentasi kelas', 'status' => 'approved', 'requested_by' => 3, 'reviewed_by' => 2, 'reviewed_at' => $now->copy()->subDays(6)->addHour(), 'rejection_reason' => null, 'ruangan_id' => $ruangan['Kelas XI IPA 1']],
    ['tanggal_penarikan' => $now->copy()->subDays(2), 'ulasan' => 'Kegiatan lomba sekolah', 'status' => 'pending', 'requested_by' => 3, 'reviewed_by' => null, 'reviewed_at' => null, 'rejection_reason' => null, 'ruangan_id' => $ruangan['Ruang Multimedia']],
    ['tanggal_penarikan' => $now->copy()->subDay(), 'ulasan' => 'Permintaan cadangan', 'status' => 'rejected', 'requested_by' => 19, 'reviewed_by' => 1, 'reviewed_at' => $now->copy()->subDay()->addHour(), 'rejection_reason' => 'Stok diprioritaskan untuk agenda utama', 'ruangan_id' => $ruangan['Lab Komputer 1']],
];
foreach ($penarikanRows as &$row) {
    $row['created_at'] = $row['tanggal_penarikan'];
    $row['updated_at'] = $row['tanggal_penarikan'];
}
DB::table('penarikan')->insert($penarikanRows);
$penarikanIds = DB::table('penarikan')->orderBy('id')->pluck('id')->all();
DB::table('detail_penarikan')->insert([
    ['penarikan_id' => $penarikanIds[0], 'barang_id' => $barang['Proyektor Epson'], 'qty_baik' => 1, 'qty_kurang_baik' => 0, 'qty_rusak' => 0, 'created_at' => $now, 'updated_at' => $now],
    ['penarikan_id' => $penarikanIds[0], 'barang_id' => $barang['Speaker Aktif'], 'qty_baik' => 1, 'qty_kurang_baik' => 0, 'qty_rusak' => 0, 'created_at' => $now, 'updated_at' => $now],
    ['penarikan_id' => $penarikanIds[1], 'barang_id' => $barang['Bola Basket'], 'qty_baik' => 2, 'qty_kurang_baik' => 0, 'qty_rusak' => 0, 'created_at' => $now, 'updated_at' => $now],
    ['penarikan_id' => $penarikanIds[2], 'barang_id' => $barang['Laptop Inventaris'], 'qty_baik' => 1, 'qty_kurang_baik' => 0, 'qty_rusak' => 0, 'created_at' => $now, 'updated_at' => $now],
]);

$pindahRows = [
    ['tanggal_mutasi' => $now->copy()->subDays(4), 'ruangan_asal_id' => $ruangan['Gudang Pusat'], 'ruangan_tujuan_id' => $ruangan['Lab Komputer 1'], 'catatan' => 'Distribusi alat presentasi', 'status' => 'approved', 'reviewed_by' => 19, 'reviewed_at' => $now->copy()->subDays(4)->addHour(), 'rejection_reason' => null, 'created_by' => 2],
    ['tanggal_mutasi' => $now->copy()->subDay(), 'ruangan_asal_id' => $ruangan['Lab Komputer 1'], 'ruangan_tujuan_id' => $ruangan['Ruang Multimedia'], 'catatan' => 'Persiapan acara sekolah', 'status' => 'pending', 'reviewed_by' => null, 'reviewed_at' => null, 'rejection_reason' => null, 'created_by' => 19],
];
foreach ($pindahRows as &$row) {
    $row['created_at'] = $row['tanggal_mutasi'];
    $row['updated_at'] = $row['tanggal_mutasi'];
}
DB::table('pindah_barang')->insert($pindahRows);
$pindahIds = DB::table('pindah_barang')->orderBy('id')->pluck('id')->all();
DB::table('detail_pindah_barang')->insert([
    ['pindah_barang_id' => $pindahIds[0], 'barang_id' => $barang['Proyektor Epson'], 'qty_baik' => 1, 'qty_kurang_baik' => 0, 'qty_rusak' => 0, 'created_at' => $now, 'updated_at' => $now],
    ['pindah_barang_id' => $pindahIds[0], 'barang_id' => $barang['Speaker Aktif'], 'qty_baik' => 1, 'qty_kurang_baik' => 0, 'qty_rusak' => 0, 'created_at' => $now, 'updated_at' => $now],
    ['pindah_barang_id' => $pindahIds[1], 'barang_id' => $barang['Laptop Inventaris'], 'qty_baik' => 1, 'qty_kurang_baik' => 0, 'qty_rusak' => 0, 'created_at' => $now, 'updated_at' => $now],
]);

DB::table('stok_opname')->insert([
    ['barang_id' => $barang['Laptop Inventaris'], 'tanggal_stok_opname' => $now->copy()->subDays(5), 'dari_kondisi' => 'baik', 'ke_kondisi' => 'kurang_baik', 'qty' => 1, 'created_at' => $now->copy()->subDays(5), 'updated_at' => $now->copy()->subDays(5)],
    ['barang_id' => $barang['Kursi Lipat'], 'tanggal_stok_opname' => $now->copy()->subDays(2), 'dari_kondisi' => 'kurang_baik', 'ke_kondisi' => 'baik', 'qty' => 1, 'created_at' => $now->copy()->subDays(2), 'updated_at' => $now->copy()->subDays(2)],
    ['barang_id' => $barang['Mikroskop'], 'tanggal_stok_opname' => $now->copy()->subDay(), 'dari_kondisi' => 'baik', 'ke_kondisi' => 'rusak', 'qty' => 1, 'created_at' => $now->copy()->subDay(), 'updated_at' => $now->copy()->subDay()],
]);

$auditRows = [
    ['user_id' => 1, 'nama_tabel' => 'users', 'data_id' => 19, 'nama_data' => 'testadmin', 'aksi' => 'CREATE', 'jenis_kolom' => null, 'data_lama' => null, 'data_baru' => null, 'catatan' => 'Akun admin dummy dipertahankan dari data awal'],
    ['user_id' => 19, 'nama_tabel' => 'kategori', 'data_id' => 1, 'nama_data' => 'Elektronik', 'aksi' => 'CREATE', 'jenis_kolom' => null, 'data_lama' => null, 'data_baru' => null, 'catatan' => 'Data dummy kategori dibuat ulang'],
    ['user_id' => 19, 'nama_tabel' => 'barang', 'data_id' => 1, 'nama_data' => 'Proyektor Epson', 'aksi' => 'CREATE', 'jenis_kolom' => null, 'data_lama' => null, 'data_baru' => null, 'catatan' => 'Barang dummy tersedia untuk pengujian'],
    ['user_id' => 2, 'nama_tabel' => 'ruangan', 'data_id' => 1, 'nama_data' => 'Gudang Pusat', 'aksi' => 'CREATE', 'jenis_kolom' => null, 'data_lama' => null, 'data_baru' => null, 'catatan' => 'Ruangan dummy dibuat ulang'],
    ['user_id' => 1, 'nama_tabel' => 'barang_masuk', 'data_id' => $barangMasukIds[0], 'nama_data' => 'CV Cemerlang', 'aksi' => 'APPROVE', 'jenis_kolom' => null, 'data_lama' => null, 'data_baru' => null, 'catatan' => 'Barang masuk dummy disetujui'],
    ['user_id' => 2, 'nama_tabel' => 'penarikan', 'data_id' => $penarikanIds[0], 'nama_data' => 'Kebutuhan presentasi kelas', 'aksi' => 'APPROVE', 'jenis_kolom' => null, 'data_lama' => null, 'data_baru' => null, 'catatan' => 'Barang keluar dummy disetujui'],
    ['user_id' => 19, 'nama_tabel' => 'pindah_barang', 'data_id' => $pindahIds[0], 'nama_data' => 'Distribusi alat presentasi', 'aksi' => 'APPROVE', 'jenis_kolom' => null, 'data_lama' => null, 'data_baru' => null, 'catatan' => 'Pindah barang dummy disetujui'],
    ['user_id' => 1, 'nama_tabel' => 'stok_opname', 'data_id' => 1, 'nama_data' => 'Laptop Inventaris', 'aksi' => 'UPDATE', 'jenis_kolom' => 'Kondisi', 'data_lama' => 'Baik', 'data_baru' => 'Kurang Baik', 'catatan' => 'Dummy stok opname'],
];
foreach ($auditRows as &$row) {
    $row['created_at'] = $now;
    $row['updated_at'] = $now;
}
DB::table('audit_log')->insert($auditRows);

DB::statement('SET FOREIGN_KEY_CHECKS=1');

echo "wipe_and_seed_dummy_done\n";
