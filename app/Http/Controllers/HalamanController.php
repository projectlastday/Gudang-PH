<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\DetailBarangMasuk;
use App\Models\DetailPenarikan;
use App\Models\Kategori;
use App\Models\Penarikan;
use App\Models\StokOpname;
use Carbon\Carbon;
use Illuminate\Http\Request;

class HalamanController extends Controller
{
    public function dasbor(Request $request)
    {
        return view('pages.dasbor', [
            'judul' => 'Dasbor',
            'ringkasan' => [
                ['label' => 'Total Kategori', 'nilai' => Kategori::query()->count()],
                ['label' => 'Total Barang', 'nilai' => Barang::query()->count()],
                ['label' => 'Barang Masuk', 'nilai' => BarangMasuk::query()->count()],
                ['label' => 'Barang Keluar', 'nilai' => Penarikan::query()->where('status', 'approved')->count()],
                ['label' => 'Stok Opname', 'nilai' => StokOpname::query()->count()],
                ['label' => 'Permintaan Keluar', 'nilai' => Penarikan::query()->where('status', 'pending')->count()],
            ],
            'stokPerluPerhatian' => $this->stokPerluPerhatian(),
            'grafikDanaBulanan' => $this->grafikDanaBulanan(),
            'aktivitasTerakhir' => $this->aktivitasTerakhir(),
            'logTerakhir' => $this->logTerakhir(),
            'permintaanMasuk' => $this->permintaanMasuk($request),
        ]);
    }

    private function stokPerluPerhatian(): array
    {
        return Barang::query()
            ->with('kategori')
            ->orderBy('stok_baik')
            ->orderByDesc('updated_at')
            ->take(10)
            ->get()
            ->map(function (Barang $barang) {
                $catatan = match (true) {
                    $barang->stok_baik <= 0 => 'Stok habis',
                    $barang->stok_kurang_baik > 0 || $barang->stok_rusak > 0 => 'Perlu cek stok fisik',
                    default => 'Stok terendah saat ini',
                };

                return [
                    'nama' => $barang->nama_barang,
                    'kategori' => $barang->kategori?->nama_kategori ?? '-',
                    'stok' => $barang->stok_baik,
                    'catatan' => $catatan,
                ];
            })
            ->all();
    }

    private function grafikDanaBulanan(): array
    {
        $tahunSekarang = now()->year;
        $labelsBulanPendek = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $labelsBulanPanjang = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $tahunList = BarangMasuk::query()
            ->get(['tanggal_masuk'])
            ->map(fn (BarangMasuk $barangMasuk) => optional($barangMasuk->tanggal_masuk)?->format('Y'))
            ->filter()
            ->map(fn ($tahun) => (int) $tahun)
            ->unique()
            ->sort()
            ->values();

        if ($tahunList->isEmpty()) {
            $tahunList = collect([$tahunSekarang]);
        }

        $semuaData = [];

        foreach ($tahunList as $tahun) {
            $totalTahunan = array_fill(1, 12, 0);
            $totalHarian = [];
            $bulanTersedia = [];

            foreach (range(1, 12) as $bulan) {
                $jumlahHari = Carbon::create($tahun, $bulan, 1)->daysInMonth;
                $totalHarian[$bulan] = array_fill(1, $jumlahHari, 0);
            }

            BarangMasuk::query()
                ->whereYear('tanggal_masuk', $tahun)
                ->get(['tanggal_masuk', 'dana_keluar'])
                ->each(function (BarangMasuk $barangMasuk) use (&$totalTahunan, &$totalHarian, &$bulanTersedia) {
                    $tanggal = $barangMasuk->tanggal_masuk;

                    if (! $tanggal) {
                        return;
                    }

                    $bulan = (int) $tanggal->format('n');
                    $hari = (int) $tanggal->format('j');
                    $nominal = (int) ($barangMasuk->dana_keluar ?? 0);

                    if ($bulan >= 1 && $bulan <= 12) {
                        $totalTahunan[$bulan] += $nominal;
                        $bulanTersedia[$bulan] = true;

                        if (isset($totalHarian[$bulan][$hari])) {
                            $totalHarian[$bulan][$hari] += $nominal;
                        }
                    }
                });

            $seriesTahunan = collect(range(1, 12))->map(function (int $bulan) use ($labelsBulanPendek, $labelsBulanPanjang, $totalTahunan, $tahun) {
                return [
                    'label' => $labelsBulanPendek[$bulan - 1],
                    'full_label' => $labelsBulanPanjang[$bulan - 1] . ' ' . $tahun,
                    'total' => $totalTahunan[$bulan],
                ];
            })->all();

            $seriesBulanan = collect(range(1, 12))->mapWithKeys(function (int $bulan) use ($totalHarian, $labelsBulanPanjang, $tahun) {
                $seriesHari = collect(array_keys($totalHarian[$bulan]))->map(function (int $hari) use ($totalHarian, $bulan, $labelsBulanPanjang, $tahun) {
                    return [
                        'label' => (string) $hari,
                        'full_label' => $hari . ' ' . $labelsBulanPanjang[$bulan - 1] . ' ' . $tahun,
                        'total' => $totalHarian[$bulan][$hari],
                    ];
                })->all();

                return [$bulan => $seriesHari];
            })->all();

            $semuaData[$tahun] = [
                'total_tahun' => array_sum($totalTahunan),
                'series_tahunan' => $seriesTahunan,
                'series_bulanan' => $seriesBulanan,
                'bulan_tersedia' => array_values(array_map('intval', array_keys($bulanTersedia))),
            ];
        }

        return [
            'tahun_aktif' => (int) $tahunList->last(),
            'tahun_list' => $tahunList->all(),
            'bulan_aktif' => now()->month,
            'mode_aktif' => 'tahunan',
            'labels_bulan' => $labelsBulanPendek,
            'data_per_tahun' => $semuaData,
        ];
    }

    private function aktivitasTerakhir(): array
    {
        $barangMasuk = DetailBarangMasuk::query()
            ->with(['barang', 'barangMasuk'])
            ->latest('id')
            ->take(5)
            ->get()
            ->map(function (DetailBarangMasuk $detail) {
                $tanggal = $detail->barangMasuk?->tanggal_masuk;

                return [
                    'tipe' => 'Masuk',
                    'modul' => 'Barang Masuk',
                    'nama' => $detail->barang?->nama_barang ?? '-',
                    'sumber' => $detail->barangMasuk?->sumber ?? '-',
                    'tanggal' => $tanggal?->format('Y-m-d') ?? '-',
                    'sort_key' => (($tanggal?->timestamp ?? 0) * 1000) + $detail->id,
                ];
            });

        $barangKeluar = DetailPenarikan::query()
            ->with(['barang', 'barang_keluar'])
            ->whereHas('barang_keluar', fn ($query) => $query->where('status', 'approved'))
            ->latest('id')
            ->take(5)
            ->get()
            ->map(function (DetailPenarikan $detail) {
                $tanggal = $detail->penarikan?->tanggal_keluar;

                return [
                    'tipe' => 'Keluar',
                    'modul' => 'Barang Keluar',
                    'nama' => $detail->barang?->nama_barang ?? '-',
                    'sumber' => $detail->penarikan?->ulasan ?? '-',
                    'tanggal' => $tanggal?->format('Y-m-d') ?? '-',
                    'sort_key' => (($tanggal?->timestamp ?? 0) * 1000) + $detail->id,
                ];
            });

        return $barangMasuk
            ->merge($barangKeluar)
            ->sortByDesc('sort_key')
            ->take(3)
            ->values()
            ->map(function (array $item) {
                unset($item['sort_key']);

                return $item;
            })
            ->all();
    }

    private function logTerakhir(): array
    {
        return AuditLog::query()
            ->where('nama_tabel', '!=', 'akun')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(3)
            ->get()
            ->map(function (AuditLog $log) {
                return [
                    'tipe' => str($log->nama_tabel)->replace('_', ' ')->title(),
                    'aksi' => match ($log->aksi) {
                        'DELETE' => 'Hapus',
                        'UPDATE' => 'Edit',
                        'CREATE' => 'Tambah',
                        'INSERT' => 'Tambah',
                        'RESTORE' => 'Pulihkan',
                        'APPROVE' => 'Setujui',
                        'REJECT' => 'Tolak',
                        'REQUEST' => 'Permintaan',
                        default => str($log->aksi)->title(),
                    },
                    'nama' => $log->nama_data ?? '-',
                    'tanggal' => optional($log->created_at)->format('Y-m-d H:i') ?? '-',
                ];
            })
            ->all();
    }

    private function permintaanMasuk(Request $request): array
    {
        $user = $request->user();

        $query = Penarikan::query()
            ->with(['requester', 'detail.barang'])
            ->when($user->isTeacher(), fn ($builder) => $builder->where('requested_by', $user->id), fn ($builder) => $builder->where('status', 'pending'))
            ->orderByRaw("case when status = 'pending' then 0 when status = 'rejected' then 1 else 2 end")
            ->orderByDesc('tanggal_keluar')
            ->take(3)
            ->get();

        return $query->map(function (Penarikan $penarikan) {
            return [
                'id' => $penarikan->id,
                'tanggal' => optional($penarikan->tanggal_keluar)->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '-',
                'ulasan' => $penarikan->ulasan,
                'status' => $penarikan->status,
                'pengaju' => $penarikan->requester?->username ?? '-',
                'jumlah_item' => $penarikan->detail->count(),
                'ringkasan' => $penarikan->detail->map(fn ($detail) => $detail->barang?->nama_barang)->filter()->take(2)->implode(', '),
            ];
        })->all();
    }

    public function kategori()
    {
        return view('pages.kategori', [
            'judul' => 'Kategori',
            'data' => [
                ['nama' => 'ATK', 'jumlah' => 35],
                ['nama' => 'Bahan Ajar', 'jumlah' => 21],
                ['nama' => 'Kebersihan', 'jumlah' => 16],
            ],
        ]);
    }

    public function barang()
    {
        return view('pages.barang', [
            'judul' => 'Barang',
            'data' => [
                ['nama' => 'Spidol Hitam', 'kategori' => 'ATK', 'baik' => 1, 'kurang' => 0, 'rusak' => 0],
                ['nama' => 'Buku Tulis', 'kategori' => 'Bahan Ajar', 'baik' => 18, 'kurang' => 2, 'rusak' => 1],
                ['nama' => 'Kertas A4', 'kategori' => 'ATK', 'baik' => 12, 'kurang' => 0, 'rusak' => 0],
            ],
        ]);
    }

    public function tambahBarang()
    {
        return view('pages.tambah-barang', [
            'judul' => 'Tambah Barang',
            'kategori' => ['ATK', 'Bahan Ajar', 'Kebersihan', 'Elektronik'],
        ]);
    }

    public function barangMasuk()
    {
        return view('pages.barang-masuk', [
            'judul' => 'Barang Masuk',
            'riwayat' => [
                ['tanggal' => '2026-04-10', 'barang' => 'Spidol Hitam', 'sumber' => 'Toko Sumber Jaya', 'baik' => '10', 'kurang_baik' => '0', 'rusak' => '0'],
                ['tanggal' => '2026-04-10', 'barang' => 'Buku Tulis', 'sumber' => 'Toko Makmur', 'baik' => '18', 'kurang_baik' => '2', 'rusak' => '1'],
                ['tanggal' => '2026-04-09', 'barang' => 'Kertas A4', 'sumber' => 'Toko Sinar Baru', 'baik' => '12', 'kurang_baik' => '0', 'rusak' => '0'],
            ],
        ]);
    }

    public function tambahBarangMasuk()
    {
        return view('pages.barang-masuk-tambah', [
            'judul' => 'Tambah Barang Masuk',
            'detail' => [
                ['barang' => 'Spidol Hitam', 'baik' => 10, 'kurang' => 0, 'rusak' => 0],
                ['barang' => 'Buku Tulis', 'baik' => 20, 'kurang' => 4, 'rusak' => 0],
            ],
            'riwayat' => [
                ['tanggal' => '2026-04-10', 'sumber' => 'Toko Sumber Jaya', 'barang' => 'Spidol Hitam', 'qty' => '10'],
                ['tanggal' => '2026-04-10', 'sumber' => 'Toko Makmur', 'barang' => 'Buku Tulis', 'qty' => '24'],
            ],
        ]);
    }

    public function penarikan()
    {
        return view('pages.penarikan', [
            'judul' => 'Barang Keluar',
            'riwayat' => [
                ['tanggal' => '2026-04-11', 'ulasan' => 'Kebutuhan kelas 6A', 'barang' => 'Buku Tulis', 'qty' => '4'],
                ['tanggal' => '2026-04-11', 'ulasan' => 'Pemakaian lab IPA', 'barang' => 'Spidol Hitam', 'qty' => '2'],
                ['tanggal' => '2026-04-10', 'ulasan' => 'Stok perpustakaan', 'barang' => 'Kertas A4', 'qty' => '8'],
            ],
        ]);
    }

    public function tambahPenarikan()
    {
        return view('pages.penarikan-tambah', [
            'judul' => 'Tambah Barang Keluar',
            'detail' => [
                ['barang' => 'Buku Tulis', 'baik' => 4, 'kurang' => 0],
                ['barang' => 'Spidol Hitam', 'baik' => 2, 'kurang' => 1],
            ],
            'riwayat' => [
                ['tanggal' => '2026-04-11', 'tujuan' => 'Kelas 6A', 'barang' => 'Buku Tulis', 'qty' => '4'],
                ['tanggal' => '2026-04-11', 'tujuan' => 'Lab IPA', 'barang' => 'Spidol Hitam', 'qty' => '2'],
            ],
        ]);
    }

    public function stokOpname()
    {
        return view('pages.stok-opname', [
            'judul' => 'Stok Opname',
            'riwayat' => [
                ['tanggal' => '2026-04-09', 'barang' => 'Buku Tulis', 'dari' => 'Baik', 'ke' => 'Kurang Baik', 'qty' => '3'],
                ['tanggal' => '2026-04-08', 'barang' => 'Penghapus', 'dari' => 'Baik', 'ke' => 'Rusak', 'qty' => '1'],
                ['tanggal' => '2026-04-07', 'barang' => 'Spidol Hitam', 'dari' => 'Kurang Baik', 'ke' => 'Baik', 'qty' => '2'],
            ],
        ]);
    }

    public function tambahStokOpname()
    {
        return view('pages.stok-opname-tambah', [
            'judul' => 'Tambah Stok Opname',
            'barangPilihan' => ['Spidol Hitam', 'Buku Tulis', 'Kertas A4', 'Penghapus', 'Map Dokumen'],
            'stokSaatIni' => [
                'baik' => 18,
                'kurang' => 2,
                'rusak' => 1,
            ],
        ]);
    }

    public function logAudit()
    {
        return view('pages.log-audit', [
            'judul' => 'Log Edit',
            'data' => [
                ['tanggal' => '2026-04-11 09:12', 'jenis' => 'Barang', 'nama' => 'Spidol Hitam', 'kolom' => 'Stok Baik', 'data_lama' => '8', 'data_baru' => '12'],
                ['tanggal' => '2026-04-11 08:40', 'jenis' => 'Barang Masuk', 'nama' => 'Buku Tulis', 'kolom' => 'Tanggal', 'data_lama' => '2026-04-10', 'data_baru' => '2026-04-11'],
                ['tanggal' => '2026-04-10 16:15', 'jenis' => 'Barang Keluar', 'nama' => 'Buku Tulis', 'kolom' => 'Qty', 'data_lama' => '4', 'data_baru' => '6'],
                ['tanggal' => '2026-04-10 14:05', 'jenis' => 'Stok Opname', 'nama' => 'Penghapus', 'kolom' => 'Dari', 'data_lama' => 'Baik', 'data_baru' => 'Rusak'],
                ['tanggal' => '2026-04-09 11:20', 'jenis' => 'Kategori', 'nama' => 'ATK', 'kolom' => 'Nama Kategori', 'data_lama' => 'ATK Lama', 'data_baru' => 'ATK'],
            ],
        ]);
    }

    public function logHapus()
    {
        return view('pages.log-hapus', [
            'judul' => 'Log Hapus',
            'data' => [
                ['tanggal' => '2026-04-12 15:10', 'jenis' => 'Barang', 'data' => 'Spidol Hitam'],
                ['tanggal' => '2026-04-12 13:42', 'jenis' => 'Barang Masuk', 'data' => 'Buku Tulis'],
                ['tanggal' => '2026-04-11 10:25', 'jenis' => 'Kategori', 'data' => 'Penghapus'],
            ],
        ]);
    }

    public function laporan()
    {
        return view('pages.laporan', [
            'judul' => 'Laporan',
            'ringkasan' => [
                ['label' => 'Total Barang Masuk', 'nilai' => '132'],
                ['label' => 'Total Barang Keluar', 'nilai' => '47'],
                ['label' => 'Total Dana Keluar', 'nilai' => 'Rp 5.250.000'],
            ],
        ]);
    }
}
