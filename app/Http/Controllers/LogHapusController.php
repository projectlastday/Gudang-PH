<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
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
use App\Models\StokRuangan;
use App\Models\User;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use App\Support\LogEditHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LogHapusController extends Controller
{
    public function index(Request $request): View
    {
        $tipeDipilih = collect($request->input('tipe', []))
            ->filter(fn ($item) => filled($item))
            ->values();

        $daftarPelaku = User::withTrashed()
            ->whereIn('id', $this->baseQuery()->distinct()->pluck('user_id'))
            ->with('role')
            ->get()
            ->map(fn($u) => [
                'username' => $u->username,
                'role' => $u->roleLabel()
            ])
            ->sortBy('username')
            ->values();

        $daftarData = $this->baseQuery()
            ->select('nama_data', 'nama_tabel')
            ->whereNotNull('nama_data')
            ->get()
            ->groupBy('nama_data')
            ->map(fn($group) => [
                'nama' => $group->first()->nama_data,
                'tipe' => str($group->first()->nama_tabel)->replace('_', ' ')->title()
            ])
            ->sortBy('nama')
            ->values();

        $daftarCatatan = $this->baseQuery()
            ->whereNotNull('catatan')
            ->where('catatan', '!=', '')
            ->orderBy('catatan')
            ->pluck('catatan')
            ->unique()
            ->values();

        $paginator = $this->filteredQuery($request)->paginate(20)->withQueryString();
        $prepared = $this->siapkanDataLog(collect($paginator->items()));
        $paginator->setCollection($prepared);

        $detailLog = null;
        $detailPayload = null;
        $detailLogId = (int) $request->input('detail_log', 0);

        if ($detailLogId > 0) {
            $detailLog = $this->baseQuery()->find($detailLogId);

            if ($detailLog instanceof AuditLog) {
                $detailLog->bisa_dipulihkan = $this->isLogRestorable($detailLog);
                $detailPayload = $this->buildDetailPayload($detailLog);
            }
        }

        return view('pages.log-hapus', [
            'judul' => 'Log Hapus',
            'data' => $paginator,
            'tipeDipilih' => $tipeDipilih,
            'daftarData' => $daftarData,
            'daftarCatatan' => $daftarCatatan,
            'daftarPelaku' => $daftarPelaku,
            'detailLog' => $detailLog,
            'detailPayload' => $detailPayload,
            'detailLogId' => $detailLogId,
        ]);
    }

    public function hapusLogMassal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:log_audit,id'],
        ], [
            'ids.required' => 'Pilih minimal satu log untuk dihapus.',
        ]);

        $logs = $this->baseQuery()
            ->whereIn('id', $validated['ids'])
            ->get();

        $jumlahPermanen = 0;
        $jumlahLogDibersihkan = 0;

        foreach ($logs as $log) {
            if ($this->hapusDataTerkaitDariLog($log)) {
                $jumlahPermanen++;
                continue;
            }

            $jumlahLogDibersihkan += AuditLog::query()
                ->whereKey($log->id)
                ->delete();
        }

        $pesan = $jumlahPermanen . ' data berhasil dihapus permanen.';
        if ($jumlahLogDibersihkan > 0) {
            $pesan .= ' ' . $jumlahLogDibersihkan . ' log tanpa data aktif juga dibersihkan.';
        }

        return redirect()->route('log-hapus')->with('success', $pesan);
    }

    public function exportDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        return $docx->download('Laporan Log Hapus', ['No', 'Tanggal', 'Pelaku', 'Tipe', 'Data', 'Catatan'], $this->exportRows($request), 'log-hapus-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        return $pdf->download('Laporan Log Hapus', ['No', 'Tanggal', 'Pelaku', 'Tipe', 'Data', 'Catatan'], $this->exportRows($request), 'log-hapus-' . now()->format('Ymd-His'));
    }

    private function exportRows(Request $request): array
    {
        return $this->siapkanDataLog($this->filteredQuery($request)->get())->map(function (AuditLog $item, int $index) {
            return [
                $index + 1,
                optional($item->created_at)->format('d/m/Y H:i'),
                $item->user?->username ?? '-',
                str($item->nama_tabel)->replace('_', ' ')->title(),
                $item->nama_data,
                $item->catatan ?: '-',
            ];
        })->all();
    }

    public function pulihkanMassal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:log_audit,id'],
            'visible_ids' => ['required', 'array', 'min:1'],
            'visible_ids.*' => ['integer', 'exists:log_audit,id'],
        ], [
            'ids.required' => 'Pilih minimal satu log untuk dipulihkan.',
            'visible_ids.required' => 'Data halaman aktif belum terbaca. Refresh halaman lalu coba lagi.',
        ]);

        $idsHalamanAktif = collect($validated['visible_ids'])->map(fn ($id) => (int) $id)->unique();
        $idsDipilih = collect($validated['ids'])->map(fn ($id) => (int) $id)->intersect($idsHalamanAktif)->values();

        if ($idsDipilih->isEmpty()) {
            return back()->withErrors(['ids' => 'Pilih minimal satu log pada halaman pagination aktif.']);
        }

        $logs = AuditLog::query()
            ->where('aksi', 'DELETE')
            ->where('nama_tabel', '!=', 'akun')
            ->whereIn('id', $idsDipilih->all())
            ->orderByDesc('id')
            ->get();

        $jumlahDipulihkan = 0;

        foreach ($logs as $log) {
            if ($this->pulihkanDariLog($log)) {
                $jumlahDipulihkan++;
            }
        }

        $pesan = $jumlahDipulihkan > 0
            ? $jumlahDipulihkan . ' data berhasil dipulihkan.'
            : 'Tidak ada data yang bisa dipulihkan dari pilihan.';

        return redirect()->route('log-hapus')->with('success', $pesan);
    }

    public function pulihkanSemua(): RedirectResponse
    {
        $jumlahDipulihkan = 0;

        foreach (Kategori::onlyTrashed()->get() as $kategori) {
            $kategori->restore();
            $this->hapusLogDeleteTerkait('kategori', $kategori->id);
            $jumlahDipulihkan++;

            LogEditHelper::catatAksi([
                'nama_tabel' => 'kategori',
                'data_id' => $kategori->id,
                'nama_data' => $kategori->nama_kategori,
                'aksi' => 'RESTORE',
            ]);
        }

        foreach (Ruangan::onlyTrashed()->get() as $ruangan) {
            $ruangan->restore();
            $this->hapusLogDeleteTerkait('ruangan', $ruangan->id);
            $jumlahDipulihkan++;

            LogEditHelper::catatAksi([
                'nama_tabel' => 'ruangan',
                'data_id' => $ruangan->id,
                'nama_data' => $ruangan->nama_ruangan,
                'aksi' => 'RESTORE',
            ]);
        }

        foreach (Barang::onlyTrashed()->get() as $barang) {
            $barang->restore();
            $this->hapusLogDeleteTerkait('barang', $barang->id);
            $jumlahDipulihkan++;

            LogEditHelper::catatAksi([
                'nama_tabel' => 'barang',
                'data_id' => $barang->id,
                'nama_data' => $barang->nama_barang,
                'aksi' => 'RESTORE',
            ]);
        }

        foreach (BarangMasuk::onlyTrashed()->get() as $barangMasuk) {
            $this->pulihkanBarangMasukInternal($barangMasuk);
            $jumlahDipulihkan++;
        }

        foreach (Penarikan::onlyTrashed()->get() as $penarikan) {
            if (! $this->bisaPulihkanPenarikan($penarikan)) {
                continue;
            }

            $this->pulihkanPenarikanInternal($penarikan);
            $jumlahDipulihkan++;
        }

        $pesan = $jumlahDipulihkan > 0
            ? 'Data berhasil dipulihkan semua.'
            : 'Tidak ada data yang bisa dipulihkan.';

        return redirect()->route('log-hapus')->with('success', $pesan);
    }

    public function pulihkanKategori(int $id): RedirectResponse
    {
        $kategori = Kategori::onlyTrashed()->find($id);

        if (! $kategori) {
            return redirect()->route('log-hapus')->with('success', 'Kategori sudah dipulihkan sebelumnya.');
        }

        if ($this->namaKategoriAktifSudahAda($kategori->nama_kategori)) {
            return redirect()->route('log-hapus')->with('error', 'Kategori tidak bisa dipulihkan karena nama kategori sudah dipakai data aktif.');
        }

        $jumlahBarangDipulihkan = $this->pulihkanKategoriBesertaBarang($kategori);

        $pesan = 'Kategori berhasil dipulihkan.';
        if ($jumlahBarangDipulihkan > 0) {
            $pesan .= ' ' . $jumlahBarangDipulihkan . ' barang terkait juga dipulihkan.';
        }

        return redirect()->route('log-hapus')->with('success', $pesan);
    }

    public function pulihkanRuangan(int $id): RedirectResponse
    {
        $ruangan = Ruangan::onlyTrashed()->with(['stok.barang'])->find($id);

        if (! $ruangan) {
            return redirect()->route('log-hapus')->with('success', 'Ruangan sudah dipulihkan sebelumnya.');
        }

        try {
            DB::transaction(function () use ($ruangan) {
                if ($this->restoreRuanganPerluBalikkanStok($ruangan->id)) {
                    foreach ($ruangan->stok as $stokRuangan) {
                        $barang = $stokRuangan->barang;
                        if (! $barang) {
                            continue;
                        }

                        if ($barang->stok_baik < (int) $stokRuangan->stok_baik
                            || $barang->stok_kurang_baik < (int) $stokRuangan->stok_kurang_baik
                            || $barang->stok_rusak < (int) $stokRuangan->stok_rusak) {
                            throw new \RuntimeException('Stok pusat tidak cukup untuk mengembalikan barang ke ruangan ini.');
                        }

                        $barang->decrement('stok_baik', (int) $stokRuangan->stok_baik);
                        $barang->decrement('stok_kurang_baik', (int) $stokRuangan->stok_kurang_baik);
                        $barang->decrement('stok_rusak', (int) $stokRuangan->stok_rusak);
                    }
                }

                $ruangan->restore();
                $this->hapusLogDeleteTerkait('ruangan', $ruangan->id);

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'ruangan',
                    'data_id' => $ruangan->id,
                    'nama_data' => $ruangan->nama_ruangan,
                    'aksi' => 'RESTORE',
                ]);
            });
        } catch (\RuntimeException $exception) {
            return redirect()->route('log-hapus')->with('error', $exception->getMessage());
        }

        return redirect()->route('log-hapus')->with('success', 'Ruangan berhasil dipulihkan.');
    }

    public function pulihkanBarang(int $id): RedirectResponse
    {
        $barang = Barang::onlyTrashed()->find($id);

        if (! $barang) {
            return redirect()->route('log-hapus')->with('success', 'Barang sudah dipulihkan sebelumnya.');
        }

        if ($this->namaBarangAktifSudahAda($barang->nama_barang)) {
            return redirect()->route('log-hapus')->with('error', 'Barang tidak bisa dipulihkan karena nama barang sudah dipakai data aktif.');
        }

        $barang->restore();
        $this->hapusLogDeleteTerkait('barang', $barang->id);

        LogEditHelper::catatAksi([
            'nama_tabel' => 'barang',
            'data_id' => $barang->id,
            'nama_data' => $barang->nama_barang,
            'aksi' => 'RESTORE',
        ]);

        return redirect()->route('log-hapus')->with('success', 'Barang berhasil dipulihkan.');
    }

    public function hapusKategori(int $id): RedirectResponse
    {
        $kategori = Kategori::onlyTrashed()->find($id);

        if (! $kategori) {
            return redirect()->route('log-hapus')->with('success', 'Kategori sudah dihapus permanen sebelumnya.');
        }

        AuditLog::query()
            ->where('nama_tabel', 'kategori')
            ->where('data_id', $kategori->id)
            ->where('aksi', 'DELETE')
            ->delete();

        $barangList = Barang::withTrashed()
            ->where('kategori_id', $kategori->id)
            ->get();
        $jumlahBarangDihapus = $barangList->count();

        DB::transaction(function () use ($kategori, $barangList) {
            foreach ($barangList as $barang) {
                $this->hapusBarangPermanenBesertaRelasi($barang);
            }

            $kategori->forceDelete();
        });

        $pesan = 'Kategori berhasil dihapus permanen.';
        if ($jumlahBarangDihapus > 0) {
            $pesan .= ' ' . $jumlahBarangDihapus . ' barang terkait juga dihapus permanen.';
        }

        return redirect()->route('log-hapus')->with('success', $pesan);
    }

    public function hapusRuangan(int $id): RedirectResponse
    {
        $ruangan = Ruangan::onlyTrashed()->find($id);

        if (! $ruangan) {
            return redirect()->route('log-hapus')->with('success', 'Ruangan sudah dihapus permanen sebelumnya.');
        }

        AuditLog::query()
            ->where('nama_tabel', 'ruangan')
            ->where('data_id', $ruangan->id)
            ->where('aksi', 'DELETE')
            ->delete();

        $ruangan->forceDelete();

        return redirect()->route('log-hapus')->with('success', 'Ruangan berhasil dihapus permanen.');
    }

    public function hapusBarang(int $id): RedirectResponse
    {
        $barang = Barang::onlyTrashed()->find($id);

        if (! $barang) {
            return redirect()->route('log-hapus')->with('success', 'Barang sudah dihapus permanen sebelumnya.');
        }

        $this->hapusBarangPermanenBesertaRelasi($barang);

        return redirect()->route('log-hapus')->with('success', 'Barang berhasil dihapus permanen beserta data terkait.');
    }

    public function pulihkanBarangMasuk(int $id): RedirectResponse
    {
        $barangMasuk = BarangMasuk::onlyTrashed()->find($id);

        if (! $barangMasuk) {
            return redirect()->route('log-hapus')->with('success', 'Barang masuk sudah dipulihkan sebelumnya.');
        }

        $this->pulihkanBarangMasukInternal($barangMasuk);

        return redirect()->route('log-hapus')->with('success', 'Barang masuk berhasil dipulihkan.');
    }

    public function hapusBarangMasuk(int $id): RedirectResponse
    {
        $barangMasuk = BarangMasuk::onlyTrashed()->find($id);

        if (! $barangMasuk) {
            return redirect()->route('log-hapus')->with('success', 'Barang masuk sudah dihapus permanen sebelumnya.');
        }

        AuditLog::query()
            ->where('nama_tabel', 'barang_masuk')
            ->where('data_id', $barangMasuk->id)
            ->where('aksi', 'DELETE')
            ->delete();

        DetailBarangMasuk::onlyTrashed()->where('barang_masuk_id', $barangMasuk->id)->forceDelete();
        $barangMasuk->forceDelete();

        return redirect()->route('log-hapus')->with('success', 'Barang masuk berhasil dihapus permanen.');
    }

    public function pulihkanPenarikan(int $id): RedirectResponse
    {
        $penarikan = Penarikan::onlyTrashed()->find($id);

        if (! $penarikan) {
            return redirect()->route('log-hapus')->with('success', 'Barang keluar sudah dipulihkan sebelumnya.');
        }

        if (! $this->bisaPulihkanPenarikan($penarikan)) {
            return redirect()->route('log-hapus')->with('error', 'Stok tidak cukup untuk memulihkan barang keluar ini.');
        }

        $this->pulihkanPenarikanInternal($penarikan);

        return redirect()->route('log-hapus')->with('success', 'Barang keluar berhasil dipulihkan.');
    }

    public function hapusPenarikan(int $id): RedirectResponse
    {
        $penarikan = Penarikan::onlyTrashed()->find($id);

        if (! $penarikan) {
            return redirect()->route('log-hapus')->with('success', 'Barang keluar sudah dihapus permanen sebelumnya.');
        }

        AuditLog::query()
            ->where('nama_tabel', 'barang_keluar')
            ->where('data_id', $penarikan->id)
            ->where('aksi', 'DELETE')
            ->delete();

        DetailPenarikan::onlyTrashed()->where('barang_keluar_id', $penarikan->id)->forceDelete();
        $penarikan->forceDelete();

        return redirect()->route('log-hapus')->with('success', 'Barang keluar berhasil dihapus permanen.');
    }

    public function pulihkanPindahBarang(int $id): RedirectResponse
    {
        $mutasi = PindahBarang::onlyTrashed()->with(['detail'])->find($id);

        if (! $mutasi) {
            return redirect()->route('log-hapus')->with('success', 'Pindah barang sudah dipulihkan sebelumnya.');
        }

        if (! $this->bisaPulihkanPindahBarang($mutasi)) {
            return redirect()->route('log-hapus')->with('error', 'Stok ruangan asal tidak cukup untuk memulihkan pindah barang ini.');
        }

        $this->pulihkanPindahBarangInternal($mutasi);

        return redirect()->route('log-hapus')->with('success', 'Pindah barang berhasil dipulihkan.');
    }

    public function hapusPindahBarang(int $id): RedirectResponse
    {
        $mutasi = PindahBarang::onlyTrashed()->find($id);

        if (! $mutasi) {
            return redirect()->route('log-hapus')->with('success', 'Pindah barang sudah dihapus permanen sebelumnya.');
        }

        AuditLog::query()
            ->where('nama_tabel', 'pindah_barang')
            ->where('data_id', $mutasi->id)
            ->where('aksi', 'DELETE')
            ->delete();

        DetailPindahBarang::onlyTrashed()->where('pindah_barang_id', $mutasi->id)->forceDelete();
        $mutasi->forceDelete();

        return redirect()->route('log-hapus')->with('success', 'Pindah barang berhasil dihapus permanen.');
    }

    public function pulihkanStokOpname(int $id): RedirectResponse
    {
        $stokOpname = StokOpname::onlyTrashed()->with('barang')->find($id);

        if (! $stokOpname) {
            return redirect()->route('log-hapus')->with('success', 'Stok opname sudah dipulihkan sebelumnya.');
        }

        if (! $this->bisaPulihkanStokOpname($stokOpname)) {
            return redirect()->route('log-hapus')->with('error', 'Stok pada kondisi asal tidak mencukupi untuk memulihkan stok opname ini.');
        }

        $this->pulihkanStokOpnameInternal($stokOpname);

        return redirect()->route('log-hapus')->with('success', 'Stok opname berhasil dipulihkan.');
    }

    public function hapusStokOpname(int $id): RedirectResponse
    {
        $stokOpname = StokOpname::onlyTrashed()->find($id);

        if (! $stokOpname) {
            return redirect()->route('log-hapus')->with('success', 'Stok opname sudah dihapus permanen sebelumnya.');
        }

        AuditLog::query()
            ->where('nama_tabel', 'stok_opname')
            ->where('data_id', $stokOpname->id)
            ->where('aksi', 'DELETE')
            ->delete();

        $stokOpname->forceDelete();

        return redirect()->route('log-hapus')->with('success', 'Stok opname berhasil dihapus permanen.');
    }

    private function baseQuery()
    {
        return AuditLog::query()
            ->with('user')
            ->where('aksi', 'DELETE')
            ->where('nama_tabel', '!=', 'akun');
    }

    private function filteredQuery(Request $request)
    {
        $query = $this->baseQuery();

        if ($request->filled('data')) {
            $query->where('nama_data', 'like', '%' . trim((string) $request->input('data')) . '%');
        }

        if ($request->filled('catatan')) {
            $query->where('catatan', 'like', '%' . trim((string) $request->input('catatan')) . '%');
        }

        if ($request->filled('pelaku')) {
            $pelaku = trim((string) $request->input('pelaku'));
            $query->whereHas('user', function (Builder $builder) use ($pelaku) {
                $builder->where('username', 'like', '%' . $pelaku . '%');
            });
        }

        $tipeDipilih = collect($request->input('tipe', []))
            ->filter(fn ($item) => filled($item))
            ->values();

        if ($tipeDipilih->isNotEmpty()) {
            $query->whereIn('nama_tabel', $tipeDipilih->all());
        }

        if ($request->filled('mulai')) {
            $query->whereDate('created_at', '>=', $request->input('mulai'));
        }

        if ($request->filled('selesai')) {
            $query->whereDate('created_at', '<=', $request->input('selesai'));
        }

        $arah = $request->get('arah', 'desc') === 'asc' ? 'asc' : 'desc';
        return $query->orderBy('created_at', $arah)->orderBy('id', $arah);
    }

    private function buildDetailPayload(AuditLog $log): ?array
    {
        return match ($log->nama_tabel) {
            'kategori' => $this->buildKategoriDetailPayload((int) $log->data_id),
            'ruangan' => $this->buildRuanganDetailPayload((int) $log->data_id),
            'barang' => ['type' => 'barang', 'model' => Barang::withTrashed()->with('kategori')->find($log->data_id)],
            'barang_masuk' => (function () use ($log) {
                $model = BarangMasuk::withTrashed()->with(['detail.barang', 'reviewer'])->find($log->data_id);
                $detail = DetailBarangMasuk::withTrashed()->with('barang.kategori')->where('barang_masuk_id', $log->data_id)->get();

                return [
                    'type' => 'barang_masuk',
                    'model' => $model,
                    'transaksi' => $model,
                    'detail' => $detail,
                    'items' => $detail->map(fn ($d) => [
                        'barang_id' => $d->barang_id,
                        'barang_nama' => $d->barang?->nama_barang,
                        'jumlah_baik' => (int) $d->jumlah_baik,
                        'jumlah_kurang_baik' => (int) $d->jumlah_kurang_baik,
                        'jumlah_rusak' => (int) $d->jumlah_rusak,
                    ])->values()->all(),
                    'barangList' => Barang::withTrashed()->orderBy('nama_barang')->get(),
                ];
            })(),
            'barang_keluar' => (function () use ($log) {
                $model = Penarikan::withTrashed()->with(['detail.barang', 'requester', 'reviewer', 'ruangan'])->find($log->data_id);
                $detail = DetailPenarikan::withTrashed()->with('barang.kategori')->where('barang_keluar_id', $log->data_id)->get();

                return [
                    'type' => 'barang_keluar',
                    'model' => $model,
                    'transaksi' => $model,
                    'detail' => $detail,
                    'items' => $detail->map(fn ($d) => [
                        'barang_id' => $d->barang_id,
                        'barang_nama' => $d->barang?->nama_barang,
                        'jumlah_baik' => (int) $d->jumlah_baik,
                        'jumlah_kurang_baik' => (int) $d->jumlah_kurang_baik,
                        'jumlah_rusak' => (int) $d->jumlah_rusak,
                    ])->values()->all(),
                    'barangList' => Barang::withTrashed()->orderBy('nama_barang')->get(),
                    'ruanganList' => Ruangan::withTrashed()->orderBy('nama_ruangan')->get(),
                    'ruanganNameTerpilih' => $model?->ruangan?->nama_ruangan,
                    'userRuangan' => null,
                    'canEdit' => false,
                    'canDelete' => false,
                    'canReview' => false,
                    'showSeparateReviewSection' => false,
                ];
            })(),
            'stok_opname' => (function () use ($log) {
                $model = StokOpname::withTrashed()->with('barang')->find($log->data_id);

                return [
                    'type' => 'stok_opname',
                    'model' => $model,
                    'transaksi' => $model,
                    'barangList' => Barang::withTrashed()->orderBy('nama_barang')->get(),
                    'barangTerpilih' => $model?->barang,
                ];
            })(),
            'pindah_barang' => (function () use ($log) {
                $model = PindahBarang::withTrashed()->with(['asal', 'tujuan', 'pembuat', 'reviewer'])->find($log->data_id);
                if ($model) {
                    $detail = DetailPindahBarang::withTrashed()
                        ->with('barang.kategori')
                        ->where('pindah_barang_id', $model->id)
                        ->get();
                    $model->setRelation('detail', $detail);
                }

                return [
                    'type' => 'pindah_barang',
                    'model' => $model,
                    'transaksi' => $model,
                ];
            })(),
            default => null,
        };
    }

    private function buildRuanganDetailPayload(int $id): ?array
    {
        $ruangan = Ruangan::withTrashed()->with(['guruLinks.role', 'stok.barang.kategori'])->find($id);

        if (! $ruangan) {
            return null;
        }

        $barangList = $ruangan->stok
            ->filter(fn (StokRuangan $stok) => $stok->total() > 0)
            ->sortBy(fn (StokRuangan $stok) => $stok->barang?->nama_barang)
            ->values();

        $riwayatKeluar = Penarikan::query()
            ->with(['requester', 'reviewer', 'detail.barang'])
            ->where('ruangan_id', $ruangan->id)
            ->orderByDesc('tanggal_keluar')
            ->get();

        $riwayatMutasiMasuk = $ruangan->mutasiTujuan()->with(['asal', 'tujuan', 'detail.barang', 'pembuat'])->orderByDesc('created_at')->take(3)->get();
        $riwayatMutasiKeluar = $ruangan->mutasiAsal()->with(['asal', 'tujuan', 'detail.barang', 'pembuat'])->orderByDesc('created_at')->take(3)->get();

        $picList = User::query()
            ->orderBy('username')
            ->get();

        return [
            'type' => 'ruangan',
            'model' => $ruangan,
            'ruangan' => $ruangan,
            'barangList' => $barangList,
            'riwayatKeluar' => $riwayatKeluar,
            'riwayatMutasiMasuk' => $riwayatMutasiMasuk,
            'riwayatMutasiKeluar' => $riwayatMutasiKeluar,
            'picList' => $picList,
            'tipeOptions' => Ruangan::TIPE_OPTIONS,
        ];
    }

    private function buildKategoriDetailPayload(int $id): ?array
    {
        $kategori = Kategori::withTrashed()->find($id);

        if (! $kategori) {
            return null;
        }

        $barangList = Barang::withTrashed()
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

        return [
            'type' => 'kategori',
            'model' => $kategori,
            'kategori' => $kategori,
            'barangList' => $barangList,
            'riwayatBarangMasuk' => $riwayatBarangMasuk,
            'riwayatBarangKeluar' => $riwayatBarangKeluar,
        ];
    }

    private function isLogRestorable(AuditLog $log): bool
    {
        return match ($log->nama_tabel) {
            'kategori' => Kategori::onlyTrashed()->whereKey($log->data_id)->exists(),
            'ruangan' => Ruangan::onlyTrashed()->whereKey($log->data_id)->exists(),
            'barang' => Barang::onlyTrashed()->whereKey($log->data_id)->exists(),
            'barang_masuk' => BarangMasuk::onlyTrashed()->whereKey($log->data_id)->exists(),
            'barang_keluar' => Penarikan::onlyTrashed()->whereKey($log->data_id)->exists(),
            'stok_opname' => StokOpname::onlyTrashed()->whereKey($log->data_id)->exists(),
            'pindah_barang' => PindahBarang::onlyTrashed()->whereKey($log->data_id)->exists(),
            default => false,
        };
    }

    private function siapkanDataLog(Collection $data): Collection
    {
        $kategoriAktif = Kategori::onlyTrashed()->pluck('id')->flip();
        $ruanganAktif = Ruangan::onlyTrashed()->pluck('id')->flip();
        $barangAktif = Barang::onlyTrashed()->pluck('id')->flip();
        $barangMasukAktif = BarangMasuk::onlyTrashed()->pluck('id')->flip();
        $penarikanAktif = Penarikan::onlyTrashed()->pluck('id')->flip();
        $stokOpnameAktif = StokOpname::onlyTrashed()->pluck('id')->flip();
        $pindahBarangAktif = PindahBarang::onlyTrashed()->pluck('id')->flip();

        return $data
            ->filter(function (AuditLog $item) use ($kategoriAktif, $ruanganAktif, $barangAktif, $barangMasukAktif, $penarikanAktif, $stokOpnameAktif, $pindahBarangAktif) {
                return match ($item->nama_tabel) {
                    'kategori' => $kategoriAktif->has($item->data_id),
                    'ruangan' => $ruanganAktif->has($item->data_id),
                    'barang' => $barangAktif->has($item->data_id),
                    'barang_masuk' => $barangMasukAktif->has($item->data_id),
                    'barang_keluar' => $penarikanAktif->has($item->data_id),
                    'stok_opname' => $stokOpnameAktif->has($item->data_id),
                    'pindah_barang' => $pindahBarangAktif->has($item->data_id),
                    default => true,
                };
            })
            ->map(function (AuditLog $item) use ($kategoriAktif, $ruanganAktif, $barangAktif, $barangMasukAktif, $penarikanAktif, $stokOpnameAktif, $pindahBarangAktif) {
                $item->bisa_dipulihkan = match ($item->nama_tabel) {
                    'kategori' => $kategoriAktif->has($item->data_id),
                    'ruangan' => $ruanganAktif->has($item->data_id),
                    'barang' => $barangAktif->has($item->data_id),
                    'barang_masuk' => $barangMasukAktif->has($item->data_id),
                    'barang_keluar' => $penarikanAktif->has($item->data_id),
                    'stok_opname' => $stokOpnameAktif->has($item->data_id),
                    'pindah_barang' => $pindahBarangAktif->has($item->data_id),
                    default => false,
                };

                return $item;
            })
            ->values();
    }

    private function hapusBarangPermanenBesertaRelasi(Barang $barang): void
    {
        DB::transaction(function () use ($barang) {
            DetailBarangMasuk::withTrashed()->where('barang_id', $barang->id)->forceDelete();
            DetailPenarikan::withTrashed()->where('barang_id', $barang->id)->forceDelete();
            DetailPindahBarang::withTrashed()->where('barang_id', $barang->id)->forceDelete();
            StokOpname::withTrashed()->where('barang_id', $barang->id)->forceDelete();
            StokRuangan::query()->where('barang_id', $barang->id)->delete();

            AuditLog::query()
                ->where('nama_tabel', 'barang')
                ->where('data_id', $barang->id)
                ->where('aksi', 'DELETE')
                ->delete();

            $barang->forceDelete();
        });
    }

    private function hapusDataTerkaitDariLog(AuditLog $log): bool
    {
        return match ($log->nama_tabel) {
            'kategori' => $this->hapusKategoriPermanenInternal((int) $log->data_id),
            'ruangan' => $this->hapusRuanganPermanenInternal((int) $log->data_id),
            'barang' => $this->hapusBarangPermanenInternal((int) $log->data_id),
            'barang_masuk' => $this->hapusBarangMasukPermanenInternal((int) $log->data_id),
            'barang_keluar' => $this->hapusPenarikanPermanenInternal((int) $log->data_id),
            'stok_opname' => $this->hapusStokOpnamePermanenInternal((int) $log->data_id),
            'pindah_barang' => $this->hapusPindahBarangPermanenInternal((int) $log->data_id),
            default => false,
        };
    }

    private function hapusKategoriPermanenInternal(int $id): bool
    {
        $kategori = Kategori::onlyTrashed()->find($id);
        if (! $kategori) {
            return false;
        }

        AuditLog::query()
            ->where('nama_tabel', 'kategori')
            ->where('data_id', $kategori->id)
            ->where('aksi', 'DELETE')
            ->delete();

        $barangList = Barang::withTrashed()
            ->where('kategori_id', $kategori->id)
            ->get();

        DB::transaction(function () use ($kategori, $barangList) {
            foreach ($barangList as $barang) {
                $this->hapusBarangPermanenBesertaRelasi($barang);
            }

            $kategori->forceDelete();
        });

        return true;
    }

    private function hapusRuanganPermanenInternal(int $id): bool
    {
        $ruangan = Ruangan::onlyTrashed()->find($id);
        if (! $ruangan) {
            return false;
        }

        DB::transaction(function () use ($ruangan) {
            $pindahIds = PindahBarang::withTrashed()
                ->where(function (Builder $q) use ($ruangan) {
                    $q->where('ruangan_asal_id', $ruangan->id)
                        ->orWhere('ruangan_tujuan_id', $ruangan->id);
                })
                ->pluck('id')
                ->unique()
                ->values();

            foreach ($pindahIds as $pindahId) {
                $this->hapusPindahBarangPermanenInternal((int) $pindahId);
            }

            AuditLog::query()
                ->where('nama_tabel', 'ruangan')
                ->where('data_id', $ruangan->id)
                ->where('aksi', 'DELETE')
                ->delete();

            $ruangan->forceDelete();
        });

        return true;
    }

    private function hapusBarangPermanenInternal(int $id): bool
    {
        $barang = Barang::onlyTrashed()->find($id);
        if (! $barang) {
            return false;
        }

        $this->hapusBarangPermanenBesertaRelasi($barang);

        return true;
    }

    private function hapusBarangMasukPermanenInternal(int $id): bool
    {
        $barangMasuk = BarangMasuk::onlyTrashed()->find($id);
        if (! $barangMasuk) {
            return false;
        }

        AuditLog::query()
            ->where('nama_tabel', 'barang_masuk')
            ->where('data_id', $barangMasuk->id)
            ->where('aksi', 'DELETE')
            ->delete();

        DetailBarangMasuk::onlyTrashed()->where('barang_masuk_id', $barangMasuk->id)->forceDelete();
        $barangMasuk->forceDelete();

        return true;
    }

    private function hapusPenarikanPermanenInternal(int $id): bool
    {
        $penarikan = Penarikan::onlyTrashed()->find($id);
        if (! $penarikan) {
            return false;
        }

        AuditLog::query()
            ->where('nama_tabel', 'barang_keluar')
            ->where('data_id', $penarikan->id)
            ->where('aksi', 'DELETE')
            ->delete();

        DetailPenarikan::onlyTrashed()->where('barang_keluar_id', $penarikan->id)->forceDelete();
        $penarikan->forceDelete();

        return true;
    }

    private function pulihkanDariLog(AuditLog $log): bool
    {
        return match ($log->nama_tabel) {
            'kategori' => (function () use ($log) {
                $kategori = Kategori::onlyTrashed()->find((int) $log->data_id);
                if (! $kategori) return false;
                $this->pulihkanKategoriBesertaBarang($kategori);
                return true;
            })(),
            'ruangan' => (function () use ($log) {
                $ruangan = Ruangan::onlyTrashed()->with(['stok.barang'])->find((int) $log->data_id);
                if (! $ruangan) return false;
                if (! $this->restoreRuanganPerluBalikkanStok($ruangan->id)) {
                    $ruangan->restore();
                    $this->hapusLogDeleteTerkait('ruangan', $ruangan->id);
                    return true;
                }
                foreach ($ruangan->stok as $stokRuangan) {
                    $barang = $stokRuangan->barang;
                    if (! $barang) continue;
                    if ($barang->stok_baik < (int) $stokRuangan->stok_baik || $barang->stok_kurang_baik < (int) $stokRuangan->stok_kurang_baik || $barang->stok_rusak < (int) $stokRuangan->stok_rusak) {
                        return false;
                    }
                }
                DB::transaction(function () use ($ruangan) {
                    foreach ($ruangan->stok as $stokRuangan) {
                        $barang = $stokRuangan->barang;
                        if (! $barang) continue;
                        $barang->decrement('stok_baik', (int) $stokRuangan->stok_baik);
                        $barang->decrement('stok_kurang_baik', (int) $stokRuangan->stok_kurang_baik);
                        $barang->decrement('stok_rusak', (int) $stokRuangan->stok_rusak);
                    }
                    $ruangan->restore();
                    $this->hapusLogDeleteTerkait('ruangan', $ruangan->id);
                });
                return true;
            })(),
            'barang' => (function () use ($log) {
                $barang = Barang::onlyTrashed()->find((int) $log->data_id);
                if (! $barang || $this->namaBarangAktifSudahAda($barang->nama_barang)) return false;
                $barang->restore();
                $this->hapusLogDeleteTerkait('barang', $barang->id);
                return true;
            })(),
            'barang_masuk' => (function () use ($log) {
                $model = BarangMasuk::onlyTrashed()->with('detail')->find((int) $log->data_id);
                if (! $model) return false;
                $this->pulihkanBarangMasukInternal($model);
                return true;
            })(),
            'barang_keluar' => (function () use ($log) {
                $model = Penarikan::onlyTrashed()->with('detail')->find((int) $log->data_id);
                if (! $model || ! $this->bisaPulihkanPenarikan($model)) return false;
                $this->pulihkanPenarikanInternal($model);
                return true;
            })(),
            'pindah_barang' => (function () use ($log) {
                $model = PindahBarang::onlyTrashed()->with('detail')->find((int) $log->data_id);
                if (! $model || ! $this->bisaPulihkanPindahBarang($model)) return false;
                $this->pulihkanPindahBarangInternal($model);
                return true;
            })(),
            'stok_opname' => (function () use ($log) {
                $model = StokOpname::onlyTrashed()->with('barang')->find((int) $log->data_id);
                if (! $model || ! $this->bisaPulihkanStokOpname($model)) return false;
                $this->pulihkanStokOpnameInternal($model);
                return true;
            })(),
            default => false,
        };
    }

    private function pulihkanKategoriBesertaBarang(Kategori $kategori): int
    {
        return DB::transaction(function () use ($kategori) {
            if ($this->namaKategoriAktifSudahAda($kategori->nama_kategori)) {
                return 0;
            }

            $kategori->restore();
            $this->hapusLogDeleteTerkait('kategori', $kategori->id);

            LogEditHelper::catatAksi([
                'nama_tabel' => 'kategori',
                'data_id' => $kategori->id,
                'nama_data' => $kategori->nama_kategori,
                'aksi' => 'RESTORE',
            ]);

            $barangIds = AuditLog::query()
                ->where('nama_tabel', 'barang')
                ->where('aksi', 'DELETE')
                ->where('catatan', 'like', 'Terhapus karena kategori "' . $kategori->nama_kategori . '" dihapus.%')
                ->pluck('data_id')
                ->unique()
                ->values();

            if ($barangIds->isEmpty()) {
                return 0;
            }

            $barangList = Barang::onlyTrashed()
                ->where('kategori_id', $kategori->id)
                ->whereIn('id', $barangIds)
                ->get();

            foreach ($barangList as $barang) {
                if ($this->namaBarangAktifSudahAda($barang->nama_barang)) {
                    continue;
                }

                $barang->restore();
                $this->hapusLogDeleteTerkait('barang', $barang->id);

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'barang',
                    'data_id' => $barang->id,
                    'nama_data' => $barang->nama_barang,
                    'aksi' => 'RESTORE',
                    'catatan' => 'Dipulihkan karena kategori "' . $kategori->nama_kategori . '" dipulihkan.',
                ]);
            }

            return $barangList->count();
        });
    }

    private function bisaPulihkanPenarikan(Penarikan $penarikan): bool
    {
        if ($penarikan->status !== 'approved' || ! $this->restorePenarikanPerluKurangiStok($penarikan->id)) {
            return true;
        }

        $detailList = DetailPenarikan::onlyTrashed()->where('barang_keluar_id', $penarikan->id)->get();

        foreach ($detailList as $detail) {
            $barang = Barang::query()->find($detail->barang_id);

            if (! $barang) {
                return false;
            }

            if ($barang->stok_baik < $detail->jumlah_baik || $barang->stok_kurang_baik < $detail->jumlah_kurang_baik || $barang->stok_rusak < $detail->jumlah_rusak) {
                return false;
            }
        }

        return true;
    }

    private function pulihkanBarangMasukInternal(BarangMasuk $barangMasuk): void
    {
        DB::transaction(function () use ($barangMasuk) {
            $detailList = DetailBarangMasuk::onlyTrashed()->where('barang_masuk_id', $barangMasuk->id)->get();

            if ($this->restoreBarangMasukPerluTambahStok($barangMasuk->id)) {
                foreach ($detailList as $detail) {
                    $barang = Barang::query()->lockForUpdate()->findOrFail($detail->barang_id);
                    $barang->increment('stok_baik', $detail->jumlah_baik);
                    $barang->increment('stok_kurang_baik', $detail->jumlah_kurang_baik);
                    $barang->increment('stok_rusak', $detail->jumlah_rusak);
                }
            }

            $barangMasuk->restore();
            DetailBarangMasuk::onlyTrashed()->where('barang_masuk_id', $barangMasuk->id)->restore();
            $this->hapusLogDeleteTerkait('barang_masuk', $barangMasuk->id);

            LogEditHelper::catatAksi([
                'nama_tabel' => 'barang_masuk',
                'data_id' => $barangMasuk->id,
                'nama_data' => $barangMasuk->sumber,
                'aksi' => 'RESTORE',
            ]);
        });
    }

    private function pulihkanPenarikanInternal(Penarikan $penarikan): void
    {
        DB::transaction(function () use ($penarikan) {
            $detailList = DetailPenarikan::onlyTrashed()->where('barang_keluar_id', $penarikan->id)->get();

            if ($penarikan->status === 'approved' && $this->restorePenarikanPerluKurangiStok($penarikan->id)) {
                foreach ($detailList as $detail) {
                    $barang = Barang::query()->lockForUpdate()->findOrFail($detail->barang_id);
                    $barang->decrement('stok_baik', $detail->jumlah_baik);
                    $barang->decrement('stok_kurang_baik', $detail->jumlah_kurang_baik);
                    $barang->decrement('stok_rusak', $detail->jumlah_rusak);
                }
            }

            $penarikan->restore();
            DetailPenarikan::onlyTrashed()->where('barang_keluar_id', $penarikan->id)->restore();
            $this->hapusLogDeleteTerkait('barang_keluar', $penarikan->id);

            LogEditHelper::catatAksi([
                'nama_tabel' => 'barang_keluar',
                'data_id' => $penarikan->id,
                'nama_data' => $penarikan->ulasan,
                'aksi' => 'RESTORE',
            ]);
        });
    }

    private function bisaPulihkanStokOpname(StokOpname $stokOpname): bool
    {
        $barang = Barang::query()->find($stokOpname->barang_id);

        if (! $barang) {
            return false;
        }

        $kolomAsal = $this->mapKondisiKeKolom($stokOpname->dari_kondisi);

        return $barang->{$kolomAsal} >= (int) $stokOpname->qty;
    }

    private function pulihkanStokOpnameInternal(StokOpname $stokOpname): void
    {
        DB::transaction(function () use ($stokOpname) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($stokOpname->barang_id);
            $kolomAsal = $this->mapKondisiKeKolom($stokOpname->dari_kondisi);
            $kolomTujuan = $this->mapKondisiKeKolom($stokOpname->ke_kondisi);

            $barang->decrement($kolomAsal, (int) $stokOpname->qty);
            $barang->increment($kolomTujuan, (int) $stokOpname->qty);

            $stokOpname->restore();
            $this->hapusLogDeleteTerkait('stok_opname', $stokOpname->id);

            LogEditHelper::catatAksi([
                'nama_tabel' => 'stok_opname',
                'data_id' => $stokOpname->id,
                'nama_data' => $barang->nama_barang,
                'aksi' => 'RESTORE',
            ]);
        });
    }

    private function hapusStokOpnamePermanenInternal(int $id): bool
    {
        $stokOpname = StokOpname::onlyTrashed()->find($id);
        if (! $stokOpname) {
            return false;
        }

        AuditLog::query()
            ->where('nama_tabel', 'stok_opname')
            ->where('data_id', $stokOpname->id)
            ->where('aksi', 'DELETE')
            ->delete();

        $stokOpname->forceDelete();

        return true;
    }

    private function mapKondisiKeKolom(string $kondisi): string
    {
        return match ($kondisi) {
            'baik' => 'stok_baik',
            'kurang_baik' => 'stok_kurang_baik',
            'rusak' => 'stok_rusak',
            default => 'stok_baik',
        };
    }

    private function bisaPulihkanPindahBarang(PindahBarang $mutasi): bool
    {
        if ($mutasi->status !== 'approved' || ! $this->restorePindahBarangPerluMutasiStok($mutasi->id)) {
            return true;
        }

        $detailList = DetailPindahBarang::onlyTrashed()->where('pindah_barang_id', $mutasi->id)->get();

        foreach ($detailList as $detail) {
            $stokAsal = StokRuangan::query()->where('ruangan_id', $mutasi->ruangan_asal_id)->where('barang_id', $detail->barang_id)->first();
            if (! $stokAsal) {
                return false;
            }

            if ((int) $stokAsal->stok_baik < (int) $detail->jumlah_baik
                || (int) $stokAsal->stok_kurang_baik < (int) $detail->jumlah_kurang_baik
                || (int) $stokAsal->stok_rusak < (int) $detail->jumlah_rusak) {
                return false;
            }
        }

        return true;
    }

    private function pulihkanPindahBarangInternal(PindahBarang $mutasi): void
    {
        DB::transaction(function () use ($mutasi) {
            $detailList = DetailPindahBarang::onlyTrashed()->where('pindah_barang_id', $mutasi->id)->get();

            if ($mutasi->status === 'approved' && $this->restorePindahBarangPerluMutasiStok($mutasi->id)) {
                foreach ($detailList as $detail) {
                    $stokAsal = StokRuangan::query()->where('ruangan_id', $mutasi->ruangan_asal_id)->where('barang_id', $detail->barang_id)->lockForUpdate()->firstOrFail();
                    $stokTujuan = StokRuangan::query()->where('ruangan_id', $mutasi->ruangan_tujuan_id)->where('barang_id', $detail->barang_id)->lockForUpdate()->first();

                    if (! $stokTujuan) {
                        $stokTujuan = StokRuangan::create([
                            'ruangan_id' => $mutasi->ruangan_tujuan_id,
                            'barang_id' => $detail->barang_id,
                            'stok_baik' => 0,
                            'stok_kurang_baik' => 0,
                            'stok_rusak' => 0,
                        ]);
                    }

                    $stokAsal->decrement('stok_baik', (int) $detail->jumlah_baik);
                    $stokAsal->decrement('stok_kurang_baik', (int) $detail->jumlah_kurang_baik);
                    $stokAsal->decrement('stok_rusak', (int) $detail->jumlah_rusak);

                    $stokTujuan->increment('stok_baik', (int) $detail->jumlah_baik);
                    $stokTujuan->increment('stok_kurang_baik', (int) $detail->jumlah_kurang_baik);
                    $stokTujuan->increment('stok_rusak', (int) $detail->jumlah_rusak);
                }
            }

            $mutasi->restore();
            DetailPindahBarang::onlyTrashed()->where('pindah_barang_id', $mutasi->id)->restore();
            $this->hapusLogDeleteTerkait('pindah_barang', $mutasi->id);

            LogEditHelper::catatAksi([
                'nama_tabel' => 'pindah_barang',
                'data_id' => $mutasi->id,
                'nama_data' => ($mutasi->asal?->nama_ruangan ?? '-') . ' → ' . ($mutasi->tujuan?->nama_ruangan ?? '-'),
                'aksi' => 'RESTORE',
            ]);
        });
    }

    private function hapusPindahBarangPermanenInternal(int $id): bool
    {
        $mutasi = PindahBarang::withTrashed()->find($id);
        if (! $mutasi) {
            return false;
        }

        AuditLog::query()
            ->where('nama_tabel', 'pindah_barang')
            ->where('data_id', $mutasi->id)
            ->where('aksi', 'DELETE')
            ->delete();

        DetailPindahBarang::withTrashed()->where('pindah_barang_id', $mutasi->id)->forceDelete();
        $mutasi->forceDelete();

        return true;
    }

    private function hapusLogDeleteTerkait(string $namaTabel, int $dataId): void
    {
        AuditLog::query()
            ->where('nama_tabel', $namaTabel)
            ->where('data_id', $dataId)
            ->where('aksi', 'DELETE')
            ->delete();
    }

    private function namaBarangAktifSudahAda(string $namaBarang): bool
    {
        return Barang::query()
            ->whereNull('deleted_at')
            ->whereRaw('LOWER(nama_barang) = ?', [mb_strtolower(trim($namaBarang))])
            ->exists();
    }

    private function namaKategoriAktifSudahAda(string $namaKategori): bool
    {
        return Kategori::query()
            ->whereNull('deleted_at')
            ->whereRaw('LOWER(nama_kategori) = ?', [mb_strtolower(trim($namaKategori))])
            ->exists();
    }

    private function restorePindahBarangPerluMutasiStok(int $mutasiId): bool
    {
        $deleteLog = AuditLog::query()
            ->where('nama_tabel', 'pindah_barang')
            ->where('data_id', $mutasiId)
            ->where('aksi', 'DELETE')
            ->latest('id')
            ->first();

        return str_contains((string) $deleteLog?->catatan, 'Kembalikan stok: Ya');
    }

    private function restoreRuanganPerluBalikkanStok(int $ruanganId): bool
    {
        $deleteLog = AuditLog::query()
            ->where('nama_tabel', 'ruangan')
            ->where('data_id', $ruanganId)
            ->where('aksi', 'DELETE')
            ->latest('id')
            ->first();

        return str_contains((string) $deleteLog?->catatan, 'Kembalikan stok: Ya');
    }

    private function restoreBarangMasukPerluTambahStok(int $barangMasukId): bool
    {
        $deleteLog = AuditLog::query()
            ->where('nama_tabel', 'barang_masuk')
            ->where('data_id', $barangMasukId)
            ->where('aksi', 'DELETE')
            ->latest('id')
            ->first();

        return ! str_contains((string) $deleteLog?->catatan, 'Kembalikan stok: Tidak');
    }

    private function restorePenarikanPerluKurangiStok(int $penarikanId): bool
    {
        $deleteLog = AuditLog::query()
            ->where('nama_tabel', 'barang_keluar')
            ->where('data_id', $penarikanId)
            ->where('aksi', 'DELETE')
            ->latest('id')
            ->first();

        return str_contains((string) $deleteLog?->catatan, 'Kembalikan stok: Ya');
    }
}
