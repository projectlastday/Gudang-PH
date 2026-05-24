<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\StokOpname;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use App\Support\LogEditHelper;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StokOpnameController extends Controller
{
    private const KONDISI = [
        'baik' => 'Baik',
        'kurang_baik' => 'Kurang Baik',
        'rusak' => 'Rusak',
    ];

    public function index(Request $request): View
    {
        $kondisiDariDipilih = $this->kondisiDipilih($request, 'kondisi_dari');
        $kondisiKeDipilih = $this->kondisiDipilih($request, 'kondisi_ke');
        $detailId = (int) $request->input('detail', 0);
        $detailTransaksi = null;
        $showInlineForm = ($request->boolean('open_form') || $this->hasFormErrors()) && $detailId <= 0;

        $riwayat = $this->filteredQuery($request, $kondisiDariDipilih, $kondisiKeDipilih)
            ->paginate(25)
            ->withQueryString();

        $daftarBarang = Barang::query()
            ->with('kategori')
            ->whereNull('deleted_at')
            ->orderBy('nama_barang')
            ->get();

        $barangList = collect();
        $barangTerpilih = null;
        $detailBarangList = collect();
        $detailBarangTerpilih = null;

        if ($showInlineForm) {
            $barangList = $daftarBarang;
            $barangIdTerpilih = (int) old('barang_id', $request->input('barang_id'));
            $barangNamaTerpilih = trim((string) old('barang_nama', $request->input('barang_nama', '')));

            $barangTerpilih = $barangList->firstWhere('id', $barangIdTerpilih);

            if (! $barangTerpilih && $barangNamaTerpilih !== '') {
                $barangTerpilih = $barangList->firstWhere('nama_barang', $barangNamaTerpilih);
            }
        }

        if ($detailId > 0) {
            $detailTransaksi = StokOpname::query()->with('barang')->findOrFail($detailId);
            $detailBarangList = Barang::query()->whereNull('deleted_at')->orderBy('nama_barang')->get();
            $detailBarangTerpilih = $detailBarangList->firstWhere('id', (int) old('barang_id', $detailTransaksi->barang_id))
                ?? $detailBarangList->firstWhere('id', $detailTransaksi->barang_id)
                ?? $detailBarangList->first();
        }

        return view('pages.stok-opname', [
            'judul' => 'Stok Opname',
            'riwayat' => $riwayat,
            'daftarBarang' => $daftarBarang->map(fn($b) => (object)[
                'id' => $b->id,
                'nama' => $b->nama_barang,
                'meta' => "B:{$b->stok_baik} · KB:{$b->stok_kurang_baik} · R:{$b->stok_rusak}",
                'kategori_nama' => $b->kategori?->nama_kategori,
                'kategori_id' => $b->kategori_id,
            ]),
            'daftarKategori' => DB::table('stok_opname')
                ->join('barang', 'stok_opname.barang_id', '=', 'barang.id')
                ->join('kategori', 'barang.kategori_id', '=', 'kategori.id')
                ->select('kategori.nama_kategori as nama', DB::raw('SUM(COALESCE(stok_opname.jumlah, 0)) as total_barang'))
                ->whereNull('stok_opname.deleted_at')
                ->whereNull('barang.deleted_at')
                ->whereNull('kategori.deleted_at')
                ->groupBy('kategori.nama_kategori')
                ->orderBy('kategori.nama_kategori')
                ->get()
                ->map(fn($k) => (object)[
                    'nama' => $k->nama,
                    'meta' => $k->total_barang . ' stok opname',
                ]),
            'daftarKondisi' => self::KONDISI,
            'kondisiDariDipilih' => $kondisiDariDipilih,
            'kondisiKeDipilih' => $kondisiKeDipilih,
            'barangList' => $barangList,
            'barangTerpilih' => $barangTerpilih,
            'showInlineForm' => $showInlineForm,
            'detailId' => $detailId,
            'detailTransaksi' => $detailTransaksi,
            'detailBarangList' => $detailBarangList,
            'detailBarangTerpilih' => $detailBarangTerpilih,
        ]);
    }

    public function exportDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        return $docx->download('Laporan Stok Opname', ['No', 'Tanggal', 'Barang', 'Dari Kondisi', 'Ke Kondisi', 'Jumlah'], $this->exportRows($request), 'stok-opname-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        return $pdf->download('Laporan Stok Opname', ['No', 'Tanggal', 'Barang', 'Dari Kondisi', 'Ke Kondisi', 'Jumlah'], $this->exportRows($request), 'stok-opname-' . now()->format('Ymd-His'));
    }

    private function exportRows(Request $request): array
    {
        $kondisiDariDipilih = $this->kondisiDipilih($request, 'kondisi_dari');
        $kondisiKeDipilih = $this->kondisiDipilih($request, 'kondisi_ke');

        return $this->filteredQuery($request, $kondisiDariDipilih, $kondisiKeDipilih)->get()->map(function (StokOpname $item, int $index) {
            return [
                $index + 1,
                optional($item->tanggal_stok_opname)->format('d/m/Y H:i'),
                $item->barang?->nama_barang ?? '-',
                str($item->dari_kondisi)->replace('_', ' ')->title(),
                str($item->ke_kondisi)->replace('_', ' ')->title(),
                $item->qty,
            ];
        })->all();
    }

    public function tambah(Request $request): RedirectResponse
    {
        return redirect()->route('stok-opname', [
            'open_form' => 1,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $validated = $this->validateStokOpname($request);

        DB::transaction(function () use ($validated) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($validated['barang_id']);
            $this->pastikanStokCukupDanKondisiValid($barang, $validated);
            $this->terapkanMutasi($barang, $validated['dari_kondisi'], $validated['ke_kondisi'], (int) $validated['qty']);

            $stokOpname = StokOpname::create([
                'barang_id' => $validated['barang_id'],
                'tanggal_stok_opname' => Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal_stok_opname'], config('app.timezone')),
                'dari_kondisi' => $validated['dari_kondisi'],
                'ke_kondisi' => $validated['ke_kondisi'],
                'jumlah' => (int) $validated['qty'],
            ]);

            LogEditHelper::catatAksi([
                'nama_tabel' => 'stok_opname',
                'data_id' => $stokOpname->id,
                'nama_data' => $barang->nama_barang,
                'aksi' => 'CREATE',
                'catatan' => 'Stok opname baru ditambahkan.',
            ]);
        });

        if ($request->boolean('simpan_lagi')) {
            return redirect()->route('stok-opname', ['open_form' => 1])->with('success', 'Stok opname berhasil ditambahkan.');
        }

        return redirect()->route('stok-opname')->with('success', 'Stok opname berhasil ditambahkan.');
    }

    public function edit(Request $request, int $id): View
    {
        $transaksi = StokOpname::findOrFail($id);
        $barangList = Barang::query()->orderBy('nama_barang')->get();
        $barangTerpilih = $barangList->firstWhere('id', (int) old('barang_id', $transaksi->barang_id))
            ?? $barangList->first();

        return view('pages.stok-opname-edit', [
            'judul' => 'Edit Stok Opname',
            'transaksi' => $transaksi,
            'barangList' => $barangList,
            'barangTerpilih' => $barangTerpilih,
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $this->validateStokOpname($request);
        $transaksi = StokOpname::findOrFail($id);

        DB::transaction(function () use ($validated, $transaksi) {
            $barangLama = Barang::withTrashed()->lockForUpdate()->findOrFail($transaksi->barang_id);
            $namaBarangLama = $barangLama->nama_barang;
            $tanggalLama = optional($transaksi->tanggal_stok_opname)->timezone(config('app.timezone'))->format('d/m/Y H:i');
            $dariLama = str($transaksi->dari_kondisi)->replace('_', ' ')->title();
            $keLama = str($transaksi->ke_kondisi)->replace('_', ' ')->title();
            $qtyLama = (string) $transaksi->qty;

            $this->balikkanMutasi($barangLama, $transaksi->dari_kondisi, $transaksi->ke_kondisi, $transaksi->qty);

            $barangBaru = $validated['barang_id'] == $barangLama->id
                ? $barangLama->refresh()
                : Barang::query()->lockForUpdate()->findOrFail($validated['barang_id']);

            $this->pastikanStokCukupDanKondisiValid($barangBaru, $validated);
            $this->terapkanMutasi($barangBaru, $validated['dari_kondisi'], $validated['ke_kondisi'], (int) $validated['qty']);

            $tanggalBaruCarbon = Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal_stok_opname'], config('app.timezone'));

            $transaksi->update([
                'barang_id' => $validated['barang_id'],
                'tanggal_stok_opname' => $tanggalBaruCarbon,
                'dari_kondisi' => $validated['dari_kondisi'],
                'ke_kondisi' => $validated['ke_kondisi'],
                'jumlah' => (int) $validated['qty'],
            ]);

            LogEditHelper::catatPerubahan([
                'nama_tabel' => 'stok_opname',
                'data_id' => $transaksi->id,
                'nama_data' => $barangBaru->nama_barang,
            ], [
                ['kolom' => 'Tanggal', 'lama' => $tanggalLama, 'baru' => $tanggalBaruCarbon->format('d/m/Y H:i')],
                ['kolom' => 'Barang', 'lama' => $namaBarangLama, 'baru' => $barangBaru->nama_barang],
                ['kolom' => 'Dari Kondisi', 'lama' => $dariLama, 'baru' => str($validated['dari_kondisi'])->replace('_', ' ')->title()],
                ['kolom' => 'Ke Kondisi', 'lama' => $keLama, 'baru' => str($validated['ke_kondisi'])->replace('_', ' ')->title()],
                ['kolom' => 'Jumlah', 'lama' => $qtyLama, 'baru' => (string) $validated['qty']],
            ]);
        });

        return redirect()->route('stok-opname')->with('success', 'Stok opname berhasil diperbarui.');
    }

    public function hapus(int $id): RedirectResponse
    {
        $transaksi = StokOpname::findOrFail($id);

        DB::transaction(function () use ($transaksi) {
            $barang = Barang::withTrashed()->lockForUpdate()->findOrFail($transaksi->barang_id);
            $this->balikkanMutasi($barang, $transaksi->dari_kondisi, $transaksi->ke_kondisi, $transaksi->qty);
            $transaksi->delete();

            LogEditHelper::catatAksi([
                'nama_tabel' => 'stok_opname',
                'data_id' => $transaksi->id,
                'nama_data' => $barang->nama_barang,
                'aksi' => 'DELETE',
            ]);
        });

        return redirect()->route('stok-opname')->with('success', 'Stok opname berhasil dihapus.');
    }

    public function hapusMassal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:stok_opname,id'],
        ], [
            'ids.required' => 'Pilih minimal satu stok opname untuk dihapus.',
        ]);

        $jumlah = 0;

        try {
            DB::transaction(function () use ($validated, &$jumlah) {
                $list = StokOpname::whereIn('id', $validated['ids'])->orderByDesc('id')->get();

                foreach ($list as $transaksi) {
                    $barang = Barang::withTrashed()->lockForUpdate()->findOrFail($transaksi->barang_id);
                    $this->balikkanMutasi($barang, $transaksi->dari_kondisi, $transaksi->ke_kondisi, $transaksi->qty);
                    $transaksi->delete();

                    LogEditHelper::catatAksi([
                        'nama_tabel' => 'stok_opname',
                        'data_id' => $transaksi->id,
                        'nama_data' => $barang->nama_barang,
                        'aksi' => 'DELETE',
                    ]);

                    $jumlah++;
                }
            });
        } catch (ValidationException $exception) {
            return redirect()->route('stok-opname')->with('error', 'Stok pada kondisi tujuan tidak cukup untuk membatalkan salah satu transaksi.');
        }

        return redirect()->route('stok-opname')->with('success', $jumlah . ' stok opname berhasil dihapus.');
    }

    private function validateStokOpname(Request $request): array
    {
        return $request->validate([
            'barang_id' => ['required', 'integer', Rule::exists('barang', 'id')->whereNull('deleted_at')],
            'tanggal_stok_opname' => ['required', 'date_format:Y-m-d H:i'],
            'dari_kondisi' => ['required', Rule::in(array_keys(self::KONDISI))],
            'ke_kondisi' => ['required', Rule::in(array_keys(self::KONDISI))],
            'qty' => ['required', 'integer', 'min:1', 'max:999999'],
        ], [
            'qty.min' => 'Jumlah harus lebih dari 0.',
        ]);
    }

    private function filteredQuery(Request $request, \Illuminate\Support\Collection $kondisiDariDipilih, \Illuminate\Support\Collection $kondisiKeDipilih)
    {
        $query = StokOpname::query()->whereHas('barang', function ($barangQuery) {
            $barangQuery->whereNull('deleted_at');
        })->with('barang');

        if ($request->filled('kategori')) {
            $kategori = trim((string) $request->input('kategori'));
            $query->whereHas('barang.kategori', function ($kategoriQuery) use ($kategori) {
                $kategoriQuery->where('nama_kategori', 'like', '%' . $kategori . '%');
            });
        }

        if ($request->filled('cari')) {
            $query->whereHas('barang', function ($barangQuery) use ($request) {
                $barangQuery->where('nama_barang', 'like', '%' . trim((string) $request->input('cari')) . '%');
            });
        }

        if ($kondisiDariDipilih->isNotEmpty()) {
            $query->whereIn('dari_kondisi', $kondisiDariDipilih->all());
        }

        if ($kondisiKeDipilih->isNotEmpty()) {
            $query->whereIn('ke_kondisi', $kondisiKeDipilih->all());
        }

        if ($request->filled('mulai')) {
            $query->whereDate('tanggal_stok_opname', '>=', $request->input('mulai'));
        }

        if ($request->filled('selesai')) {
            $query->whereDate('tanggal_stok_opname', '<=', $request->input('selesai'));
        }

        $urutan = (string) $request->get('urutan', 'tanggal');
        $urutan = in_array($urutan, ['tanggal', 'barang', 'jumlah'], true) ? $urutan : 'tanggal';
        $arah = $request->get('arah', 'desc') === 'asc' ? 'asc' : 'desc';

        if ($urutan === 'barang') {
            return $query
                ->leftJoin('barang', 'stok_opname.barang_id', '=', 'barang.id')
                ->select('stok_opname.*')
                ->orderBy('barang.nama_barang', $arah)
                ->orderBy('stok_opname.id', $arah);
        }

        if ($urutan === 'jumlah') {
            return $query->orderBy('jumlah', $arah)->orderBy('id', $arah);
        }

        return $query->orderBy('tanggal_stok_opname', $arah)->orderBy('id', $arah);
    }

    private function kondisiDipilih(Request $request, string $field): \Illuminate\Support\Collection
    {
        return collect($request->input($field, []))
            ->filter(fn ($kondisi) => in_array($kondisi, array_keys(self::KONDISI), true))
            ->values();
    }

    private function pastikanStokCukupDanKondisiValid(Barang $barang, array $validated): void
    {
        if ($validated['dari_kondisi'] === $validated['ke_kondisi']) {
            throw ValidationException::withMessages([
                'ke_kondisi' => 'Kondisi asal dan tujuan tidak boleh sama.',
            ]);
        }

        $kolomAsal = $this->mapKondisiKeKolom($validated['dari_kondisi']);
        if ($barang->{$kolomAsal} < (int) $validated['qty']) {
            throw ValidationException::withMessages([
                'qty' => 'Stok pada kondisi asal tidak mencukupi.',
            ]);
        }
    }

    private function terapkanMutasi(Barang $barang, string $dari, string $ke, int $qty): void
    {
        $kolomAsal = $this->mapKondisiKeKolom($dari);
        $kolomTujuan = $this->mapKondisiKeKolom($ke);

        $barang->decrement($kolomAsal, $qty);
        $barang->increment($kolomTujuan, $qty);
    }

    private function balikkanMutasi(Barang $barang, string $dari, string $ke, int $qty): void
    {
        $kolomAsal = $this->mapKondisiKeKolom($dari);
        $kolomTujuan = $this->mapKondisiKeKolom($ke);

        if ($barang->{$kolomTujuan} < $qty) {
            throw ValidationException::withMessages([
                'qty' => 'Stok pada kondisi tujuan tidak cukup untuk membatalkan transaksi.',
            ]);
        }

        $barang->decrement($kolomTujuan, $qty);
        $barang->increment($kolomAsal, $qty);
    }

    private function mapKondisiKeKolom(string $kondisi): string
    {
        return match ($kondisi) {
            'baik' => 'stok_baik',
            'kurang_baik' => 'stok_kurang_baik',
            'rusak' => 'stok_rusak',
        };
    }

    private function hasFormErrors(): bool
    {
        return collect(['barang_id', 'tanggal_stok_opname', 'dari_kondisi', 'ke_kondisi', 'qty'])
            ->contains(fn (string $field) => session('errors')?->has($field));
    }
}
