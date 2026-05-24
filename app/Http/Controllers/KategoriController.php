<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\Kategori;
use App\Models\Penarikan;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use App\Support\LogEditHelper;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KategoriController extends Controller
{
    public function index(Request $request): View
    {
        $detailKategori = null;
        $detailViewData = [];
        $detailId = (int) $request->input('detail', 0);

        if ($detailId > 0) {
            $detailKategori = Kategori::find($detailId);

            if ($detailKategori) {
                [, $detailViewData] = $this->detailViewData($detailId);
            }
        }

        $daftarKategori = Kategori::query()
            ->whereNull('deleted_at')
            ->withCount('barangAktif')
            ->orderBy('nama_kategori')
            ->get(['nama_kategori', 'id'])
            ->map(fn($k) => (object)[
                'nama_kategori' => $k->nama_kategori,
                'barang_count' => $k->barang_aktif_count
            ]);

        return view('pages.kategori', array_merge([
            'judul' => 'Kategori',
            'data' => $this->filteredKategori($request),
            'detailId' => $detailId,
            'detailKategori' => $detailKategori,
            'daftarKategori' => $daftarKategori,
        ], $detailViewData));
    }

    public function exportDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        return $docx->download(
            'Laporan Kategori',
            ['No', 'Tanggal', 'Nama Kategori', 'Jumlah Barang'],
            $this->exportRows($request),
            'kategori-' . now()->format('Ymd-His'),
            ['Filter' => $this->activeFilterSummary($request)]
        );
    }

    public function exportPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        return $pdf->download(
            'Laporan Kategori',
            ['No', 'Tanggal', 'Nama Kategori', 'Jumlah Barang'],
            $this->exportRows($request),
            'kategori-' . now()->format('Ymd-His'),
            ['Filter' => $this->activeFilterSummary($request)]
        );
    }

    private function exportRows(Request $request): array
    {
        return $this->filteredKategori($request)->map(function ($item, $index) {
            return [
                $index + 1,
                optional($item->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i'),
                $item->nama_kategori,
                $item->barang_aktif_count,
            ];
        })->toArray();
    }

    private function activeFilterSummary(Request $request): string
    {
        $parts = [];

        if ($request->filled('cari')) {
            $parts[] = 'Cari: ' . trim((string) $request->input('cari'));
        }
        if ($request->filled('stok_min')) {
            $parts[] = 'Stok Min: ' . (int) $request->input('stok_min');
        }
        if ($request->filled('stok_max')) {
            $parts[] = 'Stok Max: ' . (int) $request->input('stok_max');
        }
        if ($request->filled('mulai')) {
            $parts[] = 'Mulai: ' . (string) $request->input('mulai');
        }
        if ($request->filled('selesai')) {
            $parts[] = 'Selesai: ' . (string) $request->input('selesai');
        }

        return empty($parts) ? 'No filter' : implode(' | ', $parts);
    }

    private function filteredKategori(Request $request)
    {
        $query = Kategori::query()->withCount('barangAktif');

        if ($request->filled('cari')) {
            $query->where('nama_kategori', 'like', '%' . trim($request->string('cari')) . '%');
        }

        if ($request->filled('mulai')) {
            $query->whereDate('created_at', '>=', $request->input('mulai'));
        }

        if ($request->filled('selesai')) {
            $query->whereDate('created_at', '<=', $request->input('selesai'));
        }

        if ($request->filled('stok_min')) {
            $query->having('barang_aktif_count', '>=', (int) $request->stok_min);
        }

        if ($request->filled('stok_max')) {
            $query->having('barang_aktif_count', '<=', (int) $request->stok_max);
        }

        $sort = $request->get('sort', 'tanggal');
        $sort = $sort === 'terbaru' ? 'tanggal' : $sort;
        $sortDirection = $request->get('arah', 'desc') === 'desc' ? 'desc' : 'asc';

        if ($sort === 'jumlah_barang') {
            $query->orderBy('barang_aktif_count', $sortDirection)->orderBy('id');
        } elseif ($sort === 'nama_kategori') {
            $query->orderBy('nama_kategori', $sortDirection)->orderBy('id');
        } else {
            $query->orderBy('created_at', $sortDirection)->orderBy('id', $sortDirection);
        }

        return $query->paginate(20)->withQueryString();
    }

    public function tambah(): RedirectResponse
    {
        return redirect()->route('kategori', [
            'open_form' => 1,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:50', 'not_regex:/[<>]/'],
            'tanggal' => ['required', 'date_format:Y-m-d H:i'],
            'aksi_lanjut' => ['nullable', 'string'],
        ], [
            'nama_kategori.not_regex' => 'Nama kategori tidak boleh memakai karakter < atau >.',
        ]);

        $namaKategori = trim($validated['nama_kategori']);

        if ($this->namaKategoriSudahAda($namaKategori)) {
            return back()
                ->withInput()
                ->withErrors(['nama_kategori' => 'Nama kategori sudah ada.']);
        }

        $kategori = Kategori::create([
            'nama_kategori' => $namaKategori,
            'created_at' => Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal'], config('app.timezone')),
        ]);

        LogEditHelper::catatAksi([
            'nama_tabel' => 'kategori',
            'data_id' => $kategori->id,
            'nama_data' => $kategori->nama_kategori,
            'aksi' => 'CREATE',
            'catatan' => 'Kategori baru ditambahkan.',
        ]);

        if (($validated['aksi_lanjut'] ?? '') === 'tambah_barang') {
            return redirect()
                ->route('barang', ['open_form' => 1, 'kategori_nama' => $kategori->nama_kategori])
                ->with('success', 'Kategori berhasil ditambahkan. Silakan lanjut tambah barang.');
        }

        return redirect()->route('kategori')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function detail(int $id): View
    {
        [$kategori, $detailViewData] = $this->detailViewData($id);

        return view('pages.kategori-detail', array_merge([
            'judul' => 'Detail Kategori',
            'kategori' => $kategori,
        ], $detailViewData));
    }

    public function edit(int $id): View
    {
        return view('pages.kategori-edit', [
            'judul' => 'Edit Kategori',
            'kategori' => Kategori::findOrFail($id),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:50', 'not_regex:/[<>]/'],
            'tanggal' => ['required', 'date_format:Y-m-d H:i'],
        ], [
            'nama_kategori.not_regex' => 'Nama kategori tidak boleh memakai karakter < atau >.',
        ]);

        $kategori = Kategori::findOrFail($id);
        $namaLama = $kategori->nama_kategori;
        $tanggalLama = optional($kategori->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i');
        $namaBaru = trim($validated['nama_kategori']);
        $tanggalBaruCarbon = Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal'], config('app.timezone'));
        $tanggalBaru = $tanggalBaruCarbon->format('d/m/Y H:i');

        if ($this->namaKategoriSudahAda($namaBaru, $kategori->id)) {
            return back()
                ->withInput()
                ->withErrors(['nama_kategori' => 'Nama kategori sudah ada.']);
        }

        $kategori->update([
            'nama_kategori' => $namaBaru,
            'created_at' => $tanggalBaruCarbon,
        ]);

        LogEditHelper::catatPerubahan([
            'nama_tabel' => 'kategori',
            'data_id' => $kategori->id,
            'nama_data' => $kategori->nama_kategori,
        ], [
            [
                'kolom' => 'Nama Kategori',
                'lama' => $namaLama,
                'baru' => $namaBaru,
            ],
            [
                'kolom' => 'Tanggal',
                'lama' => $tanggalLama,
                'baru' => $tanggalBaru,
            ],
        ]);

        if ($request->input('redirect_to') === 'detail') {
            return redirect()->route('kategori.detail', $kategori->id)->with('success', 'Kategori berhasil diperbarui.');
        }

        if ($request->input('redirect_to') === 'inline') {
            return redirect()->route('kategori', ['detail' => $kategori->id])->with('success', 'Kategori berhasil diperbarui.');
        }

        return redirect()->route('kategori')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function hapus(Request $request, int $id): RedirectResponse
    {
        $kategori = Kategori::findOrFail($id);
        $hapusBarang = $request->boolean('hapus_barang', true);

        if ($hapusBarang) {
            $jumlahBarang = $this->hapusKategoriBesertaBarang($kategori);
            $pesan = 'Kategori berhasil dihapus.';
            if ($jumlahBarang > 0) {
                $pesan .= ' ' . $jumlahBarang . ' barang dalam kategori ini juga dihapus.';
            }

            return redirect()->route('kategori')->with('success', $pesan);
        }

        $jumlahBarang = DB::transaction(function () use ($kategori) {
            $barangList = $kategori->barangAktif()->get();
            $jumlah = $barangList->count();

            foreach ($barangList as $barang) {
                $barang->update(['kategori_id' => null]);

                LogEditHelper::catatPerubahan([
                    'nama_tabel' => 'barang',
                    'data_id' => $barang->id,
                    'nama_data' => $barang->nama_barang,
                    'catatan' => 'Kategori dihapus tanpa menghapus barang.',
                ], [[
                    'kolom' => 'Kategori',
                    'lama' => $kategori->nama_kategori,
                    'baru' => 'Tanpa Kategori',
                ]]);
            }

            $namaKategori = $kategori->nama_kategori;
            $kategori->delete();

            LogEditHelper::catatAksi([
                'nama_tabel' => 'kategori',
                'data_id' => $kategori->id,
                'nama_data' => $namaKategori,
                'aksi' => 'DELETE',
                'catatan' => 'Kategori dihapus tanpa menghapus barang di dalamnya.',
            ]);

            return $jumlah;
        });

        $pesan = 'Kategori berhasil dihapus tanpa menghapus barang.';
        if ($jumlahBarang > 0) {
            $pesan .= ' ' . $jumlahBarang . ' barang dipindahkan ke tanpa kategori.';
        }

        return redirect()->route('kategori')->with('success', $pesan);
    }

    public function hapusMassal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:kategori,id'],
            'visible_ids' => ['required', 'array', 'min:1'],
            'visible_ids.*' => ['integer', 'exists:kategori,id'],
        ], [
            'ids.required' => 'Pilih minimal satu kategori untuk dihapus.',
            'ids.min' => 'Pilih minimal satu kategori untuk dihapus.',
            'visible_ids.required' => 'Data halaman aktif belum terbaca. Refresh halaman lalu coba lagi.',
        ]);

        $idsHalamanAktif = collect($validated['visible_ids'])->map(fn ($id) => (int) $id)->unique();
        $idsDipilih = collect($validated['ids'])
            ->map(fn ($id) => (int) $id)
            ->intersect($idsHalamanAktif)
            ->values();

        if ($idsDipilih->isEmpty()) {
            return back()->withErrors(['ids' => 'Pilih minimal satu kategori pada halaman pagination aktif.']);
        }

        $kategoriList = Kategori::query()
            ->whereIn('id', $idsDipilih->all())
            ->get();

        $hapusBarang = $request->boolean('hapus_barang', true);
        $terhapus = 0;
        $barangTerdampak = 0;

        foreach ($kategoriList as $kategori) {
            if ($hapusBarang) {
                $barangTerdampak += $this->hapusKategoriBesertaBarang($kategori, 'Hapus massal kategori.');
            } else {
                $barangTerdampak += $this->hapusKategoriTanpaBarang($kategori, 'Hapus massal kategori tanpa menghapus barang.');
            }
            $terhapus++;
        }

        $pesan = $terhapus . ' kategori berhasil dihapus.';
        if ($barangTerdampak > 0) {
            $pesan .= $hapusBarang
                ? ' ' . $barangTerdampak . ' barang dalam kategori terpilih juga dihapus.'
                : ' ' . $barangTerdampak . ' barang dipindahkan ke tanpa kategori.';
        }

        return redirect()->route('kategori')->with('success', $pesan);
    }

    private function hapusKategoriTanpaBarang(Kategori $kategori, string $catatan = 'Kategori dihapus tanpa menghapus barang di dalamnya.'): int
    {
        return DB::transaction(function () use ($kategori, $catatan) {
            $barangList = $kategori->barangAktif()->get();
            $jumlah = $barangList->count();

            foreach ($barangList as $barang) {
                $barang->update(['kategori_id' => null]);

                LogEditHelper::catatPerubahan([
                    'nama_tabel' => 'barang',
                    'data_id' => $barang->id,
                    'nama_data' => $barang->nama_barang,
                    'catatan' => $catatan,
                ], [[
                    'kolom' => 'Kategori',
                    'lama' => $kategori->nama_kategori,
                    'baru' => 'Tanpa Kategori',
                ]]);
            }

            $namaKategori = $kategori->nama_kategori;
            $kategori->delete();

            LogEditHelper::catatAksi([
                'nama_tabel' => 'kategori',
                'data_id' => $kategori->id,
                'nama_data' => $namaKategori,
                'aksi' => 'DELETE',
                'catatan' => $catatan,
            ]);

            return $jumlah;
        });
    }

    private function hapusKategoriBesertaBarang(Kategori $kategori, string $catatan = 'Kategori dihapus beserta barang di dalamnya.'): int
    {
        return DB::transaction(function () use ($kategori, $catatan) {
            $barangList = $kategori->barangAktif()->get();

            foreach ($barangList as $barang) {
                $namaBarang = $barang->nama_barang;
                $barang->delete();

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'barang',
                    'data_id' => $barang->id,
                    'nama_data' => $namaBarang,
                    'aksi' => 'DELETE',
                    'catatan' => 'Terhapus karena kategori "' . $kategori->nama_kategori . '" dihapus.',
                ]);
            }

            $namaKategori = $kategori->nama_kategori;
            $kategori->delete();

            LogEditHelper::catatAksi([
                'nama_tabel' => 'kategori',
                'data_id' => $kategori->id,
                'nama_data' => $namaKategori,
                'aksi' => 'DELETE',
                'catatan' => $catatan,
            ]);

            return $barangList->count();
        });
    }

    private function namaKategoriSudahAda(string $namaKategori, ?int $abaikanId = null): bool
    {
        return Kategori::query()
            ->whereNull('deleted_at')
            ->whereRaw('LOWER(nama_kategori) = ?', [mb_strtolower($namaKategori)])
            ->when($abaikanId, fn ($query) => $query->whereKeyNot($abaikanId))
            ->exists();
    }

    private function detailViewData(int $id): array
    {
        $kategori = Kategori::findOrFail($id);
        $barangList = Barang::query()
            ->where('kategori_id', $kategori->id)
            ->orderBy('nama_barang')
            ->get();

        $barangIds = $barangList->pluck('id')->filter()->values();

        $riwayatBarangMasuk = collect();
        $riwayatBarangKeluar = collect();

        if ($barangIds->isNotEmpty()) {
            $riwayatBarangMasuk = BarangMasuk::query()
                ->with(['detail.barang'])
                ->whereHas('detail', function ($query) use ($barangIds) {
                    $query->whereIn('barang_id', $barangIds);
                })
                ->orderByDesc('tanggal_masuk')
                ->get()
                ->map(function (BarangMasuk $transaksi) use ($barangIds) {
                    $detailKategori = $transaksi->detail
                        ->whereIn('barang_id', $barangIds)
                        ->values();

                    return [
                        'id' => $transaksi->id,
                        'tanggal' => optional($transaksi->tanggal_masuk)?->timezone(config('app.timezone'))->format('d/m/Y H:i'),
                        'sumber' => $transaksi->sumber,
                        'dana_keluar' => $transaksi->dana_keluar,
                        'barang' => $detailKategori->pluck('barang.nama_barang')->filter()->unique()->implode(', '),
                        'total_qty' => $detailKategori->sum(function ($detail) {
                            return (int) $detail->jumlah_baik + (int) $detail->jumlah_kurang_baik + (int) $detail->jumlah_rusak;
                        }),
                    ];
                });

            $riwayatBarangKeluar = Penarikan::query()
                ->with(['detail.barang'])
                ->whereHas('detail', function ($query) use ($barangIds) {
                    $query->whereIn('barang_id', $barangIds);
                })
                ->orderByDesc('tanggal_keluar')
                ->get()
                ->map(function (Penarikan $transaksi) use ($barangIds) {
                    $detailKategori = $transaksi->detail
                        ->whereIn('barang_id', $barangIds)
                        ->values();

                    return [
                        'id' => $transaksi->id,
                        'tanggal' => optional($transaksi->tanggal_keluar)?->timezone(config('app.timezone'))->format('d/m/Y H:i'),
                        'status' => $transaksi->status,
                        'ulasan' => $transaksi->ulasan,
                        'barang' => $detailKategori->pluck('barang.nama_barang')->filter()->unique()->implode(', '),
                        'total_qty' => $detailKategori->sum(function ($detail) {
                            return (int) $detail->jumlah_baik + (int) $detail->jumlah_kurang_baik + (int) $detail->jumlah_rusak;
                        }),
                    ];
                });
        }

        return [$kategori, [
            'kategori' => $kategori,
            'barangList' => $barangList,
            'riwayatBarangMasuk' => $riwayatBarangMasuk,
            'riwayatBarangKeluar' => $riwayatBarangKeluar,
        ]];
    }

    public function pulihkan(int $id): RedirectResponse
    {
        $kategori = Kategori::onlyTrashed()->findOrFail($id);
        $kategori->restore();

        LogEditHelper::catatAksi([
            'nama_tabel' => 'kategori',
            'data_id' => $kategori->id,
            'nama_data' => $kategori->nama_kategori,
            'aksi' => 'RESTORE',
        ]);

        return redirect()->route('kategori')->with('success', 'Kategori berhasil dipulihkan.');
    }
}
