<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\DetailBarangMasuk;
use App\Models\DetailPenarikan;
use App\Models\Kategori;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use App\Support\LogEditHelper;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BarangController extends Controller
{
    public function index(Request $request): View
    {
        $detailId = (int) $request->input('detail', 0);
        $detailBarang = null;
        $latestBarangMasuk = null;
        $latestBarangKeluar = null;

        if ($detailId > 0) {
            $detailBarang = Barang::with('kategori')->findOrFail($detailId);

            $latestBarangMasuk = DetailBarangMasuk::query()
                ->with(['barangMasuk.requester'])
                ->where('barang_id', $detailId)
                ->whereHas('barangMasuk', fn ($q) => $q->whereNull('deleted_at'))
                ->orderByDesc('barang_masuk_id')
                ->first();

            $latestBarangKeluar = DetailPenarikan::query()
                ->with(['penarikan.requester'])
                ->where('barang_id', $detailId)
                ->whereHas('penarikan', fn ($q) => $q->whereNull('deleted_at'))
                ->orderByDesc('barang_keluar_id')
                ->first();
        }

        return view('pages.barang', [
            'judul' => 'Barang',
            'data' => $this->filteredQuery($request)->paginate(20)->withQueryString(),
            'daftarBarang' => Barang::query()
                ->with('kategori')
                ->orderBy('nama_barang')
                ->get(['id', 'nama_barang', 'kategori_id', 'stok_baik', 'stok_kurang_baik', 'stok_rusak']),
            'daftarKategori' => Kategori::query()
                ->whereNull('deleted_at')
                ->withCount('barangAktif')
                ->orderBy('nama_kategori')
                ->get(['nama_kategori', 'id'])
                ->map(fn($k) => (object)[
                    'id' => $k->id,
                    'nama_kategori' => $k->nama_kategori,
                    'barang_count' => $k->barang_aktif_count
                ]),
            'kategori' => Kategori::query()->orderBy('nama_kategori')->get(),
            'kategoriTerpilih' => trim((string) $request->input('kategori_nama', '')),
            'detailId' => $detailId,
            'detailBarang' => $detailBarang,
            'latestBarangMasuk' => $latestBarangMasuk,
            'latestBarangKeluar' => $latestBarangKeluar,
        ]);
    }

    public function exportDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        $rows = $this->exportRows($request);

        return $docx->download('Laporan Barang', ['No', 'Tanggal', 'Nama Barang', 'Kategori', 'Baik', 'Kurang Baik', 'Rusak', 'Total'], $rows, 'barang-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        return $pdf->download('Laporan Barang', ['No', 'Tanggal', 'Nama Barang', 'Kategori', 'Baik', 'Kurang Baik', 'Rusak', 'Total'], $this->exportRows($request), 'barang-' . now()->format('Ymd-His'));
    }

    public function tambah(Request $request): RedirectResponse
    {
        return redirect()->route('barang', array_filter([
            'open_form' => 1,
            'kategori_nama' => trim((string) $request->input('kategori_nama', '')),
        ], fn ($value) => filled($value)));
    }

    public function simpan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kategori_nama' => ['nullable', 'string', 'max:50', 'not_regex:/[<>]/'],
            'nama_barang' => ['required', 'string', 'max:80', 'not_regex:/[<>]/'],
            'tanggal' => ['required', 'date_format:Y-m-d H:i'],
            'aksi_lanjut' => ['nullable', 'string'],
        ], [
            'kategori_nama.not_regex' => 'Kategori tidak boleh memakai karakter < atau >.',
            'nama_barang.not_regex' => 'Nama barang tidak boleh memakai karakter < atau >.',
        ]);

        $kategoriNama = trim((string) ($validated['kategori_nama'] ?? ''));
        $namaBarang = trim($validated['nama_barang']);
        $kategori = null;

        if ($this->namaBarangSudahAda($namaBarang)) {
            return back()
                ->withInput()
                ->withErrors(['nama_barang' => 'Nama barang sudah ada.']);
        }

        if ($kategoriNama !== '') {
            $kategori = Kategori::query()
                ->whereNull('deleted_at')
                ->where('nama_kategori', $kategoriNama)
                ->first();

            if (!$kategori) {
                return back()
                    ->withInput()
                    ->withErrors(['kategori_nama' => 'Kategori tidak ditemukan. Kosongkan jika belum ada kategori.']);
            }
        }

        $barang = Barang::create([
            'kategori_id' => $kategori?->id,
            'nama_barang' => $namaBarang,
            'created_at' => Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal'], config('app.timezone')),
        ]);

        LogEditHelper::catatAksi([
            'nama_tabel' => 'barang',
            'data_id' => $barang->id,
            'nama_data' => $barang->nama_barang,
            'aksi' => 'CREATE',
            'catatan' => 'Barang baru ditambahkan.',
        ]);

        if (($validated['aksi_lanjut'] ?? '') === 'tambah_stok') {
            return redirect()
                ->route('barang-masuk', [
                    'open_form' => 1,
                    'barang_nama' => $barang->nama_barang,
                ])
                ->with('success', 'Barang berhasil ditambahkan. Silakan lanjut tambah stok.');
        }

        return redirect()->route('barang')->with('success', 'Barang berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        return view('pages.barang-edit', [
            'judul' => 'Edit Barang',
            'barang' => Barang::with('kategori')->findOrFail($id),
            'kategori' => Kategori::query()->orderBy('nama_kategori')->get(),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'kategori_nama' => ['nullable', 'string', 'max:50', 'not_regex:/[<>]/'],
            'nama_barang' => ['required', 'string', 'max:80', 'not_regex:/[<>]/'],
            'tanggal' => ['required', 'date_format:Y-m-d H:i'],
        ], [
            'kategori_nama.not_regex' => 'Kategori tidak boleh memakai karakter < atau >.',
            'nama_barang.not_regex' => 'Nama barang tidak boleh memakai karakter < atau >.',
        ]);

        $barang = Barang::with('kategori')->findOrFail($id);
        $kategoriNama = trim((string) ($validated['kategori_nama'] ?? ''));
        $kategori = null;

        if ($kategoriNama !== '') {
            $kategori = Kategori::query()
                ->whereNull('deleted_at')
                ->where('nama_kategori', $kategoriNama)
                ->first();

            if (!$kategori) {
                return back()
                    ->withInput()
                    ->withErrors(['kategori_nama' => 'Kategori tidak ditemukan. Kosongkan jika belum ada kategori.']);
            }
        }

        $namaLama = $barang->nama_barang;
        $kategoriLama = $barang->kategori?->nama_kategori ?? '-';
        $tanggalLama = optional($barang->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i');
        $namaBaru = trim($validated['nama_barang']);
        $kategoriBaru = $kategori?->nama_kategori ?? '-';

        if ($this->namaBarangSudahAda($namaBaru, $barang->id)) {
            return back()
                ->withInput()
                ->withErrors(['nama_barang' => 'Nama barang sudah ada.']);
        }
        $tanggalBaruCarbon = Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal'], config('app.timezone'));
        $tanggalBaru = $tanggalBaruCarbon->format('d/m/Y H:i');

        $barang->update([
            'kategori_id' => $kategori?->id,
            'nama_barang' => $namaBaru,
            'created_at' => $tanggalBaruCarbon,
        ]);

        LogEditHelper::catatPerubahan([
            'nama_tabel' => 'barang',
            'data_id' => $barang->id,
            'nama_data' => $namaBaru,
        ], [
            ['kolom' => 'Nama Barang', 'lama' => $namaLama, 'baru' => $namaBaru],
            ['kolom' => 'Kategori', 'lama' => $kategoriLama, 'baru' => $kategoriBaru],
            ['kolom' => 'Tanggal', 'lama' => $tanggalLama, 'baru' => $tanggalBaru],
        ]);

        if ($request->input('redirect_to') === 'inline') {
            return redirect()->route('barang', ['detail' => $barang->id])->with('success', 'Barang berhasil diperbarui.');
        }

        return redirect()->route('barang')->with('success', 'Barang berhasil diperbarui.');
    }

    public function hapus(int $id): RedirectResponse
    {
        $barang = Barang::findOrFail($id);
        $namaBarang = $barang->nama_barang;
        $barang->delete();

        LogEditHelper::catatAksi([
            'nama_tabel' => 'barang',
            'data_id' => $barang->id,
            'nama_data' => $namaBarang,
            'aksi' => 'DELETE',
        ]);

        return redirect()->route('barang')->with('success', 'Barang berhasil dihapus.');
    }

    public function hapusMassal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:barang,id'],
        ], [
            'ids.required' => 'Pilih minimal satu barang untuk dihapus.',
            'ids.min' => 'Pilih minimal satu barang untuk dihapus.',
        ]);

        $barangList = Barang::query()
            ->whereIn('id', $validated['ids'])
            ->get();

        foreach ($barangList as $barang) {
            $namaBarang = $barang->nama_barang;
            $barang->delete();

            LogEditHelper::catatAksi([
                'nama_tabel' => 'barang',
                'data_id' => $barang->id,
                'nama_data' => $namaBarang,
                'aksi' => 'DELETE',
                'catatan' => 'Hapus massal barang.',
            ]);
        }

        return redirect()->route('barang')->with('success', $barangList->count() . ' barang berhasil dihapus.');
    }

    public function pulihkan(int $id): RedirectResponse
    {
        $barang = Barang::onlyTrashed()->findOrFail($id);

        if ($this->namaBarangSudahAda($barang->nama_barang)) {
            return redirect()->route('barang')->withErrors(['global' => 'Barang tidak bisa dipulihkan karena nama barang sudah dipakai data aktif.']);
        }

        $barang->restore();

        LogEditHelper::catatAksi([
            'nama_tabel' => 'barang',
            'data_id' => $barang->id,
            'nama_data' => $barang->nama_barang,
            'aksi' => 'RESTORE',
        ]);

        return redirect()->route('barang')->with('success', 'Barang berhasil dipulihkan.');
    }

    private function namaBarangSudahAda(string $namaBarang, ?int $abaikanId = null): bool
    {
        return Barang::query()
            ->whereNull('deleted_at')
            ->whereRaw('LOWER(nama_barang) = ?', [mb_strtolower($namaBarang)])
            ->when($abaikanId, fn ($query) => $query->whereKeyNot($abaikanId))
            ->exists();
    }

    private function exportRows(Request $request): array
    {
        return $this->filteredQuery($request)->get()->map(function (Barang $barang, int $index) {
            return [
                $index + 1,
                optional($barang->created_at)->format('d/m/Y H:i'),
                $barang->nama_barang,
                $barang->kategori?->nama_kategori ?? '-',
                $barang->stok_baik,
                $barang->stok_kurang_baik,
                $barang->stok_rusak,
                $barang->total_stok,
            ];
        })->all();
    }

    private function filteredQuery(Request $request)
    {
        $requestedSort = (string) $request->get('stok_jenis', 'tanggal');
        if ($requestedSort === 'semua') {
            $requestedSort = 'tanggal';
        }

        $stokJenis = in_array($requestedSort, ['tanggal', 'nama_barang', 'stok_baik', 'stok_kurang_baik', 'stok_rusak'], true)
            ? $requestedSort
            : 'tanggal';

        $sortDirection = $request->get('arah', 'asc') === 'desc' ? 'desc' : 'asc';
        $manualStokSort = $request->has('arah') || $stokJenis !== 'tanggal';
        $totalStokExpression = '(stok_baik + stok_kurang_baik + stok_rusak)';

        $stokTipe = (string) $request->input('stok_tipe', 'stok_total');
        $stokTipe = in_array($stokTipe, ['stok_total', 'stok_baik', 'stok_kurang_baik', 'stok_rusak'], true)
            ? $stokTipe
            : 'stok_total';

        $query = Barang::query()
            ->with('kategori')
            ->select('barang.*')
            ->selectRaw($totalStokExpression . ' as total_stok');

        if ($request->filled('cari')) {
            $query->where('nama_barang', 'like', '%' . trim((string) $request->input('cari')) . '%');
        }

        $kategoriIds = collect((array) $request->input('kategori_ids', []))
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($kategoriIds->isNotEmpty()) {
            $query->whereIn('kategori_id', $kategoriIds->all());
        } elseif ($request->filled('kategori')) {
            $query->whereHas('kategori', function ($kategoriQuery) use ($request) {
                $kategoriQuery->where('nama_kategori', 'like', '%' . trim((string) $request->input('kategori')) . '%');
            });
        }

        if ($request->filled('mulai')) {
            $query->whereDate('created_at', '>=', $request->input('mulai'));
        }

        if ($request->filled('selesai')) {
            $query->whereDate('created_at', '<=', $request->input('selesai'));
        }

        if ($request->filled('stok_min')) {
            $min = (int) $request->input('stok_min');
            if ($stokTipe === 'stok_total') {
                $query->whereRaw($totalStokExpression . ' >= ?', [$min]);
            } else {
                $query->where($stokTipe, '>=', $min);
            }
        }

        if ($request->filled('stok_max')) {
            $max = (int) $request->input('stok_max');
            if ($stokTipe === 'stok_total') {
                $query->whereRaw($totalStokExpression . ' <= ?', [$max]);
            } else {
                $query->where($stokTipe, '<=', $max);
            }
        }

        if ($manualStokSort) {
            if ($stokJenis === 'tanggal') {
                return $query->orderBy('created_at', $sortDirection)->orderBy('id', $sortDirection);
            }

            if ($stokJenis === 'nama_barang') {
                return $query->orderBy('nama_barang', $sortDirection)->orderBy('id', $sortDirection);
            }

            $query->orderBy($stokJenis, $sortDirection);
        }

        return $query->orderByDesc('created_at')->orderByDesc('id');
    }
}
