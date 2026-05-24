<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\DetailBarangMasuk;
use App\Models\Ruangan;
use App\Models\StokRuangan;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use App\Support\LogEditHelper;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BarangMasukController extends Controller
{
    public function index(Request $request): View
    {
        $statusDipilih = $this->statusDipilih($request);
        $query = $this->filteredQuery($request, $statusDipilih);
        $detailTransaksi = null;
        $detailFormData = [];
        $detailId = (int) $request->input('detail', 0);

        if ($detailId > 0) {
            $detailTransaksi = BarangMasuk::with(['detail.barang', 'reviewer'])->findOrFail($detailId);
            if (! $this->canViewBarangMasuk($request->user(), $detailTransaksi)) {
                abort(403);
            }
            $detailFormData = $this->barangMasukEditFormData($detailTransaksi);
        }

        return view('pages.barang-masuk', array_merge([
            'judul' => 'Barang Masuk',
            'riwayat' => $query->paginate(25)->withQueryString(),
            'daftarSumber' => DB::table('barang_masuk')
                ->join('detail_barang_masuk', 'barang_masuk.id', '=', 'detail_barang_masuk.barang_masuk_id')
                ->select('barang_masuk.sumber', DB::raw('count(detail_barang_masuk.id) as total_barang'))
                ->whereNull('barang_masuk.deleted_at')
                ->whereNull('detail_barang_masuk.deleted_at')
                ->whereNotNull('barang_masuk.sumber')
                ->groupBy('barang_masuk.sumber')
                ->orderBy('barang_masuk.sumber')
                ->get()
                ->map(fn($s) => (object)[
                    'nama' => $s->sumber,
                    'meta' => $s->total_barang . ' barang'
                ]),
            'daftarKategori' => DB::table('detail_barang_masuk')
                ->join('barang', 'detail_barang_masuk.barang_id', '=', 'barang.id')
                ->join('kategori', 'barang.kategori_id', '=', 'kategori.id')
                ->select('kategori.nama_kategori as nama', DB::raw('SUM(COALESCE(detail_barang_masuk.jumlah_baik, 0) + COALESCE(detail_barang_masuk.jumlah_kurang_baik, 0) + COALESCE(detail_barang_masuk.jumlah_rusak, 0)) as total_barang'))
                ->whereNull('detail_barang_masuk.deleted_at')
                ->whereNull('barang.deleted_at')
                ->whereNull('kategori.deleted_at')
                ->groupBy('kategori.nama_kategori')
                ->orderBy('kategori.nama_kategori')
                ->get()
                ->map(fn($k) => (object)[
                    'nama' => $k->nama,
                    'meta' => $k->total_barang . ' barang masuk'
                ]),
            'daftarBarang' => Barang::query()
                ->with('kategori')
                ->orderBy('nama_barang')
                ->get()
                ->map(fn($barang) => (object)[
                    'nama' => $barang->nama_barang,
                    'meta' => 'B:' . ($barang->stok_baik ?? 0) . ' · KB:' . ($barang->stok_kurang_baik ?? 0) . ' · R:' . ($barang->stok_rusak ?? 0),
                    'kategori_nama' => $barang->kategori?->nama_kategori,
                    'kategori_id' => $barang->kategori_id,
                ]),
            'daftarBarangMasuk' => DB::table('detail_barang_masuk')
                ->join('barang', 'detail_barang_masuk.barang_id', '=', 'barang.id')
                ->select('barang.nama_barang as nama', DB::raw('SUM(COALESCE(detail_barang_masuk.jumlah_baik, 0) + COALESCE(detail_barang_masuk.jumlah_kurang_baik, 0) + COALESCE(detail_barang_masuk.jumlah_rusak, 0)) as total_barang'))
                ->whereNull('detail_barang_masuk.deleted_at')
                ->whereNull('barang.deleted_at')
                ->groupBy('barang.nama_barang')
                ->orderBy('barang.nama_barang')
                ->get()
                ->map(fn($barang) => (object)[
                    'nama' => $barang->nama,
                    'meta' => $barang->total_barang . ' barang masuk',
                ]),
            'statusDipilih' => $statusDipilih,
            'detailId' => $detailId,
            'detailTransaksi' => $detailTransaksi,
        ], $this->barangMasukFormData($request), $detailFormData));
    }

    public function exportDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        return $docx->download('Laporan Barang Masuk', ['No', 'Tanggal', 'Sumber', 'Status', 'Pengaju', 'Ditinjau Oleh', 'Jumlah Barang', 'Dana'], $this->exportRows($request), 'barang-masuk-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        return $pdf->download('Laporan Barang Masuk', ['No', 'Tanggal', 'Sumber', 'Status', 'Pengaju', 'Ditinjau Oleh', 'Jumlah Barang', 'Dana'], $this->exportRows($request), 'barang-masuk-' . now()->format('Ymd-His'));
    }

    public function exportDetailDocx(int $id, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        $transaksi = BarangMasuk::with(['detail.barang.kategori'])->findOrFail($id);
        $rows = $transaksi->detail->map(fn ($detail, $index) => [
            $index + 1,
            $this->exportText($detail->barang?->kategori?->nama_kategori),
            $this->exportText($detail->barang?->nama_barang, 42),
            $detail->jumlah_baik,
            $detail->jumlah_kurang_baik,
            $detail->jumlah_rusak,
            $detail->jumlah_baik + $detail->jumlah_kurang_baik + $detail->jumlah_rusak,
        ])->toArray();

        $meta = [
            'Tanggal' => optional($transaksi->tanggal_masuk)->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            'Sumber' => $this->exportText($transaksi->sumber, 60),
            'Dana Keluar' => $transaksi->dana_keluar ? 'Rp ' . number_format($transaksi->dana_keluar, 0, ',', '.') : '-',
            'Status' => $this->statusLabel($transaksi->status),
        ];

        return $docx->download('Detail Barang Masuk', ['No', 'Kategori', 'Barang', 'Baik', 'Kurang Baik', 'Rusak', 'Total'], $rows, 'barang-masuk-detail-' . $id . '-' . now()->format('Ymd-His'), $meta);
    }

    public function exportDetailPdf(int $id, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        $transaksi = BarangMasuk::with(['detail.barang.kategori'])->findOrFail($id);
        $rows = $transaksi->detail->map(fn ($detail, $index) => [
            $index + 1,
            $this->exportText($detail->barang?->kategori?->nama_kategori),
            $this->exportText($detail->barang?->nama_barang, 42),
            $detail->jumlah_baik,
            $detail->jumlah_kurang_baik,
            $detail->jumlah_rusak,
            $detail->jumlah_baik + $detail->jumlah_kurang_baik + $detail->jumlah_rusak,
        ])->toArray();

        $meta = [
            'Tanggal' => optional($transaksi->tanggal_masuk)->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            'Sumber' => $this->exportText($transaksi->sumber, 60),
            'Dana Keluar' => $transaksi->dana_keluar ? 'Rp ' . number_format($transaksi->dana_keluar, 0, ',', '.') : '-',
            'Status' => $this->statusLabel($transaksi->status),
        ];

        return $pdf->download('Detail Barang Masuk', ['No', 'Kategori', 'Barang', 'Baik', 'Kurang Baik', 'Rusak', 'Total'], $rows, 'barang-masuk-detail-' . $id . '-' . now()->format('Ymd-His'), $meta);
    }

    public function tambah(Request $request): RedirectResponse
    {
        return redirect()->route('barang-masuk', array_filter([
            'open_form' => 1,
            'barang_nama' => trim((string) $request->input('barang_nama', '')),
        ], fn ($value) => filled($value)));
    }

    public function simpan(Request $request): RedirectResponse
    {
        $request->merge([
            'sumber_ruangan_id' => $this->resolveSumberRuanganId($request),
        ]);

        $validated = $this->validateBarangMasuk($request);
        $sumberFinal = $this->resolveSumberFinal($validated);

        $user = $request->user();

        if (! $user?->hasPermission('barang_masuk.review')) {
            DB::transaction(function () use ($validated, $request, $sumberFinal) {
                $barangMasuk = BarangMasuk::create([
                    'tanggal_masuk' => Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal_masuk'], config('app.timezone')),
                    'sumber' => $sumberFinal,
                    'dana_keluar' => $validated['dana_keluar'] ?? null,
                    'catatan' => isset($validated['catatan']) ? trim((string) $validated['catatan']) : null,
                    'requested_by' => $request->user()?->id,
                    'status' => 'pending',
                    'gambar_paths' => $this->storeGambar($request),
                ]);

                $items = $this->normalizedItems($validated['items']);
                $this->simpanDetail($barangMasuk, $items);

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'barang_masuk',
                    'data_id' => $barangMasuk->id,
                    'nama_data' => $barangMasuk->sumber,
                    'aksi' => 'CREATE',
                    'catatan' => 'Transaksi barang masuk baru ditambahkan dengan status pending.',
                ]);
            });

            return redirect()->route('barang-masuk')->with('success', 'Barang masuk berhasil ditambahkan.');
        }

        try {
            DB::transaction(function () use ($validated, $request, $sumberFinal, $user) {
                $barangMasuk = BarangMasuk::create([
                    'tanggal_masuk' => Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal_masuk'], config('app.timezone')),
                    'sumber' => $sumberFinal,
                    'dana_keluar' => $validated['dana_keluar'] ?? null,
                    'catatan' => isset($validated['catatan']) ? trim((string) $validated['catatan']) : null,
                    'requested_by' => $user?->id,
                    'status' => 'approved',
                    'reviewed_by' => $user?->id,
                    'reviewed_at' => now(),
                    'gambar_paths' => $this->storeGambar($request),
                ]);

                $items = $this->normalizedItems($validated['items']);
                $this->simpanDetailDanTerapkanStok($barangMasuk, $items);

                $sumberRuanganId = (int) ($validated['sumber_ruangan_id'] ?? 0);
                if ($sumberRuanganId > 0) {
                    $detailFresh = $barangMasuk->detail()->get();
                    if (! $this->stokRuanganCukupUntukPengurangan($sumberRuanganId, $detailFresh)) {
                        abort(422, 'Stok ruangan sumber tidak cukup untuk menyetujui transaksi ini.');
                    }
                    $this->kurangiStokRuanganDariDetail($sumberRuanganId, $detailFresh);
                }

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'barang_masuk',
                    'data_id' => $barangMasuk->id,
                    'nama_data' => $barangMasuk->sumber,
                    'aksi' => 'CREATE',
                    'catatan' => 'Transaksi barang masuk baru ditambahkan dan otomatis disetujui karena pelaku memiliki hak Setujui / Tolak Barang Masuk.',
                ]);
            });
        } catch (\Throwable $exception) {
            if (method_exists($exception, 'getStatusCode') && (int) $exception->getStatusCode() === 422) {
                return back()->withErrors(['barang_masuk' => $exception->getMessage()])->withInput();
            }

            throw $exception;
        }

        return redirect()->route('barang-masuk')->with('success', 'Barang masuk berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        $barangMasuk = BarangMasuk::with(['detail.barang', 'reviewer'])->findOrFail($id);

        return view('pages.barang-masuk-edit', array_merge([
            'judul' => 'Edit Barang Masuk',
        ], $this->barangMasukEditFormData($barangMasuk)));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $request->merge([
            'sumber_ruangan_id' => $this->resolveSumberRuanganId($request),
        ]);

        try {
            $validated = $this->validateBarangMasuk($request);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->validator)->withInput();
        }

        $sumberFinal = $this->resolveSumberFinal($validated);
        $barangMasuk = BarangMasuk::with('detail')->findOrFail($id);

        try {
            DB::transaction(function () use ($validated, $barangMasuk, $request, $sumberFinal) {
            $tanggalLama = optional($barangMasuk->tanggal_masuk)->timezone(config('app.timezone'))->format('d/m/Y H:i');
            $sumberLama = $barangMasuk->sumber;
            $danaLama = LogEditHelper::normalizeValue($barangMasuk->dana_keluar);
            $catatanLama = LogEditHelper::normalizeValue($barangMasuk->catatan);
            $statusLama = $barangMasuk->status;
            $detailLama = $this->detailSummary($barangMasuk->detail);
            $gambarLama = $this->existingGambarPaths($barangMasuk);

            if ($barangMasuk->isApproved()) {
                $this->rollbackStock($barangMasuk->detail);
            }
            $barangMasuk->detail()->delete();

            $tanggalBaruCarbon = Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal_masuk'], config('app.timezone'));
            $tanggalBaru = $tanggalBaruCarbon->format('d/m/Y H:i');
            $sumberBaru = $sumberFinal;
            $danaBaru = LogEditHelper::normalizeValue($validated['dana_keluar'] ?? null);
            $catatanBaru = LogEditHelper::normalizeValue($validated['catatan'] ?? null);

            $removedGambar = collect($validated['hapus_gambar'] ?? [])->filter(fn ($path) => filled($path))->values()->all();
            $keptGambar = array_values(array_diff($this->existingGambarPaths($barangMasuk), $removedGambar));
            $gambarBaru = $this->storeGambar($request, $keptGambar);

            $barangMasuk->update([
                'tanggal_masuk' => $tanggalBaruCarbon,
                'sumber' => $sumberBaru,
                'dana_keluar' => $validated['dana_keluar'] ?? null,
                'catatan' => isset($validated['catatan']) ? trim((string) $validated['catatan']) : null,
                'status' => $statusLama === 'rejected' ? 'pending' : $statusLama,
                'reviewed_by' => $statusLama === 'rejected' ? null : $barangMasuk->reviewed_by,
                'reviewed_at' => $statusLama === 'rejected' ? null : $barangMasuk->reviewed_at,
                'alasan_penolakan' => $statusLama === 'rejected' ? null : $barangMasuk->alasan_penolakan,
                'gambar_paths' => $gambarBaru,
            ]);

            $items = $this->normalizedItems($validated['items']);
            if ($barangMasuk->isApproved()) {
                $this->simpanDetailDanTerapkanStok($barangMasuk, $items);
            } else {
                $this->simpanDetail($barangMasuk, $items);
            }
            $detailBaru = $this->itemsSummary($items);

                $perubahan = [
                    ['kolom' => 'Tanggal Masuk', 'lama' => $tanggalLama, 'baru' => $tanggalBaru],
                    ['kolom' => 'Sumber', 'lama' => $sumberLama, 'baru' => $sumberBaru],
                    ['kolom' => 'Dana Keluar', 'lama' => $danaLama, 'baru' => $danaBaru],
                    ['kolom' => 'Catatan', 'lama' => $catatanLama, 'baru' => $catatanBaru],
                    ['kolom' => 'Status', 'lama' => ucfirst($statusLama), 'baru' => ucfirst($barangMasuk->status)],
                    ['kolom' => 'Detail Barang', 'lama' => $detailLama, 'baru' => $detailBaru],
                    ['kolom' => 'Gambar', 'lama' => count($gambarLama) > 0 ? count($gambarLama) . ' gambar: ' . implode(', ', array_map('basename', $gambarLama)) : 'Belum ada gambar', 'baru' => count($gambarBaru) > 0 ? count($gambarBaru) . ' gambar: ' . implode(', ', array_map('basename', $gambarBaru)) : 'Belum ada gambar'],
                ];

                LogEditHelper::catatPerubahan([
                    'nama_tabel' => 'barang_masuk',
                    'data_id' => $barangMasuk->id,
                    'nama_data' => $sumberBaru,
                ], $perubahan);

            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception) {
            if ($exception->getStatusCode() === 422) {
                return back()->withErrors(['barang_masuk' => $exception->getMessage() ?: 'Data barang masuk tidak valid.'])->withInput();
            }

            throw $exception;
        }

        return redirect()->route('barang-masuk', ['detail' => $barangMasuk->id])->with('success', 'Barang masuk berhasil diperbarui.');
    }

    public function hapus(Request $request, int $id): RedirectResponse
    {
        $barangMasuk = BarangMasuk::with('detail')->findOrFail($id);
        $restoreStock = $request->boolean('restore_stock', true);

        try {
            DB::transaction(function () use ($barangMasuk, $restoreStock) {
                $namaData = $barangMasuk->sumber;

                if ($barangMasuk->isApproved() && $restoreStock) {
                    $this->rollbackStock($barangMasuk->detail);
                }

                $barangMasuk->detail()->delete();
                $barangMasuk->delete();

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'barang_masuk',
                    'data_id' => $barangMasuk->id,
                    'nama_data' => $namaData,
                    'aksi' => 'DELETE',
                    'catatan' => $barangMasuk->isPending()
                        ? 'Status masih pending saat dihapus.'
                        : (($barangMasuk->status === 'rejected')
                            ? 'Status ditolak saat dihapus.'
                            : ($restoreStock ? 'Kembalikan stok: Ya' : 'Kembalikan stok: Tidak')),
                ]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            if ($exception->getStatusCode() === 422) {
                return redirect()->route('barang-masuk', ['detail' => $barangMasuk->id])->withErrors([
                    'barang_masuk' => 'Stok tidak cukup untuk mengembalikan transaksi ini. Pilih "Tidak kembalikan stok" jika hanya ingin menghapus riwayat.',
                ]);
            }

            throw $exception;
        }

        return redirect()->route('barang-masuk')->with('success', 'Barang masuk berhasil dihapus.');
    }

    public function hapusMassal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:barang_masuk,id'],
        ], [
            'ids.required' => 'Pilih minimal satu barang masuk untuk dihapus.',
        ]);

        $restoreStock = $request->boolean('restore_stock', true);
        $jumlah = 0;

        try {
            DB::transaction(function () use ($validated, $restoreStock, &$jumlah) {
                $list = BarangMasuk::with('detail')->whereIn('id', $validated['ids'])->orderBy('id')->get();

                foreach ($list as $barangMasuk) {
                    $namaData = $barangMasuk->sumber;

                    if ($barangMasuk->isApproved() && $restoreStock) {
                        $this->rollbackStock($barangMasuk->detail);
                    }

                    $barangMasuk->detail()->delete();
                    $barangMasuk->delete();

                    LogEditHelper::catatAksi([
                        'nama_tabel' => 'barang_masuk',
                        'data_id' => $barangMasuk->id,
                        'nama_data' => $namaData,
                        'aksi' => 'DELETE',
                        'catatan' => $barangMasuk->isPending()
                            ? 'Status masih pending saat dihapus.'
                            : (($barangMasuk->status === 'rejected')
                                ? 'Status ditolak saat dihapus.'
                                : ($restoreStock ? 'Kembalikan stok: Ya' : 'Kembalikan stok: Tidak')),
                    ]);

                    $jumlah++;
                }
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            if ($exception->getStatusCode() === 422) {
                return redirect()->route('barang-masuk')->withErrors([
                    'global' => 'Stok tidak cukup untuk mengembalikan salah satu transaksi. Pilih "Tidak kembalikan stok" jika hanya ingin menghapus riwayat.',
                ]);
            }

            throw $exception;
        }

        return redirect()->route('barang-masuk')->with('success', $jumlah . ' barang masuk berhasil dihapus.');
    }

    public function setujui(Request $request, int $id): RedirectResponse
    {
        $barangMasuk = null;

        try {
            DB::transaction(function () use ($id, $request, &$barangMasuk) {
                $barangMasuk = BarangMasuk::with('detail')->lockForUpdate()->findOrFail($id);

                if (! $barangMasuk->isPending()) {
                    abort(409, 'Transaksi ini sudah diproses.');
                }
                $sumberRuanganId = $this->resolveSumberRuanganIdFromTransaksi($barangMasuk);
                if ($sumberRuanganId && ! $this->stokRuanganCukupUntukPengurangan($sumberRuanganId, $barangMasuk->detail)) {
                    abort(422, 'Stok ruangan sumber tidak cukup untuk menyetujui transaksi ini.');
                }

                $this->terapkanStok($barangMasuk->detail);
                if ($sumberRuanganId) {
                    $this->kurangiStokRuanganDariDetail($sumberRuanganId, $barangMasuk->detail);
                }

                $barangMasuk->update([
                    'status' => 'approved',
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'alasan_penolakan' => null,
                ]);

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'barang_masuk',
                    'data_id' => $barangMasuk->id,
                    'nama_data' => $barangMasuk->sumber,
                    'aksi' => 'APPROVE',
                    'catatan' => 'Barang masuk disetujui manager.',
                ]);
            });
        } catch (\Throwable $exception) {
            if (method_exists($exception, 'getStatusCode') && (int) $exception->getStatusCode() === 409) {
                return back()->with('error', $exception->getMessage());
            }

            if (method_exists($exception, 'getStatusCode') && (int) $exception->getStatusCode() === 422) {
                return back()->with('error', $exception->getMessage());
            }

            throw $exception;
        }

        return redirect()->route('barang-masuk', ['detail' => $barangMasuk?->id ?? $id])->with('success', 'Barang masuk berhasil disetujui.');
    }

    public function tolak(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:255'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $barangMasuk = BarangMasuk::findOrFail($id);

        if (! $barangMasuk->isPending()) {
            return back()->with('error', 'Transaksi ini sudah diproses.');
        }

        $barangMasuk->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'alasan_penolakan' => trim($validated['alasan_penolakan']),
        ]);

        LogEditHelper::catatAksi([
            'nama_tabel' => 'barang_masuk',
            'data_id' => $barangMasuk->id,
            'nama_data' => $barangMasuk->sumber,
            'aksi' => 'REJECT',
            'catatan' => 'Barang masuk ditolak. Alasan: ' . trim($validated['alasan_penolakan']),
        ]);

        return redirect()->route('barang-masuk', ['detail' => $barangMasuk->id])->with('success', 'Barang masuk berhasil ditolak.');
    }

    private function barangMasukFormData(Request $request): array
    {
        $barangDipilih = null;
        $barangNama = trim((string) $request->input('barang_nama', ''));

        if ($barangNama !== '') {
            $barangDipilih = Barang::query()
                ->whereNull('deleted_at')
                ->where('nama_barang', $barangNama)
                ->first();
        }

        return [
            'barangList' => Barang::query()->with('kategori')->orderBy('nama_barang')->get(),
            'ruanganList' => $this->ruanganListWithBarangOptions(),
            'sumberDariRuangan' => old('sumber_dari_ruangan', false),
            'sumberRuanganTerpilih' => old('sumber_ruangan_id'),
            'sumberRuanganNamaTerpilih' => old('sumber_ruangan_name_display', ''),
            'items' => old('items', [
                [
                    'barang_id' => $barangDipilih?->id ?? '',
                    'barang_nama' => $barangDipilih?->nama_barang ?? $barangNama,
                    'jumlah_baik' => 0,
                    'jumlah_kurang_baik' => 0,
                    'jumlah_rusak' => 0,
                ],
            ]),
        ];
    }

    private function barangMasukEditFormData(BarangMasuk $barangMasuk): array
    {
        $matchedRuangan = Ruangan::query()->where('nama_ruangan', $barangMasuk->sumber)->first();

        return [
            'transaksi' => $barangMasuk,
            'barangList' => Barang::query()->with('kategori')->orderBy('nama_barang')->get(),
            'ruanganList' => $this->ruanganListWithBarangOptions(),
            'sumberDariRuangan' => old('sumber_dari_ruangan', (bool) $matchedRuangan),
            'sumberRuanganTerpilih' => old('sumber_ruangan_id', $matchedRuangan?->id),
            'sumberRuanganNamaTerpilih' => old('sumber_ruangan_name_display', $matchedRuangan?->nama_ruangan ?? ''),
            'items' => old('items', $barangMasuk->detail->map(function (DetailBarangMasuk $item) {
                return [
                    'barang_id' => $item->barang_id,
                    'barang_nama' => $item->barang?->nama_barang,
                    'jumlah_baik' => $item->jumlah_baik,
                    'jumlah_kurang_baik' => $item->jumlah_kurang_baik,
                    'jumlah_rusak' => $item->jumlah_rusak,
                ];
            })->all()),
        ];
    }

    private function validateBarangMasuk(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'tanggal_masuk' => ['required', 'date_format:Y-m-d H:i'],
            'sumber' => ['nullable', 'string', 'max:80'],
            'sumber_dari_ruangan' => ['nullable'],
            'sumber_ruangan_id' => ['nullable', 'integer', 'exists:ruangan,id'],
            'dana_keluar' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'gambar' => ['nullable', 'array'],
            'gambar.*' => ['file', 'image', 'max:12288'],
            'hapus_gambar' => ['nullable', 'array'],
            'hapus_gambar.*' => ['string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.barang_id' => ['nullable', 'integer'],
            'items.*.barang_nama' => ['nullable', 'string', 'max:80'],
            'items.*.jumlah_baik' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'items.*.jumlah_kurang_baik' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'items.*.jumlah_rusak' => ['nullable', 'integer', 'min:0', 'max:999999'],
        ], [
            'tanggal_masuk.required' => 'Tanggal masuk wajib diisi.',
            'sumber.required' => 'Sumber wajib diisi.',
            'gambar.array' => 'Format upload gambar tidak valid.',
            'gambar.*.file' => 'Gambar gagal diunggah. Coba pilih ulang file gambar.',
            'gambar.*.image' => 'Setiap file harus berupa gambar.',
            'gambar.*.max' => 'Ukuran tiap gambar maksimal 12 MB sebelum kompres.',
            'items.required' => 'Minimal satu barang harus diisi.',
            'items.min' => 'Minimal satu barang harus diisi.',
            'items.*.barang_id.required' => 'Barang harus dipilih dari daftar yang tersedia.',
        ]);

        $validator->after(function ($validator) use ($request) {
            $items = collect($request->input('items', []));

            $sumberDariRuangan = $request->boolean('sumber_dari_ruangan');
            $sumberRuanganId = (int) $request->input('sumber_ruangan_id');
            if ($sumberDariRuangan && ! $sumberRuanganId) {
                $validator->errors()->add('sumber_ruangan_id', 'Ruangan sumber wajib dipilih dari daftar yang tersedia.');
            }

            if (! $sumberDariRuangan && trim((string) $request->input('sumber', '')) === '') {
                $validator->errors()->add('sumber', 'Sumber wajib diisi.');
            }

            if ($items->isEmpty()) {
                $validator->errors()->add('items', 'Minimal satu barang harus diisi.');
                return;
            }

            $barangIds = [];

            foreach ($items as $index => $item) {
                $barangId = $this->resolveBarangId($item);
                $qtyBaik = (int) ($item['jumlah_baik'] ?? 0);
                $qtyKurangBaik = (int) ($item['jumlah_kurang_baik'] ?? 0);
                $qtyRusak = (int) ($item['jumlah_rusak'] ?? 0);

                if ($barangId <= 0) {
                    $validator->errors()->add("items.$index.barang_nama", 'Barang harus dipilih dari daftar yang tersedia.');
                }

                if (($qtyBaik + $qtyKurangBaik + $qtyRusak) <= 0) {
                    $validator->errors()->add("items.$index.jumlah_baik", 'Setiap barang harus memiliki jumlah masuk.');
                }

                if ($barangId > 0) {
                    if (in_array($barangId, $barangIds, true)) {
                        $validator->errors()->add("items.$index.barang_nama", 'Barang dalam satu transaksi tidak boleh duplikat.');
                    }

                    if ($sumberDariRuangan && $sumberRuanganId > 0) {
                        $stokSumber = \App\Models\StokRuangan::query()
                            ->where('ruangan_id', $sumberRuanganId)
                            ->where('barang_id', $barangId)
                            ->first();

                        if (! $stokSumber || $stokSumber->total() <= 0) {
                            $validator->errors()->add("items.$index.barang_nama", 'Barang harus dipilih dari daftar barang di ruangan sumber.');
                        } else {
                            if ($qtyBaik > (int) $stokSumber->stok_baik) {
                                $validator->errors()->add("items.$index.jumlah_baik", 'Jumlah baik melebihi stok baik di ruangan sumber.');
                            }
                            if ($qtyKurangBaik > (int) $stokSumber->stok_kurang_baik) {
                                $validator->errors()->add("items.$index.jumlah_kurang_baik", 'Jumlah kurang baik melebihi stok kurang baik di ruangan sumber.');
                            }
                            if ($qtyRusak > (int) $stokSumber->stok_rusak) {
                                $validator->errors()->add("items.$index.jumlah_rusak", 'Jumlah rusak melebihi stok rusak di ruangan sumber.');
                            }
                        }
                    }

                    $barangIds[] = $barangId;
                }
            }
        });

        return $validator->validate();
    }

    private function exportRows(Request $request): array
    {
        $statusDipilih = $this->statusDipilih($request);
        return $this->filteredQuery($request, $statusDipilih)->get()->map(function (BarangMasuk $item, int $index) {
            return [
                $index + 1,
                optional($item->tanggal_masuk)->format('d/m/Y H:i'),
                $this->exportText($item->sumber),
                $this->statusLabel($item->status),
                $this->exportText($item->requester?->username),
                $this->exportText($item->reviewer?->username),
                $item->detail_count . ' barang',
                number_format((int) ($item->dana_keluar ?? 0), 0, ',', '.'),
            ];
        })->all();
    }

    private function exportText(?string $value, int $limit = 36): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '-';
        }

        return Str::limit($value, $limit, '...');
    }

    private function statusLabel(?string $status): string
    {
        return match ($status) {
            'approved' => 'Disetujui',
            'pending' => 'Menunggu',
            'rejected' => 'Ditolak',
            default => filled($status) ? str($status)->replace('_', ' ')->title()->toString() : '-',
        };
    }

    private function existingGambarPaths(BarangMasuk $barangMasuk): array
    {
        return collect($barangMasuk->gambar_paths ?? [])
            ->filter(fn ($path) => filled($path))
            ->values()
            ->all();
    }

    private function storeGambar(Request $request, array $oldPaths = []): array
    {
        if (! $request->hasFile('gambar')) {
            return $oldPaths;
        }

        $directory = public_path('uploads/barang-masuk');

        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $newPaths = collect($oldPaths);

        foreach ((array) $request->file('gambar', []) as $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }

            $savedRelativePath = $this->storeOptimizedImage($file, $directory);
            if ($savedRelativePath !== null) {
                $this->mirrorPublicUploadForRootWeb($savedRelativePath);
                $newPaths->push($savedRelativePath);
            }
        }

        return $newPaths->filter(fn ($path) => filled($path))->values()->all();
    }

    private function mirrorPublicUploadForRootWeb(string $relativePath): void
    {
        $relativePath = ltrim($relativePath, '/');
        $source = public_path($relativePath);
        $target = base_path($relativePath);

        if ($source === $target || ! is_file($source)) {
            return;
        }

        $targetDirectory = dirname($target);
        if (! is_dir($targetDirectory)) {
            @mkdir($targetDirectory, 0775, true);
        }

        @copy($source, $target);
        @chmod($target, 0644);
    }

    private function storeOptimizedImage(\Illuminate\Http\UploadedFile $file, string $directory): ?string
    {
        $raw = @file_get_contents($file->getRealPath());
        if ($raw === false) {
            return null;
        }

        if (! function_exists('imagecreatefromstring')) {
            $extension = $file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg';
            $filename = 'barang-masuk-' . Str::random(16) . '.' . strtolower($extension);
            $file->move($directory, $filename);
            return 'uploads/barang-masuk/' . $filename;
        }

        $image = @imagecreatefromstring($raw);
        if ($image === false) {
            // fallback: simpan original kalau GD gagal parse
            $extension = $file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg';
            $filename = 'barang-masuk-' . Str::random(16) . '.' . strtolower($extension);
            $file->move($directory, $filename);
            return 'uploads/barang-masuk/' . $filename;
        }

        $filenameBase = 'barang-masuk-' . Str::random(16);
        $targetMaxBytes = 4 * 1024 * 1024; // 4 MB final target

        // Prefer WebP when available for stronger compression
        if (function_exists('imagewebp')) {
            $webpPath = $directory . DIRECTORY_SEPARATOR . $filenameBase . '.webp';
            $quality = 82;
            do {
                @imagewebp($image, $webpPath, $quality);
                clearstatcache(true, $webpPath);
                $size = is_file($webpPath) ? (filesize($webpPath) ?: 0) : 0;
                $quality -= 6;
            } while ($size > $targetMaxBytes && $quality >= 40);

            if (is_file($webpPath) && (filesize($webpPath) ?: 0) > 0) {
                imagedestroy($image);
                return 'uploads/barang-masuk/' . basename($webpPath);
            }
        }

        // Fallback JPEG compression
        $jpegPath = $directory . DIRECTORY_SEPARATOR . $filenameBase . '.jpg';
        $quality = 82;
        do {
            @imagejpeg($image, $jpegPath, $quality);
            clearstatcache(true, $jpegPath);
            $size = is_file($jpegPath) ? (filesize($jpegPath) ?: 0) : 0;
            $quality -= 6;
        } while ($size > $targetMaxBytes && $quality >= 40);

        imagedestroy($image);

        if (is_file($jpegPath) && (filesize($jpegPath) ?: 0) > 0) {
            return 'uploads/barang-masuk/' . basename($jpegPath);
        }

        return null;
    }

    private function resolveSumberRuanganId(Request $request): ?int
    {
        $current = $request->input('sumber_ruangan_id');
        if (filled($current) && Ruangan::query()->whereKey($current)->exists()) {
            return (int) $current;
        }

        $name = trim((string) $request->input('sumber_ruangan_name_display', ''));
        if ($name === '') {
            return null;
        }

        return Ruangan::query()->where('nama_ruangan', $name)->value('id');
    }

    private function resolveSumberFinal(array $validated): string
    {
        if (filled($validated['sumber_ruangan_id'] ?? null)) {
            $ruangan = Ruangan::query()->find((int) $validated['sumber_ruangan_id']);
            if ($ruangan) {
                return $ruangan->nama_ruangan;
            }
        }

        return trim((string) ($validated['sumber'] ?? ''));
    }

    private function ruanganListWithBarangOptions()
    {
        return Ruangan::query()
            ->with(['guruLinks.role', 'stok.barang.kategori'])
            ->orderBy('nama_ruangan')
            ->get()
            ->map(function (Ruangan $ruangan) {
                $barangOptions = $ruangan->stok
                    ->filter(fn ($stok) => (int) $stok->total() > 0)
                    ->map(fn ($stok) => [
                        'id' => $stok->barang_id,
                        'nama' => $stok->barang?->nama_barang,
                        'meta' => 'B:' . (int) $stok->stok_baik . ' · KB:' . (int) $stok->stok_kurang_baik . ' · R:' . (int) $stok->stok_rusak,
                        'kategori_nama' => $stok->barang?->kategori?->nama_kategori,
                        'kategori_id' => $stok->barang?->kategori_id,
                    ])
                    ->filter(fn ($barang) => filled($barang['nama'] ?? null))
                    ->values();

                $ruangan->setAttribute('barang_options', $barangOptions);

                return $ruangan;
            });
    }

    private function filteredQuery(Request $request, \Illuminate\Support\Collection $statusDipilih)
    {
        $query = BarangMasuk::query()->with(['requester', 'reviewer'])->withCount('detail');

        $user = $request->user();
        if (! $user?->hasPermission('barang_masuk.view')) {
            $query->where('requested_by', $user?->id ?? 0);
        }

        if ($request->filled('sumber')) {
            $sumber = trim((string) $request->input('sumber'));
            $query->where('sumber', 'like', '%' . $sumber . '%');
        }

        if ($request->filled('barang')) {
            $barang = trim((string) $request->input('barang'));
            $query->whereHas('detail.barang', function ($barangQuery) use ($barang) {
                $barangQuery->where('nama_barang', 'like', '%' . $barang . '%');
            });
        }

        if ($request->filled('kategori')) {
            $kategori = trim((string) $request->input('kategori'));
            $query->whereHas('detail.barang.kategori', function ($kategoriQuery) use ($kategori) {
                $kategoriQuery->where('nama_kategori', 'like', '%' . $kategori . '%');
            });
        }

        if ($request->filled('mulai')) {
            $query->whereDate('tanggal_masuk', '>=', $request->input('mulai'));
        }

        if ($request->filled('selesai')) {
            $query->whereDate('tanggal_masuk', '<=', $request->input('selesai'));
        }

        if ($request->filled('dana_min')) {
            $query->where('dana_keluar', '>=', (int) $request->input('dana_min'));
        }

        if ($request->filled('dana_max')) {
            $query->where('dana_keluar', '<=', (int) $request->input('dana_max'));
        }

        if ($statusDipilih->isNotEmpty()) {
            $query->whereIn('status', $statusDipilih->all());
        }

        $urutan = (string) $request->get('urutan', $request->get('sort', 'tanggal'));
        $urutan = in_array($urutan, ['tanggal', 'jumlah_barang', 'nama_sumber'], true) ? $urutan : 'tanggal';
        $direction = $request->get('arah', 'desc') === 'asc' ? 'asc' : 'desc';

        if ($urutan === 'jumlah_barang') {
            return $query->orderBy('detail_count', $direction)->orderBy('id', $direction);
        }

        if ($urutan === 'nama_sumber') {
            return $query->orderBy('sumber', $direction)->orderBy('id', $direction);
        }

        return $query->orderBy('tanggal_masuk', $direction)->orderBy('id', $direction);
    }

    private function statusDipilih(Request $request): \Illuminate\Support\Collection
    {
        return collect($request->input('status', []))
            ->filter(fn ($status) => in_array($status, ['pending', 'approved', 'rejected'], true))
            ->values();
    }

    private function normalizedItems(array $items): array
    {
        return collect($items)
            ->map(function (array $item) {
                return [
                    'barang_id' => $this->resolveBarangId($item),
                    'jumlah_baik' => (int) ($item['jumlah_baik'] ?? 0),
                    'jumlah_kurang_baik' => (int) ($item['jumlah_kurang_baik'] ?? 0),
                    'jumlah_rusak' => (int) ($item['jumlah_rusak'] ?? 0),
                ];
            })
            ->all();
    }

    private function resolveBarangId(array $item): int
    {
        $barangId = (int) ($item['barang_id'] ?? 0);

        if ($barangId > 0) {
            return $barangId;
        }

        $namaBarang = trim((string) ($item['barang_nama'] ?? ''));

        if ($namaBarang === '') {
            return 0;
        }

        return (int) Barang::query()
            ->whereNull('deleted_at')
            ->where('nama_barang', $namaBarang)
            ->value('id');
    }

    private function simpanDetail(BarangMasuk $barangMasuk, array $items): void
    {
        foreach ($items as $item) {
            $barangMasuk->detail()->create($item);
        }
    }

    private function simpanDetailDanTerapkanStok(BarangMasuk $barangMasuk, array $items): void
    {
        foreach ($items as $item) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($item['barang_id']);

            $barangMasuk->detail()->create($item);

            $barang->increment('stok_baik', $item['jumlah_baik']);
            $barang->increment('stok_kurang_baik', $item['jumlah_kurang_baik']);
            $barang->increment('stok_rusak', $item['jumlah_rusak']);
        }
    }

    private function terapkanStok($detailItems): void
    {
        foreach ($detailItems as $detail) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($detail->barang_id);
            $barang->increment('stok_baik', $detail->jumlah_baik);
            $barang->increment('stok_kurang_baik', $detail->jumlah_kurang_baik);
            $barang->increment('stok_rusak', $detail->jumlah_rusak);
        }
    }

    private function rollbackStock($detailItems): void
    {
        foreach ($detailItems as $detail) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($detail->barang_id);

            if ($barang->stok_baik < $detail->jumlah_baik || $barang->stok_kurang_baik < $detail->jumlah_kurang_baik || $barang->stok_rusak < $detail->jumlah_rusak) {
                abort(422, 'Stok barang tidak cukup untuk rollback transaksi barang masuk.');
            }

            $barang->decrement('stok_baik', $detail->jumlah_baik);
            $barang->decrement('stok_kurang_baik', $detail->jumlah_kurang_baik);
            $barang->decrement('stok_rusak', $detail->jumlah_rusak);
        }
    }

    private function resolveSumberRuanganIdFromTransaksi(BarangMasuk $barangMasuk): ?int
    {
        $sumber = trim((string) $barangMasuk->sumber);
        if ($sumber === '') {
            return null;
        }

        return Ruangan::query()->where('nama_ruangan', $sumber)->value('id');
    }

    private function stokRuanganCukupUntukPengurangan(int $ruanganId, $detailItems): bool
    {
        foreach ($detailItems as $detail) {
            $stok = StokRuangan::query()
                ->where('ruangan_id', $ruanganId)
                ->where('barang_id', $detail->barang_id)
                ->lockForUpdate()
                ->first();

            if (! $stok || $stok->stok_baik < $detail->jumlah_baik || $stok->stok_kurang_baik < $detail->jumlah_kurang_baik || $stok->stok_rusak < $detail->jumlah_rusak) {
                return false;
            }
        }

        return true;
    }

    private function kurangiStokRuanganDariDetail(int $ruanganId, $detailItems): void
    {
        foreach ($detailItems as $detail) {
            $stok = StokRuangan::query()
                ->where('ruangan_id', $ruanganId)
                ->where('barang_id', $detail->barang_id)
                ->lockForUpdate()
                ->firstOrFail();

            $stok->decrement('stok_baik', $detail->jumlah_baik);
            $stok->decrement('stok_kurang_baik', $detail->jumlah_kurang_baik);
            $stok->decrement('stok_rusak', $detail->jumlah_rusak);
        }
    }

    private function detailSummary($detailItems): string
    {
        return collect($detailItems)->map(function ($detail) {
            return $detail->barang?->nama_barang . ' (B:' . $detail->jumlah_baik . ', KB:' . $detail->jumlah_kurang_baik . ', R:' . $detail->jumlah_rusak . ')';
        })->implode('; ');
    }

    private function canViewBarangMasuk($user, BarangMasuk $transaksi): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->hasPermission('barang_masuk.view')) {
            return true;
        }

        if ($user->hasPermission('barang_masuk.view_own') && (int) $transaksi->requested_by === (int) $user->id) {
            return true;
        }

        return false;
    }

    private function itemsSummary(array $items): string
    {
        return collect($items)->map(function (array $item) {
            $barang = Barang::find($item['barang_id']);
            return ($barang?->nama_barang ?? 'Barang') . ' (B:' . $item['jumlah_baik'] . ', KB:' . $item['jumlah_kurang_baik'] . ', R:' . $item['jumlah_rusak'] . ')';
        })->implode('; ');
    }
}
