<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\DetailPindahBarang;
use App\Models\PindahBarang;
use App\Models\Ruangan;
use App\Models\StokRuangan;
use App\Models\User;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use App\Support\LogEditHelper;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PindahBarangController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $detailTransaksi = null;
        $editTransaksi = null;
        $detailId = (int) $request->input('detail', 0);
        $statusDipilih = collect($request->input('status', []))
            ->filter(fn ($s) => in_array($s, ['pending', 'approved', 'rejected'], true))
            ->values();

        if ($detailId > 0) {
            $detailTransaksi = PindahBarang::with(['asal', 'tujuan', 'detail.barang', 'pembuat', 'reviewer'])->find($detailId);
            if ($detailTransaksi) {
                $this->authorizeView($user, $detailTransaksi);
            }
        }

        $editId = (int) $request->input('edit', 0);
        if ($editId > 0 && $user->hasPermission('pindah_barang.manage')) {
            $editTransaksi = PindahBarang::with(['detail.barang'])->find($editId);
        }

        $barangOptionsByAsal = DB::table('detail_pindah_barang')
            ->join('pindah_barang', 'detail_pindah_barang.pindah_barang_id', '=', 'pindah_barang.id')
            ->join('barang', 'detail_pindah_barang.barang_id', '=', 'barang.id')
            ->leftJoin('kategori', 'barang.kategori_id', '=', 'kategori.id')
            ->select(
                'pindah_barang.ruangan_asal_id',
                'barang.id as barang_id',
                'barang.nama_barang',
                'barang.kategori_id',
                'kategori.nama_kategori',
                DB::raw('SUM(COALESCE(detail_pindah_barang.jumlah_baik, 0)) as stok_baik'),
                DB::raw('SUM(COALESCE(detail_pindah_barang.jumlah_kurang_baik, 0)) as stok_kurang_baik'),
                DB::raw('SUM(COALESCE(detail_pindah_barang.jumlah_rusak, 0)) as stok_rusak')
            )
            ->whereNull('detail_pindah_barang.deleted_at')
            ->whereNull('pindah_barang.deleted_at')
            ->whereNull('barang.deleted_at')
            ->groupBy('pindah_barang.ruangan_asal_id', 'barang.id', 'barang.nama_barang', 'barang.kategori_id', 'kategori.nama_kategori')
            ->get()
            ->groupBy('ruangan_asal_id');

        return view('pages.pindah-barang', array_merge($this->formData($request, $editTransaksi), [
            'judul' => 'Pindah Barang',
            'data' => $this->filteredQuery($request, $user, $statusDipilih)->paginate(20)->withQueryString(),
            'daftarRuangan' => Ruangan::query()
                ->with(['guruLinks.role'])
                ->orderBy('nama_ruangan')
                ->get()
                ->map(function ($r) use ($barangOptionsByAsal) {
                    $picUsername = $r->pic?->username;
                    $secondaryUsers = $r->guruLinks
                        ->reject(fn ($guruLink) => (bool) ($guruLink->pivot->utama ?? false))
                        ->pluck('username')
                        ->filter()
                        ->reject(fn ($username) => $picUsername && $username === $picUsername)
                        ->values();

                    $barangOptions = collect($barangOptionsByAsal->get($r->id, collect()))
                        ->map(fn ($row) => [
                            'id' => (int) $row->barang_id,
                            'nama' => $row->nama_barang,
                            'meta' => 'B:' . (int) $row->stok_baik . ' · KB:' . (int) $row->stok_kurang_baik . ' · R:' . (int) $row->stok_rusak,
                            'stok_baik' => (int) $row->stok_baik,
                            'stok_kurang_baik' => (int) $row->stok_kurang_baik,
                            'stok_rusak' => (int) $row->stok_rusak,
                            'total_barang' => (int) $row->stok_baik + (int) $row->stok_kurang_baik + (int) $row->stok_rusak,
                            'kategori_nama' => $row->nama_kategori,
                            'kategori_id' => $row->kategori_id,
                        ])
                        ->filter(fn ($barang) => filled($barang['nama'] ?? null))
                        ->values();

                    return (object) [
                        'nama' => $r->nama_ruangan,
                        'meta' => ($picUsername ? 'PIC Utama: ' . $picUsername : 'Belum ada PIC Utama')
                            . ($secondaryUsers->isNotEmpty() ? ' · Secondary: ' . $secondaryUsers->implode(', ') : ''),
                        'barang_options' => $barangOptions,
                    ];
                })
                ->unique('nama')
                ->values(),
            'daftarBarang' => DB::table('detail_pindah_barang')
                ->join('barang', 'detail_pindah_barang.barang_id', '=', 'barang.id')
                ->leftJoin('kategori', 'barang.kategori_id', '=', 'kategori.id')
                ->select(
                    'barang.id',
                    'barang.nama_barang as nama',
                    'barang.kategori_id',
                    'kategori.nama_kategori as kategori_nama',
                    DB::raw('SUM(COALESCE(detail_pindah_barang.jumlah_baik, 0) + COALESCE(detail_pindah_barang.jumlah_kurang_baik, 0) + COALESCE(detail_pindah_barang.jumlah_rusak, 0)) as total_barang')
                )
                ->whereNull('detail_pindah_barang.deleted_at')
                ->whereNull('barang.deleted_at')
                ->groupBy('barang.id', 'barang.nama_barang', 'barang.kategori_id', 'kategori.nama_kategori')
                ->orderBy('barang.nama_barang')
                ->get()
                ->map(fn($b) => (object)[
                    'id' => $b->id,
                    'nama' => $b->nama,
                    'meta' => $b->total_barang . ' barang pindah',
                    'kategori_id' => $b->kategori_id,
                    'kategori_nama' => $b->kategori_nama,
                ]),
            'daftarKategori' => DB::table('detail_pindah_barang')
                ->join('barang', 'detail_pindah_barang.barang_id', '=', 'barang.id')
                ->join('kategori', 'barang.kategori_id', '=', 'kategori.id')
                ->select('kategori.nama_kategori as nama', DB::raw('COUNT(DISTINCT barang.id) as total_barang'))
                ->whereNull('detail_pindah_barang.deleted_at')
                ->whereNull('barang.deleted_at')
                ->whereNull('kategori.deleted_at')
                ->groupBy('kategori.nama_kategori')
                ->orderBy('kategori.nama_kategori')
                ->get()
                ->map(fn($k) => (object)[
                    'nama' => $k->nama,
                    'meta' => $k->total_barang . ' barang pindah',
                ]),
            'statusDipilih' => $statusDipilih,
            'detailId' => $detailId,
            'detailTransaksi' => $detailTransaksi,
            'editTransaksi' => $editTransaksi,
        ]));
    }

    public function tambah(): RedirectResponse
    {
        return redirect()->route('pindah-barang', ['open_form' => 1]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $validated = $this->validatePindahBarang($request);
        $user = $request->user();
        $asal = Ruangan::findOrFail((int) $validated['ruangan_asal_id']);
        $tujuan = Ruangan::findOrFail((int) $validated['ruangan_tujuan_id']);
        $items = $this->normalizedItems($validated['items']);

        if (! $this->userHasRuangan($user, $asal->id)) {
            return back()->withErrors(['ruangan_asal_id' => 'Pilih ruangan asal yang menjadi tanggung jawab Anda.'])->withInput();
        }

        if (! $user->hasPermission('pindah_barang.review')) {
            DB::transaction(function () use ($validated, $user, $asal, $tujuan, $items) {
                $mutasi = PindahBarang::create([
                    'ruangan_asal_id' => $asal->id,
                    'ruangan_tujuan_id' => $tujuan->id,
                    'catatan' => trim((string) ($validated['catatan'] ?? '')) ?: null,
                    'status' => 'pending',
                    'created_by' => $user->id,
                ]);

                foreach ($items as $item) {
                    DetailPindahBarang::create([
                        'pindah_barang_id' => $mutasi->id,
                        'barang_id' => $item['barang_id'],
                        'jumlah_baik' => $item['jumlah_baik'],
                        'jumlah_kurang_baik' => $item['jumlah_kurang_baik'],
                        'jumlah_rusak' => $item['jumlah_rusak'],
                    ]);
                }

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'pindah_barang',
                    'data_id' => $mutasi->id,
                    'nama_data' => $asal->nama_ruangan . ' → ' . $tujuan->nama_ruangan,
                    'aksi' => 'REQUEST',
                    'catatan' => 'Permintaan pemindahan ruangan dibuat. Status: Pending.'
                ]);
            });

            return redirect()->route('pindah-barang')->with('success', 'Permintaan pemindahan barang berhasil dikirim dan menunggu tinjauan.');
        }

        // Auto-approved when user has Setujui / Tolak Pindah Barang.
        try {
            DB::transaction(function () use ($validated, $user, $asal, $tujuan, $items) {
                foreach ($items as $item) {
                    $this->pastikanStokRuanganCukup($asal->id, $item);
                }

                $mutasi = PindahBarang::create([
                    'ruangan_asal_id' => $asal->id,
                    'ruangan_tujuan_id' => $tujuan->id,
                    'catatan' => trim((string) ($validated['catatan'] ?? '')) ?: null,
                    'status' => 'approved',
                    'created_by' => $user->id,
                    'reviewed_by' => $user->id,
                    'reviewed_at' => now(),
                ]);

                foreach ($items as $item) {
                    DetailPindahBarang::create([
                        'pindah_barang_id' => $mutasi->id,
                        'barang_id' => $item['barang_id'],
                        'jumlah_baik' => $item['jumlah_baik'],
                        'jumlah_kurang_baik' => $item['jumlah_kurang_baik'],
                        'jumlah_rusak' => $item['jumlah_rusak'],
                    ]);

                    $this->mutasiStokRuangan($asal->id, $tujuan->id, $item);
                }

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'pindah_barang',
                    'data_id' => $mutasi->id,
                    'nama_data' => $asal->nama_ruangan . ' → ' . $tujuan->nama_ruangan,
                    'aksi' => 'CREATE',
                    'catatan' => 'Pindah Barang dibuat dan otomatis disetujui karena pelaku memiliki hak Setujui / Tolak Pindah Barang.',
                ]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            if ($exception->getStatusCode() === 422) {
                return back()->withInput()->withErrors([
                    'items' => 'Stok ruangan asal tidak mencukupi untuk pemindahan ini.',
                ]);
            }

            throw $exception;
        }

        return redirect()->route('pindah-barang')->with('success', 'Pindah Barang berhasil disimpan.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $this->validatePindahBarang($request);
        $mutasi = PindahBarang::with(['asal', 'tujuan', 'detail'])->findOrFail($id);
        $asalBaru = Ruangan::findOrFail((int) $validated['ruangan_asal_id']);
        $tujuanBaru = Ruangan::findOrFail((int) $validated['ruangan_tujuan_id']);
        $itemsBaru = $this->normalizedItems($validated['items']);

        try {
            DB::transaction(function () use ($mutasi, $asalBaru, $tujuanBaru, $itemsBaru, $validated) {
                if ($mutasi->isApproved()) {
                    foreach ($mutasi->detail as $detailLama) {
                        $itemLama = [
                            'barang_id' => $detailLama->barang_id,
                            'jumlah_baik' => $detailLama->jumlah_baik,
                            'jumlah_kurang_baik' => $detailLama->jumlah_kurang_baik,
                            'jumlah_rusak' => $detailLama->jumlah_rusak,
                        ];
                        $this->pastikanStokRuanganCukup($mutasi->ruangan_tujuan_id, $itemLama);
                        $this->mutasiStokRuangan($mutasi->ruangan_tujuan_id, $mutasi->ruangan_asal_id, $itemLama);
                    }
                }

                $mutasi->detail()->delete();
                $mutasi->update([
                    'ruangan_asal_id' => $asalBaru->id,
                    'ruangan_tujuan_id' => $tujuanBaru->id,
                    'catatan' => trim((string) ($validated['catatan'] ?? '')) ?: null,
                ]);

                foreach ($itemsBaru as $itemBaru) {
                    DetailPindahBarang::create([
                        'pindah_barang_id' => $mutasi->id,
                        'barang_id' => $itemBaru['barang_id'],
                        'jumlah_baik' => $itemBaru['jumlah_baik'],
                        'jumlah_kurang_baik' => $itemBaru['jumlah_kurang_baik'],
                        'jumlah_rusak' => $itemBaru['jumlah_rusak'],
                    ]);

                    if ($mutasi->isApproved()) {
                        $this->pastikanStokRuanganCukup($asalBaru->id, $itemBaru);
                        $this->mutasiStokRuangan($asalBaru->id, $tujuanBaru->id, $itemBaru);
                    }
                }

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'pindah_barang',
                    'data_id' => $mutasi->id,
                    'nama_data' => ($asalBaru->nama_ruangan ?? '-') . ' → ' . ($tujuanBaru->nama_ruangan ?? '-'),
                    'aksi' => 'UPDATE',
                    'catatan' => 'Transaksi pindah barang diperbarui.',
                ]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            if ($exception->getStatusCode() === 422) {
                return back()->withInput()->withErrors([
                    'items' => 'Stok ruangan tidak mencukupi untuk memperbarui transaksi ini.',
                ]);
            }

            throw $exception;
        }

        return redirect()->route('pindah-barang', ['detail' => $mutasi->id])->with('success', 'Pindah barang berhasil diperbarui.');
    }

    public function setujui(Request $request, int $id): RedirectResponse
    {
        $mutasi = null;

        try {
            DB::transaction(function () use ($id, $request, &$mutasi) {
                $mutasi = PindahBarang::with(['asal', 'tujuan', 'detail'])->lockForUpdate()->findOrFail($id);

                if (! $mutasi->isPending()) {
                    abort(409, 'Permintaan ini sudah diproses.');
                }
                foreach ($mutasi->detail as $detail) {
                    $item = [
                        'barang_id' => $detail->barang_id,
                        'jumlah_baik' => $detail->jumlah_baik,
                        'jumlah_kurang_baik' => $detail->jumlah_kurang_baik,
                        'jumlah_rusak' => $detail->jumlah_rusak,
                    ];
                    $this->pastikanStokRuanganCukup($mutasi->ruangan_asal_id, $item);
                    $this->mutasiStokRuangan($mutasi->ruangan_asal_id, $mutasi->ruangan_tujuan_id, $item);
                }

                $mutasi->update([
                    'status' => 'approved',
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'alasan_penolakan' => null,
                ]);

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'pindah_barang',
                    'data_id' => $mutasi->id,
                    'nama_data' => $mutasi->asal->nama_ruangan . ' → ' . $mutasi->tujuan->nama_ruangan,
                    'aksi' => 'APPROVE',
                    'catatan' => 'Permintaan pemindahan barang disetujui.',
                ]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            if ($exception->getStatusCode() === 409) {
                return back()->with('error', $exception->getMessage());
            }

            if ($exception->getStatusCode() === 422) {
                return back()->with('error', 'Stok ruangan asal tidak mencukupi saat ini untuk menyetujui pemindahan.');
            }

            throw $exception;
        }

        return back()->with('success', 'Permintaan pemindahan barang berhasil disetujui.');
    }

    public function tolak(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:255'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $mutasi = PindahBarang::with(['asal', 'tujuan'])->findOrFail($id);

        if (! $mutasi->isPending()) {
            return back()->with('error', 'Permintaan ini sudah diproses.');
        }

        $mutasi->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'alasan_penolakan' => trim($validated['alasan_penolakan']),
        ]);

        LogEditHelper::catatAksi([
            'nama_tabel' => 'pindah_barang',
            'data_id' => $mutasi->id,
            'nama_data' => $mutasi->asal->nama_ruangan . ' → ' . $mutasi->tujuan->nama_ruangan,
            'aksi' => 'REJECT',
            'catatan' => 'Permintaan pemindahan barang ditolak. Alasan: ' . trim($validated['alasan_penolakan']),
        ]);

        return back()->with('success', 'Permintaan pemindahan barang berhasil ditolak.');
    }

    public function hapus(Request $request, int $id): RedirectResponse
    {
        $mutasi = PindahBarang::with(['asal', 'tujuan', 'detail'])->findOrFail($id);
        $restoreStock = $request->boolean('restore_stock', true);

        try {
            DB::transaction(function () use ($mutasi, $restoreStock) {
                if ($mutasi->isApproved() && $restoreStock) {
                    foreach ($mutasi->detail as $detail) {
                        $item = [
                            'barang_id' => $detail->barang_id,
                            'jumlah_baik' => $detail->jumlah_baik,
                            'jumlah_kurang_baik' => $detail->jumlah_kurang_baik,
                            'jumlah_rusak' => $detail->jumlah_rusak,
                        ];

                        $this->pastikanStokRuanganCukup($mutasi->ruangan_tujuan_id, $item);
                        $this->mutasiStokRuangan($mutasi->ruangan_tujuan_id, $mutasi->ruangan_asal_id, $item);
                    }
                }

                $mutasi->detail()->delete();
                $mutasi->delete();

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'pindah_barang',
                    'data_id' => $mutasi->id,
                    'nama_data' => ($mutasi->asal?->nama_ruangan ?? '-') . ' → ' . ($mutasi->tujuan?->nama_ruangan ?? '-'),
                    'aksi' => 'DELETE',
                    'catatan' => $restoreStock ? 'Kembalikan stok: Ya' : 'Kembalikan stok: Tidak',
                ]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            if ($exception->getStatusCode() === 422) {
                return redirect()->route('pindah-barang')->with('error', 'Stok ruangan tujuan tidak cukup untuk membatalkan pindah barang ini.');
            }

            throw $exception;
        }

        return redirect()->route('pindah-barang')->with('success', 'Pindah barang berhasil dihapus.');
    }

    public function hapusMassal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:pindah_barang,id'],
        ], [
            'ids.required' => 'Pilih minimal satu pindah barang untuk dihapus.',
        ]);

        $restoreStock = $request->boolean('restore_stock', true);
        $jumlah = 0;

        try {
            DB::transaction(function () use ($validated, $restoreStock, &$jumlah) {
                $list = PindahBarang::with(['asal', 'tujuan', 'detail'])->whereIn('id', $validated['ids'])->orderByDesc('id')->get();

                foreach ($list as $mutasi) {
                    if ($mutasi->isApproved() && $restoreStock) {
                        foreach ($mutasi->detail as $detail) {
                            $item = [
                                'barang_id' => $detail->barang_id,
                                'jumlah_baik' => $detail->jumlah_baik,
                                'jumlah_kurang_baik' => $detail->jumlah_kurang_baik,
                                'jumlah_rusak' => $detail->jumlah_rusak,
                            ];

                            $this->pastikanStokRuanganCukup($mutasi->ruangan_tujuan_id, $item);
                            $this->mutasiStokRuangan($mutasi->ruangan_tujuan_id, $mutasi->ruangan_asal_id, $item);
                        }
                    }

                    $mutasi->detail()->delete();
                    $mutasi->delete();

                    LogEditHelper::catatAksi([
                        'nama_tabel' => 'pindah_barang',
                        'data_id' => $mutasi->id,
                        'nama_data' => ($mutasi->asal?->nama_ruangan ?? '-') . ' → ' . ($mutasi->tujuan?->nama_ruangan ?? '-'),
                        'aksi' => 'DELETE',
                        'catatan' => $restoreStock ? 'Kembalikan stok: Ya' : 'Kembalikan stok: Tidak',
                    ]);

                    $jumlah++;
                }
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            if ($exception->getStatusCode() === 422) {
                return redirect()->route('pindah-barang')->with('error', 'Stok ruangan tujuan tidak cukup untuk membatalkan salah satu pindah barang.');
            }

            throw $exception;
        }

        return redirect()->route('pindah-barang')->with('success', $jumlah . ' pindah barang berhasil dihapus.');
    }

    public function exportDocx(Request $request, DocxTableExportService $exportService)
    {
        return $exportService->download('Daftar Pindah Barang', ['No', 'Tanggal', 'Asal', 'Tujuan', 'Jumlah Barang', 'Status', 'Pembuat', 'Catatan'], $this->exportRows($request), 'pindah-barang-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $exportService)
    {
        return $exportService->download('Daftar Pindah Barang', ['No', 'Tanggal', 'Asal', 'Tujuan', 'Jumlah Barang', 'Status', 'Pembuat', 'Catatan'], $this->exportRows($request), 'pindah-barang-' . now()->format('Ymd-His'));
    }

    public function exportDetailDocx(Request $request, int $id, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        $transaksi = PindahBarang::with(['detail.barang.kategori', 'asal', 'tujuan', 'pembuat'])->findOrFail($id);
        if (! $this->canView($request->user(), $transaksi)) {
            return redirect()->route('pindah-barang')->with('error', 'Anda tidak punya hak akses untuk melihat detail pindah barang itu.');
        }
        $rows = $transaksi->detail->map(fn ($detail, $index) => [
            $index + 1,
            $detail->barang?->kategori?->nama_kategori ?? '-',
            $detail->barang?->nama_barang ?? '-',
            $detail->jumlah_baik,
            $detail->jumlah_kurang_baik,
            $detail->jumlah_rusak,
            (int) $detail->jumlah_baik + (int) $detail->jumlah_kurang_baik + (int) $detail->jumlah_rusak,
        ])->toArray();

        $meta = [
            'Tanggal' => optional($transaksi->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            'Asal' => $transaksi->asal?->nama_ruangan ?? '-',
            'Tujuan' => $transaksi->tujuan?->nama_ruangan ?? '-',
            'Pembuat' => $transaksi->pembuat?->username ?? '-',
            'Status' => $this->statusLabel($transaksi->status),
        ];

        return $docx->download('Detail Pindah Barang', ['No', 'Kategori', 'Barang', 'Baik', 'Kurang Baik', 'Rusak', 'Total'], $rows, 'pindah-barang-detail-' . $id . '-' . now()->format('Ymd-His'), $meta);
    }

    public function exportDetailPdf(Request $request, int $id, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        $transaksi = PindahBarang::with(['detail.barang.kategori', 'asal', 'tujuan', 'pembuat'])->findOrFail($id);
        if (! $this->canView($request->user(), $transaksi)) {
            return redirect()->route('pindah-barang')->with('error', 'Anda tidak punya hak akses untuk melihat detail pindah barang itu.');
        }
        $rows = $transaksi->detail->map(fn ($detail, $index) => [
            $index + 1,
            $detail->barang?->kategori?->nama_kategori ?? '-',
            $detail->barang?->nama_barang ?? '-',
            $detail->jumlah_baik,
            $detail->jumlah_kurang_baik,
            $detail->jumlah_rusak,
            (int) $detail->jumlah_baik + (int) $detail->jumlah_kurang_baik + (int) $detail->jumlah_rusak,
        ])->toArray();

        $meta = [
            'Tanggal' => optional($transaksi->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            'Asal' => $transaksi->asal?->nama_ruangan ?? '-',
            'Tujuan' => $transaksi->tujuan?->nama_ruangan ?? '-',
            'Pembuat' => $transaksi->pembuat?->username ?? '-',
            'Status' => $this->statusLabel($transaksi->status),
        ];

        return $pdf->download('Detail Pindah Barang', ['No', 'Kategori', 'Barang', 'Baik', 'Kurang Baik', 'Rusak', 'Total'], $rows, 'pindah-barang-detail-' . $id . '-' . now()->format('Ymd-His'), $meta);
    }

    private function exportRows(Request $request): array
    {
        $user = $request->user();
        $statusDipilih = collect($request->input('status', []))
            ->filter(fn ($s) => in_array($s, ['pending', 'approved', 'rejected'], true))
            ->values();

        return $this->filteredQuery($request, $user, $statusDipilih)->get()->map(function (PindahBarang $item, int $index) {
            return [
                $index + 1,
                optional($item->created_at)->format('d/m/Y H:i'),
                $item->asal?->nama_ruangan ?? '-',
                $item->tujuan?->nama_ruangan ?? '-',
                $item->detail_count . ' item',
                $this->statusLabel($item->status),
                $item->pembuat?->username ?? '-',
                $item->catatan ?? '-',
            ];
        })->all();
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

    private function formData(Request $request, ?PindahBarang $editTransaksi = null): array
    {
        $defaultItems = $editTransaksi
            ? $editTransaksi->detail->map(fn ($detail) => [
                'barang_id' => $detail->barang_id,
                'barang_nama' => $detail->barang?->nama_barang ?? '',
                'jumlah_baik' => $detail->jumlah_baik,
                'jumlah_kurang_baik' => $detail->jumlah_kurang_baik,
                'jumlah_rusak' => $detail->jumlah_rusak,
            ])->values()->all()
            : [[
                'barang_id' => '',
                'barang_nama' => '',
                'jumlah_baik' => 0,
                'jumlah_kurang_baik' => 0,
                'jumlah_rusak' => 0,
            ]];

        return [
            'ruanganList' => $this->ruanganOptionsForUser($request->user()),
            'barangList' => Barang::query()->orderBy('nama_barang')->get(),
            'items' => old('items', $defaultItems),
            'formRuanganAsalId' => old('ruangan_asal_id', $editTransaksi?->ruangan_asal_id),
            'formRuanganTujuanId' => old('ruangan_tujuan_id', $editTransaksi?->ruangan_tujuan_id),
            'formCatatan' => old('catatan', $editTransaksi?->catatan),
        ];
    }

    private function canView(User $user, PindahBarang $mutasi): bool
    {
        return $user->isManager()
            || $user->isAdmin()
            || $user->hasPermission('pindah_barang.review')
            || $mutasi->created_by === $user->id;
    }

    private function authorizeView(User $user, PindahBarang $mutasi): void
    {
        if (! $this->canView($user, $mutasi)) {
            abort(403);
        }
    }

    private function ruanganOptionsForUser(User $user)
    {
        return Ruangan::query()
            ->with(['guruLinks.role', 'stok.barang'])
            ->when($user->isTeacher() && ! $user->hasPermission('ruangan.manage'), function ($query) use ($user) {
                $query->whereHas('guruLinks', fn ($guruQuery) => $guruQuery->where('users.id', $user->id));
            })
            ->orderBy('nama_ruangan')
            ->get()
            ->map(function (Ruangan $ruangan) {
                $barangOptions = $ruangan->stok
                    ->filter(fn ($stok) => (int) $stok->total() > 0)
                    ->map(fn ($stok) => [
                        'id' => $stok->barang_id,
                        'nama' => $stok->barang?->nama_barang,
                        'meta' => 'B:' . (int) $stok->stok_baik . ' · KB:' . (int) $stok->stok_kurang_baik . ' · R:' . (int) $stok->stok_rusak,
                    ])
                    ->filter(fn ($barang) => filled($barang['nama'] ?? null))
                    ->values();

                $ruangan->setAttribute('barang_options', $barangOptions);

                return $ruangan;
            });
    }

    private function userHasRuangan(User $user, int $ruanganId): bool
    {
        if (! $user->isTeacher() || $user->hasPermission('ruangan.manage')) {
            return true;
        }

        return $user->hasRuanganAccess($ruanganId);
    }

    private function validatePindahBarang(Request $request): array
    {
        $validator = Validator::make($request->all(), [
                        'ruangan_asal_id' => ['required', 'integer', 'exists:ruangan,id'],
            'ruangan_tujuan_id' => ['required', 'integer', 'exists:ruangan,id'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.barang_id' => ['nullable', 'integer'],
            'items.*.barang_nama' => ['nullable', 'string', 'max:80'],
            'items.*.jumlah_baik' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'items.*.jumlah_kurang_baik' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'items.*.jumlah_rusak' => ['nullable', 'integer', 'min:0', 'max:999999'],
        ], [
                        'ruangan_asal_id.required' => 'Ruangan asal wajib dipilih.',
            'ruangan_tujuan_id.required' => 'Ruangan tujuan wajib dipilih.',
        ]);

        $validator->after(function ($validator) use ($request) {
            $user = $request->user();
            $asalId = (int) $request->input('ruangan_asal_id');
            $tujuanId = (int) $request->input('ruangan_tujuan_id');

            if ($asalId === $tujuanId && $asalId > 0) {
                $validator->errors()->add('ruangan_tujuan_id', 'Ruangan tujuan harus berbeda dari ruangan asal.');
            }

            foreach ((array) $request->input('items', []) as $index => $item) {
                $barangId = $this->resolveBarangId($item);
                if ($barangId <= 0) {
                    $validator->errors()->add("items.$index.barang_nama", 'Barang harus dipilih dari daftar yang tersedia.');
                    continue;
                }

                $stokAsal = StokRuangan::query()
                    ->where('ruangan_id', $asalId)
                    ->where('barang_id', $barangId)
                    ->first();

                if (! $stokAsal || $stokAsal->total() <= 0) {
                    $validator->errors()->add("items.$index.barang_nama", 'Barang harus dipilih dari daftar di ruangan asal.');
                }

                if (((int) ($item['jumlah_baik'] ?? 0) + (int) ($item['jumlah_kurang_baik'] ?? 0) + (int) ($item['jumlah_rusak'] ?? 0)) <= 0) {
                    $validator->errors()->add("items.$index.jumlah_baik", 'Minimal satu jumlah barang harus diisi.');
                }
            }
        });

        return $validator->validate();
    }

    private function filteredQuery(Request $request, $user, $statusDipilih = null)
    {
        $query = PindahBarang::query()
            ->with(['asal', 'tujuan', 'detail.barang', 'pembuat', 'reviewer'])
            ->withCount('detail');

        if ($user->isTeacher() && ! $user->hasPermission('pindah_barang.view')) {
            $query->where('created_by', $user->id);
        }

        if ($statusDipilih && $statusDipilih->isNotEmpty()) {
            $query->whereIn('status', $statusDipilih->all());
        } elseif ($request->filled('status') && !is_array($request->input('status'))) {
            $query->where('status', $request->input('status'));
        }

        $urutan = trim((string) $request->input('urutan', $request->input('urut', 'tanggal')));
        $arah = strtolower(trim((string) $request->input('arah', 'desc')));
        if (! in_array($arah, ['asc', 'desc'], true)) {
            $arah = 'desc';
        }

        return $query
            ->when($request->filled('asal'), function ($query) use ($request) {
                $asal = trim((string) $request->input('asal'));
                $query->whereHas('asal', fn ($ruanganQuery) => $ruanganQuery->where('nama_ruangan', 'like', '%' . $asal . '%'));
            })
            ->when($request->filled('tujuan'), function ($query) use ($request) {
                $tujuan = trim((string) $request->input('tujuan'));
                $query->whereHas('tujuan', fn ($ruanganQuery) => $ruanganQuery->where('nama_ruangan', 'like', '%' . $tujuan . '%'));
            })
            ->when($request->filled('kategori'), function ($query) use ($request) {
                $kategori = trim((string) $request->input('kategori'));
                $query->whereHas('detail.barang.kategori', fn ($kategoriQuery) => $kategoriQuery->where('nama_kategori', 'like', '%' . $kategori . '%'));
            })
            ->when($request->filled('barang'), function ($query) use ($request) {
                $barang = trim((string) $request->input('barang'));
                $query->whereHas('detail.barang', fn ($barangQuery) => $barangQuery->where('nama_barang', 'like', '%' . $barang . '%'));
            })
            ->when($request->filled('mulai'), fn ($query) => $query->whereDate('created_at', '>=', $request->input('mulai')))
            ->when($request->filled('selesai'), fn ($query) => $query->whereDate('created_at', '<=', $request->input('selesai')))
            ->when(in_array($urutan, ['nama_ruangan', 'ruangan_asal', 'asal'], true), function ($query) use ($arah) {
                $query->leftJoin('ruangan as ruangan_asal_filter', 'pindah_barang.ruangan_asal_id', '=', 'ruangan_asal_filter.id')
                    ->select('pindah_barang.*')
                    ->orderBy('ruangan_asal_filter.nama_ruangan', $arah)
                    ->orderBy('pindah_barang.id', 'desc');
            }, function ($query) use ($urutan, $arah) {
                if (in_array($urutan, ['jumlah_barang', 'jumlah'], true)) {
                    $query->orderBy('detail_count', $arah);
                } else {
                    $query->orderBy('created_at', $arah);
                }
                $query->orderBy('id', 'desc');
            });
    }

    private function normalizedItems(array $items): array
    {
        return collect($items)->map(fn (array $item) => [
            'barang_id' => $this->resolveBarangId($item),
            'jumlah_baik' => (int) ($item['jumlah_baik'] ?? 0),
            'jumlah_kurang_baik' => (int) ($item['jumlah_kurang_baik'] ?? 0),
            'jumlah_rusak' => (int) ($item['jumlah_rusak'] ?? 0),
        ])->all();
    }

    private function resolveBarangId(array $item): int
    {
        $barangId = (int) ($item['barang_id'] ?? 0);
        if ($barangId > 0) {
            return $barangId;
        }

        return (int) Barang::query()->where('nama_barang', trim((string) ($item['barang_nama'] ?? '')))->value('id');
    }

    private function pastikanStokRuanganCukup(int $ruanganId, array $item): void
    {
        $stok = StokRuangan::query()->where('ruangan_id', $ruanganId)->where('barang_id', $item['barang_id'])->lockForUpdate()->first();
        if (! $stok || $stok->stok_baik < $item['jumlah_baik'] || $stok->stok_kurang_baik < $item['jumlah_kurang_baik'] || $stok->stok_rusak < $item['jumlah_rusak']) {
            abort(422, 'Stok ruangan asal tidak mencukupi untuk pemindahan ini.');
        }
    }

    private function mutasiStokRuangan(int $asalId, int $tujuanId, array $item): void
    {
        $stokAsal = StokRuangan::query()->where('ruangan_id', $asalId)->where('barang_id', $item['barang_id'])->lockForUpdate()->firstOrFail();

        if ($stokAsal->stok_baik < $item['jumlah_baik'] || $stokAsal->stok_kurang_baik < $item['jumlah_kurang_baik'] || $stokAsal->stok_rusak < $item['jumlah_rusak']) {
            abort(422, 'Stok ruangan asal tidak mencukupi untuk pemindahan ini.');
        }

        $stokAsal->decrement('stok_baik', $item['jumlah_baik']);
        $stokAsal->decrement('stok_kurang_baik', $item['jumlah_kurang_baik']);
        $stokAsal->decrement('stok_rusak', $item['jumlah_rusak']);

        $stokTujuan = StokRuangan::query()->firstOrCreate([
            'ruangan_id' => $tujuanId,
            'barang_id' => $item['barang_id'],
        ], [
            'stok_baik' => 0,
            'stok_kurang_baik' => 0,
            'stok_rusak' => 0,
        ]);

        $stokTujuan->increment('stok_baik', $item['jumlah_baik']);
        $stokTujuan->increment('stok_kurang_baik', $item['jumlah_kurang_baik']);
        $stokTujuan->increment('stok_rusak', $item['jumlah_rusak']);
    }
}
