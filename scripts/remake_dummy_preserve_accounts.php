<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$tz = config('app.timezone');
$now = Carbon::now($tz)->seconds(0);
$at = fn (int $daysAgo, int $hour = 9, int $minute = 0) => $now->copy()->subDays($daysAgo)->setTime($hour, $minute, 0);

$userRows = DB::table('users')->whereNull('deleted_at')->orderBy('id')->get();
$superAdmin = $userRows->first(fn ($u) => str_contains(strtolower((string) $u->username), 'super')) ?? $userRows->first();
$manager = $userRows->first(fn ($u) => str_contains(strtolower((string) $u->username), 'manager')) ?? $superAdmin;
$guru = $userRows->first(fn ($u) => str_contains(strtolower((string) $u->username), 'guru')) ?? $userRows->last() ?? $superAdmin;

$uid = [
    'admin' => (int) $superAdmin->id,
    'manager' => (int) $manager->id,
    'guru' => (int) $guru->id,
];

DB::statement('SET FOREIGN_KEY_CHECKS=0');

foreach ([
    'detail_pindah_barang',
    'pindah_barang',
    'detail_barang_keluar',
    'barang_keluar',
    'detail_barang_masuk',
    'barang_masuk',
    'stok_opname',
    'stok_ruangan',
    'ruangan_user',
    'log_audit',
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
    'otp_codes',
    'user_password_resets',
] as $table) {
    if (Schema::hasTable($table)) {
        DB::table($table)->truncate();
    }
}

DB::statement('SET FOREIGN_KEY_CHECKS=1');

$normalizeRows = function (array $rows): array {
    $keys = [];
    foreach ($rows as $row) {
        $keys = array_values(array_unique(array_merge($keys, array_keys($row))));
    }
    return array_map(fn ($row) => array_replace(array_fill_keys($keys, null), $row), $rows);
};

$insertAndPluck = function (string $table, array $rows, string $labelColumn) use ($normalizeRows): array {
    DB::table($table)->insert($normalizeRows($rows));
    return DB::table($table)->pluck('id', $labelColumn)->map(fn ($id) => (int) $id)->all();
};

$kategoriRows = collect([
    ['nama_kategori' => 'Elektronik', 'created_at' => $at(18, 8), 'updated_at' => $at(18, 8)],
    ['nama_kategori' => 'ATK', 'created_at' => $at(17, 9), 'updated_at' => $at(17, 9)],
    ['nama_kategori' => 'Kebersihan', 'created_at' => $at(16, 10), 'updated_at' => $at(16, 10)],
    ['nama_kategori' => 'Olahraga', 'created_at' => $at(15, 11), 'updated_at' => $at(15, 11)],
    ['nama_kategori' => 'Meubel', 'created_at' => $at(14, 13), 'updated_at' => $at(14, 13)],
    ['nama_kategori' => 'Laboratorium', 'created_at' => $at(13, 14), 'updated_at' => $at(13, 14)],
    ['nama_kategori' => 'Kesehatan', 'created_at' => $at(12, 15), 'updated_at' => $at(12, 15)],
    ['nama_kategori' => 'Kategori Arsip Lama', 'created_at' => $at(30, 8), 'updated_at' => $at(5, 16), 'deleted_at' => $at(5, 16)],
])->all();
$kategori = $insertAndPluck('kategori', $kategoriRows, 'nama_kategori');

$barangRows = [
    ['kategori_id' => $kategori['Elektronik'], 'nama_barang' => 'Proyektor Epson EB-X500', 'stok_baik' => 7, 'stok_kurang_baik' => 1, 'stok_rusak' => 0, 'created_at' => $at(18, 8, 20), 'updated_at' => $now],
    ['kategori_id' => $kategori['Elektronik'], 'nama_barang' => 'Laptop Inventaris Lenovo', 'stok_baik' => 9, 'stok_kurang_baik' => 2, 'stok_rusak' => 1, 'created_at' => $at(18, 8, 30), 'updated_at' => $now],
    ['kategori_id' => $kategori['Elektronik'], 'nama_barang' => 'Speaker Aktif Portable', 'stok_baik' => 5, 'stok_kurang_baik' => 1, 'stok_rusak' => 0, 'created_at' => $at(17, 10), 'updated_at' => $now],
    ['kategori_id' => $kategori['ATK'], 'nama_barang' => 'Kertas A4 80gsm', 'stok_baik' => 125, 'stok_kurang_baik' => 0, 'stok_rusak' => 0, 'created_at' => $at(17, 11), 'updated_at' => $now],
    ['kategori_id' => $kategori['ATK'], 'nama_barang' => 'Pulpen Biru Standard', 'stok_baik' => 86, 'stok_kurang_baik' => 0, 'stok_rusak' => 0, 'created_at' => $at(17, 11, 10), 'updated_at' => $now],
    ['kategori_id' => $kategori['Kebersihan'], 'nama_barang' => 'Sapu Lantai', 'stok_baik' => 18, 'stok_kurang_baik' => 1, 'stok_rusak' => 0, 'created_at' => $at(16, 13), 'updated_at' => $now],
    ['kategori_id' => $kategori['Kebersihan'], 'nama_barang' => 'Cairan Pel Lantai 5L', 'stok_baik' => 12, 'stok_kurang_baik' => 0, 'stok_rusak' => 0, 'created_at' => $at(16, 13, 15), 'updated_at' => $now],
    ['kategori_id' => $kategori['Olahraga'], 'nama_barang' => 'Bola Basket Spalding', 'stok_baik' => 8, 'stok_kurang_baik' => 1, 'stok_rusak' => 0, 'created_at' => $at(15, 9), 'updated_at' => $now],
    ['kategori_id' => $kategori['Meubel'], 'nama_barang' => 'Kursi Lipat Besi', 'stok_baik' => 28, 'stok_kurang_baik' => 3, 'stok_rusak' => 1, 'created_at' => $at(14, 9), 'updated_at' => $now],
    ['kategori_id' => $kategori['Laboratorium'], 'nama_barang' => 'Mikroskop Siswa', 'stok_baik' => 4, 'stok_kurang_baik' => 1, 'stok_rusak' => 1, 'created_at' => $at(13, 10), 'updated_at' => $now],
    ['kategori_id' => $kategori['Laboratorium'], 'nama_barang' => 'Tabung Reaksi 16mm', 'stok_baik' => 60, 'stok_kurang_baik' => 0, 'stok_rusak' => 5, 'created_at' => $at(13, 10, 15), 'updated_at' => $now],
    ['kategori_id' => $kategori['Kesehatan'], 'nama_barang' => 'Kotak P3K Lengkap', 'stok_baik' => 3, 'stok_kurang_baik' => 0, 'stok_rusak' => 0, 'created_at' => $at(12, 9), 'updated_at' => $now],
    ['kategori_id' => null, 'nama_barang' => 'Barang Tanpa Kategori', 'stok_baik' => 2, 'stok_kurang_baik' => 0, 'stok_rusak' => 0, 'created_at' => $at(11, 9), 'updated_at' => $now],
    ['kategori_id' => $kategori['Kategori Arsip Lama'], 'nama_barang' => 'Kabel VGA Arsip', 'stok_baik' => 1, 'stok_kurang_baik' => 0, 'stok_rusak' => 1, 'created_at' => $at(30, 9), 'updated_at' => $at(5, 16), 'deleted_at' => $at(5, 16)],
];
$barang = $insertAndPluck('barang', $barangRows, 'nama_barang');

$ruanganRows = [
    ['nama_ruangan' => 'Gudang Pusat', 'tipe_ruangan' => 'utama', 'created_at' => $at(20, 8), 'updated_at' => $now],
    ['nama_ruangan' => 'Lab Komputer 1', 'tipe_ruangan' => 'laboratorium', 'created_at' => $at(20, 8, 20), 'updated_at' => $now],
    ['nama_ruangan' => 'Kelas XI IPA 1', 'tipe_ruangan' => 'kelas', 'created_at' => $at(20, 8, 40), 'updated_at' => $now],
    ['nama_ruangan' => 'Ruang Multimedia', 'tipe_ruangan' => 'pendukung', 'created_at' => $at(19, 9), 'updated_at' => $now],
    ['nama_ruangan' => 'UKS', 'tipe_ruangan' => 'pendukung', 'created_at' => $at(19, 9, 20), 'updated_at' => $now],
    ['nama_ruangan' => 'Perpustakaan', 'tipe_ruangan' => 'pendukung', 'created_at' => $at(19, 9, 40), 'updated_at' => $now],
    ['nama_ruangan' => 'Ruang Arsip Lama', 'tipe_ruangan' => 'pendukung', 'created_at' => $at(35, 8), 'updated_at' => $at(4, 17), 'deleted_at' => $at(4, 17)],
];
$ruangan = $insertAndPluck('ruangan', $ruanganRows, 'nama_ruangan');

DB::table('ruangan_user')->insert([
    ['user_id' => $uid['manager'], 'ruangan_id' => $ruangan['Gudang Pusat'], 'utama' => 1, 'secondary' => 1, 'created_at' => $now, 'updated_at' => $now],
    ['user_id' => $uid['manager'], 'ruangan_id' => $ruangan['UKS'], 'utama' => 0, 'secondary' => 1, 'created_at' => $now, 'updated_at' => $now],
    ['user_id' => $uid['guru'], 'ruangan_id' => $ruangan['Kelas XI IPA 1'], 'utama' => 1, 'secondary' => 1, 'created_at' => $now, 'updated_at' => $now],
    ['user_id' => $uid['guru'], 'ruangan_id' => $ruangan['Ruang Multimedia'], 'utama' => 0, 'secondary' => 1, 'created_at' => $now, 'updated_at' => $now],
]);

$stock = function (string $room, string $item, int $b, int $kb = 0, int $r = 0, ?Carbon $deleted = null) use ($ruangan, $barang, $now) {
    return ['ruangan_id' => $ruangan[$room], 'barang_id' => $barang[$item], 'stok_baik' => $b, 'stok_kurang_baik' => $kb, 'stok_rusak' => $r, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => $deleted];
};
DB::table('stok_ruangan')->insert([
    $stock('Gudang Pusat', 'Kertas A4 80gsm', 45),
    $stock('Gudang Pusat', 'Pulpen Biru Standard', 35),
    $stock('Gudang Pusat', 'Sapu Lantai', 5),
    $stock('Lab Komputer 1', 'Laptop Inventaris Lenovo', 6, 1, 0),
    $stock('Lab Komputer 1', 'Proyektor Epson EB-X500', 2),
    $stock('Kelas XI IPA 1', 'Kursi Lipat Besi', 12, 1, 0),
    $stock('Kelas XI IPA 1', 'Bola Basket Spalding', 2),
    $stock('Ruang Multimedia', 'Speaker Aktif Portable', 3),
    $stock('Ruang Multimedia', 'Proyektor Epson EB-X500', 1),
    $stock('UKS', 'Kotak P3K Lengkap', 2),
    $stock('Perpustakaan', 'Kertas A4 80gsm', 10),
    $stock('Ruang Arsip Lama', 'Kabel VGA Arsip', 1, 0, 1, $at(4, 17)),
]);

$insert = fn (string $table, array $row) => tap(DB::table($table)->insertGetId($row), fn () => null);
$detailBM = fn ($id, $item, $b, $kb = 0, $r = 0, ?Carbon $del = null) => ['barang_masuk_id' => $id, 'barang_id' => $barang[$item], 'jumlah_baik' => $b, 'jumlah_kurang_baik' => $kb, 'jumlah_rusak' => $r, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => $del];
$detailBK = fn ($id, $item, $b, $kb = 0, $r = 0, ?Carbon $del = null) => ['barang_keluar_id' => $id, 'barang_id' => $barang[$item], 'jumlah_baik' => $b, 'jumlah_kurang_baik' => $kb, 'jumlah_rusak' => $r, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => $del];
$detailPB = fn ($id, $item, $b, $kb = 0, $r = 0, ?Carbon $del = null) => ['pindah_barang_id' => $id, 'barang_id' => $barang[$item], 'jumlah_baik' => $b, 'jumlah_kurang_baik' => $kb, 'jumlah_rusak' => $r, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => $del];

$bmApproved = $insert('barang_masuk', ['tanggal_masuk' => $at(10, 9), 'sumber' => 'CV Cemerlang Abadi', 'dana_keluar' => 4750000, 'catatan' => 'Pembelian awal semester melalui form barang masuk.', 'requested_by' => $uid['manager'], 'status' => 'approved', 'reviewed_by' => $uid['admin'], 'reviewed_at' => $at(10, 10), 'gambar_paths' => null, 'created_at' => $at(10, 9), 'updated_at' => $at(10, 10)]);
$bmPending = $insert('barang_masuk', ['tanggal_masuk' => $at(2, 14), 'sumber' => 'Toko Serba Ada', 'dana_keluar' => 355000, 'catatan' => 'ATK bulanan menunggu review manager.', 'requested_by' => $uid['guru'], 'status' => 'pending', 'reviewed_by' => null, 'reviewed_at' => null, 'gambar_paths' => null, 'created_at' => $at(2, 14), 'updated_at' => $at(2, 14)]);
$bmRejected = $insert('barang_masuk', ['tanggal_masuk' => $at(3, 11), 'sumber' => 'Vendor Tidak Lengkap', 'dana_keluar' => 1900000, 'catatan' => 'Invoice belum sesuai.', 'requested_by' => $uid['guru'], 'status' => 'rejected', 'reviewed_by' => $uid['manager'], 'reviewed_at' => $at(3, 15), 'alasan_penolakan' => 'Lampiran nota belum lengkap.', 'gambar_paths' => null, 'created_at' => $at(3, 11), 'updated_at' => $at(3, 15)]);
$bmDeleted = $insert('barang_masuk', ['tanggal_masuk' => $at(8, 13), 'sumber' => 'PT Edu Sarana', 'dana_keluar' => 2150000, 'catatan' => 'Data contoh yang sudah dihapus.', 'requested_by' => $uid['manager'], 'status' => 'approved', 'reviewed_by' => $uid['admin'], 'reviewed_at' => $at(8, 14), 'gambar_paths' => null, 'created_at' => $at(8, 13), 'updated_at' => $at(1, 16), 'deleted_at' => $at(1, 16)]);
DB::table('detail_barang_masuk')->insert([
    $detailBM($bmApproved, 'Proyektor Epson EB-X500', 2), $detailBM($bmApproved, 'Laptop Inventaris Lenovo', 3),
    $detailBM($bmPending, 'Kertas A4 80gsm', 20), $detailBM($bmPending, 'Pulpen Biru Standard', 25),
    $detailBM($bmRejected, 'Mikroskop Siswa', 1),
    $detailBM($bmDeleted, 'Speaker Aktif Portable', 2, 1, 0, $at(1, 16)),
]);

$bkApproved = $insert('barang_keluar', ['tanggal_keluar' => $at(7, 10), 'ulasan' => 'Kebutuhan presentasi kelas XI IPA 1', 'status' => 'approved', 'requested_by' => $uid['guru'], 'ruangan_id' => $ruangan['Kelas XI IPA 1'], 'reviewed_by' => $uid['manager'], 'reviewed_at' => $at(7, 11), 'created_at' => $at(7, 10), 'updated_at' => $at(7, 11)]);
$bkPending = $insert('barang_keluar', ['tanggal_keluar' => $at(1, 9), 'ulasan' => 'Kegiatan lomba internal sekolah', 'status' => 'pending', 'requested_by' => $uid['guru'], 'ruangan_id' => $ruangan['Ruang Multimedia'], 'reviewed_by' => null, 'reviewed_at' => null, 'created_at' => $at(1, 9), 'updated_at' => $at(1, 9)]);
$bkRejected = $insert('barang_keluar', ['tanggal_keluar' => $at(2, 10), 'ulasan' => 'Permintaan laptop cadangan', 'status' => 'rejected', 'requested_by' => $uid['guru'], 'ruangan_id' => $ruangan['Lab Komputer 1'], 'reviewed_by' => $uid['manager'], 'reviewed_at' => $at(2, 13), 'alasan_penolakan' => 'Laptop diprioritaskan untuk ujian praktik.', 'created_at' => $at(2, 10), 'updated_at' => $at(2, 13)]);
$bkNoRoom = $insert('barang_keluar', ['tanggal_keluar' => $at(5, 12), 'ulasan' => 'Pengeluaran konsumsi kebersihan tanpa ruangan', 'status' => 'approved', 'requested_by' => $uid['manager'], 'ruangan_id' => null, 'reviewed_by' => $uid['admin'], 'reviewed_at' => $at(5, 12, 30), 'created_at' => $at(5, 12), 'updated_at' => $at(5, 12, 30)]);
$bkDeleted = $insert('barang_keluar', ['tanggal_keluar' => $at(9, 15), 'ulasan' => 'Transaksi keluar contoh yang sudah dihapus', 'status' => 'approved', 'requested_by' => $uid['guru'], 'ruangan_id' => $ruangan['Kelas XI IPA 1'], 'reviewed_by' => $uid['manager'], 'reviewed_at' => $at(9, 16), 'created_at' => $at(9, 15), 'updated_at' => $at(1, 17), 'deleted_at' => $at(1, 17)]);
DB::table('detail_barang_keluar')->insert([
    $detailBK($bkApproved, 'Proyektor Epson EB-X500', 1), $detailBK($bkApproved, 'Speaker Aktif Portable', 1),
    $detailBK($bkPending, 'Bola Basket Spalding', 2),
    $detailBK($bkRejected, 'Laptop Inventaris Lenovo', 1),
    $detailBK($bkNoRoom, 'Cairan Pel Lantai 5L', 3),
    $detailBK($bkDeleted, 'Kertas A4 80gsm', 5, 0, 0, $at(1, 17)),
]);

$pbApproved = $insert('pindah_barang', ['ruangan_asal_id' => $ruangan['Gudang Pusat'], 'ruangan_tujuan_id' => $ruangan['Lab Komputer 1'], 'catatan' => 'Distribusi alat presentasi dari gudang ke lab.', 'status' => 'approved', 'reviewed_by' => $uid['manager'], 'reviewed_at' => $at(6, 10), 'created_by' => $uid['manager'], 'created_at' => $at(6, 9), 'updated_at' => $at(6, 10)]);
$pbPending = $insert('pindah_barang', ['ruangan_asal_id' => $ruangan['Lab Komputer 1'], 'ruangan_tujuan_id' => $ruangan['Ruang Multimedia'], 'catatan' => 'Persiapan acara sekolah, menunggu review.', 'status' => 'pending', 'reviewed_by' => null, 'reviewed_at' => null, 'created_by' => $uid['guru'], 'created_at' => $at(1, 13), 'updated_at' => $at(1, 13)]);
$pbRejected = $insert('pindah_barang', ['ruangan_asal_id' => $ruangan['Kelas XI IPA 1'], 'ruangan_tujuan_id' => $ruangan['Perpustakaan'], 'catatan' => 'Permintaan pindah kursi cadangan.', 'status' => 'rejected', 'reviewed_by' => $uid['manager'], 'reviewed_at' => $at(2, 16), 'alasan_penolakan' => 'Kursi masih digunakan di kelas.', 'created_by' => $uid['guru'], 'created_at' => $at(2, 14), 'updated_at' => $at(2, 16)]);
$pbDeleted = $insert('pindah_barang', ['ruangan_asal_id' => $ruangan['Gudang Pusat'], 'ruangan_tujuan_id' => $ruangan['UKS'], 'catatan' => 'Pindah barang contoh yang sudah dihapus.', 'status' => 'approved', 'reviewed_by' => $uid['manager'], 'reviewed_at' => $at(8, 12), 'created_by' => $uid['manager'], 'created_at' => $at(8, 11), 'updated_at' => $at(1, 18), 'deleted_at' => $at(1, 18)]);
DB::table('detail_pindah_barang')->insert([
    $detailPB($pbApproved, 'Proyektor Epson EB-X500', 1), $detailPB($pbApproved, 'Speaker Aktif Portable', 1),
    $detailPB($pbPending, 'Laptop Inventaris Lenovo', 1),
    $detailPB($pbRejected, 'Kursi Lipat Besi', 2),
    $detailPB($pbDeleted, 'Kotak P3K Lengkap', 1, 0, 0, $at(1, 18)),
]);

$so1 = $insert('stok_opname', ['barang_id' => $barang['Laptop Inventaris Lenovo'], 'tanggal_stok_opname' => $at(4, 10), 'dari_kondisi' => 'baik', 'ke_kondisi' => 'kurang_baik', 'jumlah' => 1, 'created_at' => $at(4, 10), 'updated_at' => $at(4, 10)]);
$so2 = $insert('stok_opname', ['barang_id' => $barang['Kursi Lipat Besi'], 'tanggal_stok_opname' => $at(3, 11), 'dari_kondisi' => 'kurang_baik', 'ke_kondisi' => 'baik', 'jumlah' => 1, 'created_at' => $at(3, 11), 'updated_at' => $at(3, 11)]);
$so3 = $insert('stok_opname', ['barang_id' => $barang['Mikroskop Siswa'], 'tanggal_stok_opname' => $at(1, 10), 'dari_kondisi' => 'baik', 'ke_kondisi' => 'rusak', 'jumlah' => 1, 'created_at' => $at(1, 10), 'updated_at' => $at(1, 10)]);
$soDeleted = $insert('stok_opname', ['barang_id' => $barang['Bola Basket Spalding'], 'tanggal_stok_opname' => $at(7, 10), 'dari_kondisi' => 'baik', 'ke_kondisi' => 'kurang_baik', 'jumlah' => 1, 'created_at' => $at(7, 10), 'updated_at' => $at(1, 19), 'deleted_at' => $at(1, 19)]);

$logRows = [];
$log = function ($user, $table, $id, $name, $action, $note = null, $col = null, $old = null, $new = null, ?Carbon $time = null) use (&$logRows, $now) {
    $logRows[] = ['user_id' => $user, 'nama_tabel' => $table, 'data_id' => $id, 'nama_data' => $name, 'aksi' => $action, 'kolom' => $col, 'data_lama' => $old, 'data_baru' => $new, 'catatan' => $note, 'created_at' => $time ?? $now, 'updated_at' => $time ?? $now];
};
foreach ($kategori as $name => $id) { if ($name !== 'Kategori Arsip Lama') $log($uid['admin'], 'kategori', $id, $name, 'CREATE', 'Kategori baru ditambahkan melalui halaman kategori.', null, null, null, $at(18, 8)); }
foreach ($barang as $name => $id) { if ($name !== 'Kabel VGA Arsip') $log($uid['manager'], 'barang', $id, $name, 'CREATE', 'Barang baru ditambahkan melalui halaman barang.', null, null, null, $at(17, 9)); }
foreach ($ruangan as $name => $id) { if ($name !== 'Ruang Arsip Lama') $log($uid['admin'], 'ruangan', $id, $name, 'CREATE', 'Ruangan baru ditambahkan melalui halaman ruangan.', null, null, null, $at(16, 10)); }
$log($uid['manager'], 'barang_masuk', $bmApproved, 'CV Cemerlang Abadi', 'CREATE', 'Barang masuk baru ditambahkan dan langsung disetujui.', null, null, null, $at(10, 9));
$log($uid['admin'], 'barang_masuk', $bmApproved, 'CV Cemerlang Abadi', 'APPROVE', 'Barang masuk disetujui.', null, null, null, $at(10, 10));
$log($uid['guru'], 'barang_masuk', $bmPending, 'Toko Serba Ada', 'CREATE', 'Transaksi barang masuk baru ditambahkan dengan status pending.', null, null, null, $at(2, 14));
$log($uid['guru'], 'barang_masuk', $bmRejected, 'Vendor Tidak Lengkap', 'CREATE', 'Transaksi barang masuk baru ditambahkan dengan status pending.', null, null, null, $at(3, 11));
$log($uid['manager'], 'barang_masuk', $bmRejected, 'Vendor Tidak Lengkap', 'REJECT', 'Barang masuk ditolak. Alasan: Lampiran nota belum lengkap.', null, null, null, $at(3, 15));
$log($uid['guru'], 'barang_keluar', $bkApproved, 'Kebutuhan presentasi kelas XI IPA 1', 'CREATE', 'Permintaan barang keluar dibuat dari website.', null, null, null, $at(7, 10));
$log($uid['manager'], 'barang_keluar', $bkApproved, 'Kebutuhan presentasi kelas XI IPA 1', 'APPROVE', 'Barang keluar disetujui dan stok dikurangi.', null, null, null, $at(7, 11));
$log($uid['guru'], 'barang_keluar', $bkPending, 'Kegiatan lomba internal sekolah', 'CREATE', 'Permintaan barang keluar dibuat dengan status pending.', null, null, null, $at(1, 9));
$log($uid['manager'], 'barang_keluar', $bkRejected, 'Permintaan laptop cadangan', 'REJECT', 'Barang keluar ditolak. Alasan: Laptop diprioritaskan untuk ujian praktik.', null, null, null, $at(2, 13));
$log($uid['manager'], 'pindah_barang', $pbApproved, 'Gudang Pusat → Lab Komputer 1', 'CREATE', 'Permintaan pindah barang dibuat melalui website.', null, null, null, $at(6, 9));
$log($uid['manager'], 'pindah_barang', $pbApproved, 'Gudang Pusat → Lab Komputer 1', 'APPROVE', 'Pindah barang disetujui dan stok ruangan dimutasi.', null, null, null, $at(6, 10));
$log($uid['guru'], 'pindah_barang', $pbPending, 'Lab Komputer 1 → Ruang Multimedia', 'CREATE', 'Permintaan pindah barang menunggu review.', null, null, null, $at(1, 13));
$log($uid['manager'], 'pindah_barang', $pbRejected, 'Kelas XI IPA 1 → Perpustakaan', 'REJECT', 'Pindah barang ditolak. Alasan: Kursi masih digunakan di kelas.', null, null, null, $at(2, 16));
$log($uid['manager'], 'stok_opname', $so1, 'Laptop Inventaris Lenovo', 'UPDATE', 'Stok opname kondisi barang.', 'Kondisi', 'Baik', 'Kurang Baik', $at(4, 10));
$log($uid['manager'], 'stok_opname', $so2, 'Kursi Lipat Besi', 'UPDATE', 'Stok opname koreksi kondisi barang.', 'Kondisi', 'Kurang Baik', 'Baik', $at(3, 11));
$log($uid['manager'], 'stok_opname', $so3, 'Mikroskop Siswa', 'UPDATE', 'Stok opname barang rusak.', 'Kondisi', 'Baik', 'Rusak', $at(1, 10));
$log($uid['admin'], 'barang', $barang['Proyektor Epson EB-X500'], 'Proyektor Epson EB-X500', 'UPDATE', 'Nama barang diperbarui dari halaman detail barang.', 'Nama Barang', 'Proyektor Epson', 'Proyektor Epson EB-X500', $at(9, 12));
$log($uid['admin'], 'pengaturan_website', 1, 'Pengaturan Website', 'UPDATE', 'Identitas website diperbarui.', 'Nama Sistem', 'Gudang PH', 'Inventory RPL SPH', $at(8, 9));
$log($uid['admin'], 'akun', $uid['guru'], $guru->username, 'RESET', 'Admin reset password akun guru.', null, null, null, $at(2, 9));
$log($uid['admin'], 'barang_masuk', $bmDeleted, 'PT Edu Sarana', 'DELETE', 'Kembalikan stok: Ya', null, null, null, $at(1, 16));
$log($uid['manager'], 'barang_keluar', $bkDeleted, 'Transaksi keluar contoh yang sudah dihapus', 'DELETE', 'Kembalikan stok: Tidak', null, null, null, $at(1, 17));
$log($uid['manager'], 'pindah_barang', $pbDeleted, 'Gudang Pusat → UKS', 'DELETE', 'Kembalikan stok: Ya', null, null, null, $at(1, 18));
$log($uid['manager'], 'stok_opname', $soDeleted, 'Bola Basket Spalding', 'DELETE', 'Stok opname dihapus dari halaman detail.', null, null, null, $at(1, 19));
$log($uid['admin'], 'kategori', $kategori['Kategori Arsip Lama'], 'Kategori Arsip Lama', 'DELETE', 'Kategori dihapus beserta barang di dalamnya.', null, null, null, $at(5, 16));
$log($uid['admin'], 'barang', $barang['Kabel VGA Arsip'], 'Kabel VGA Arsip', 'DELETE', 'Terhapus karena kategori "Kategori Arsip Lama" dihapus.', null, null, null, $at(5, 16));
$log($uid['admin'], 'ruangan', $ruangan['Ruang Arsip Lama'], 'Ruang Arsip Lama', 'DELETE', 'Ruangan dihapus dari halaman detail ruangan.', null, null, null, $at(4, 17));

DB::table('log_audit')->insert($logRows);

$counts = [];
foreach (['kategori','barang','ruangan','stok_ruangan','barang_masuk','barang_keluar','pindah_barang','stok_opname','log_audit','users'] as $table) {
    $counts[$table] = DB::table($table)->count();
}

echo "remake_dummy_preserve_accounts_done\n";
echo json_encode($counts, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
