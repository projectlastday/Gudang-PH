<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\DetailPenarikan;
use App\Models\Penarikan;
use App\Models\Ruangan;
use App\Models\StokRuangan;
use App\Models\User;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use App\Support\SystemRoleRegistry;
use App\Support\LogEditHelper;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PenarikanController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $statusDipilih = $this->statusDipilih($request);
        $detailTransaksi = null;
        $detailViewData = [];
        $detailId = (int) $request->input('detail', 0);

        if ($detailId > 0) {
            $detailTransaksi = Penarikan::with(['detail.barang', 'requester', 'reviewer'])->find($detailId);

            if ($detailTransaksi) {
                $this->authorizeView($user, $detailTransaksi);
                $detailViewData = $this->detailViewData($user, $detailTransaksi);
            }
        }

        return view('pages.penarikan', array_merge($this->createFormViewData($request), [
            'judul' => 'Barang Keluar',
            'riwayat' => $this->filteredRiwayatQuery($request, $user, $statusDipilih)->paginate(25)->withQueryString(),
            'daftarBarang' => Barang::query()
                ->with('kategori')
                ->whereNull('deleted_at')
                ->orderBy('nama_barang')
                ->get()
                ->map(fn($b) => (object)[
                    'nama' => $b->nama_barang,
                    'meta' => "B:{$b->stok_baik} · KB:{$b->stok_kurang_baik} · R:{$b->stok_rusak}",
                    'kategori_nama' => $b->kategori?->nama_kategori,
                    'kategori_id' => $b->kategori_id,
                ]),
            'daftarKategori' => DB::table('detail_barang_keluar')
                ->join('barang', 'detail_barang_keluar.barang_id', '=', 'barang.id')
                ->join('kategori', 'barang.kategori_id', '=', 'kategori.id')
                ->select('kategori.nama_kategori as nama', DB::raw('SUM(COALESCE(detail_barang_keluar.jumlah_baik, 0) + COALESCE(detail_barang_keluar.jumlah_kurang_baik, 0) + COALESCE(detail_barang_keluar.jumlah_rusak, 0)) as total_barang'))
                ->whereNull('detail_barang_keluar.deleted_at')
                ->whereNull('barang.deleted_at')
                ->whereNull('kategori.deleted_at')
                ->groupBy('kategori.nama_kategori')
                ->orderBy('kategori.nama_kategori')
                ->get()
                ->map(fn($k) => (object)[
                    'nama' => $k->nama,
                    'meta' => $k->total_barang . ' barang keluar'
                ]),
            'guruList' => ($user->hasPermission('barang_keluar.view'))
                ? User::query()
                    ->with('role')
                    ->whereIn('id_role', SystemRoleRegistry::idsForKeys(['teacher']))
                    ->orderBy('username')
                    ->get()
                    ->map(fn($u) => (object)[
                        'username' => $u->username,
                        'meta' => $u->role?->name ?? 'Guru'
                    ])
                : collect(),
            'reviewerList' => ($user->hasPermission('barang_keluar.view'))
                ? User::query()
                    ->with('role')
                    ->whereIn('id_role', SystemRoleRegistry::idsForKeys(['manager', 'admin', 'admin-2']))
                    ->when(! $user->isSuperAdmin(), function ($query) {
                        $query->whereNotIn('id_role', SystemRoleRegistry::idsForKeys(['admin']));
                    })
                    ->orderBy('username')
                    ->get()
                    ->map(fn($u) => (object)[
                        'username' => $u->username,
                        'meta' => $u->role?->name ?? 'Staff'
                    ])
                : collect(),
            'ruanganList' => $this->ruanganOptionsForUser($user),
            'daftarRuangan' => $this->ruanganOptionsForUser($user)
                ->map(fn($r) => (object)[
                    'nama' => $r->nama_ruangan,
                    'meta' => $r->pic?->username ? "Wali/PIC: {$r->pic->username}" : 'Tidak ada Wali/PIC'
                ])
                ->unique('nama')
                ->values(),
            'statusDipilih' => $statusDipilih,
            'detailId' => $detailId,
            'detailTransaksi' => $detailTransaksi,
        ], $detailViewData));
    }

    public function exportDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        [$headers, $rows] = $this->exportRiwayatData($request);

        return $docx->download('Laporan Barang Keluar', $headers, $rows, 'barang-keluar-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        [$headers, $rows] = $this->exportRiwayatData($request);

        return $pdf->download('Laporan Barang Keluar', $headers, $rows, 'barang-keluar-' . now()->format('Ymd-His'));
    }

    public function exportDetailDocx(Request $request, int $id, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        $transaksi = Penarikan::with(['detail.barang.kategori', 'requester', 'ruangan'])->findOrFail($id);
        if (! $this->canView($request->user(), $transaksi)) {
            return redirect()->route('barang-keluar')->with('error', 'Anda tidak punya hak akses untuk melihat detail barang keluar itu.');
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
            'Tanggal' => optional($transaksi->tanggal_keluar)->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            'Pengaju' => $transaksi->requester?->username ?? '-',
            'Ruangan' => $transaksi->ruangan?->nama_ruangan ?? '-',
            'Ulasan' => $transaksi->ulasan,
            'Status' => $this->statusLabel($transaksi->status),
        ];

        return $docx->download('Detail Barang Keluar', ['No', 'Kategori', 'Barang', 'Baik', 'Kurang Baik', 'Rusak', 'Total'], $rows, 'barang-keluar-detail-' . $id . '-' . now()->format('Ymd-His'), $meta);
    }

    public function exportDetailPdf(Request $request, int $id, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        $transaksi = Penarikan::with(['detail.barang.kategori', 'requester', 'ruangan'])->findOrFail($id);
        if (! $this->canView($request->user(), $transaksi)) {
            return redirect()->route('barang-keluar')->with('error', 'Anda tidak punya hak akses untuk melihat detail barang keluar itu.');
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
            'Tanggal' => optional($transaksi->tanggal_keluar)->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            'Pengaju' => $transaksi->requester?->username ?? '-',
            'Ruangan' => $transaksi->ruangan?->nama_ruangan ?? '-',
            'Ulasan' => $transaksi->ulasan,
            'Status' => $this->statusLabel($transaksi->status),
        ];

        return $pdf->download('Detail Barang Keluar', ['No', 'Kategori', 'Barang', 'Baik', 'Kurang Baik', 'Rusak', 'Total'], $rows, 'barang-keluar-detail-' . $id . '-' . now()->format('Ymd-His'), $meta);
    }

    public function tambah(Request $request): RedirectResponse
    {
        return redirect()->route('barang-keluar', [
            'open_form' => 1,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $request->merge([
            'ruangan_id' => $this->resolveRuanganId($request),
        ]);

        $validated = $this->validatePenarikan($request);
        $user = $request->user();

        $requestedRuanganId = $validated['ruangan_id'] ?? $this->defaultRuanganIdForUser($user);
        if ($requestedRuanganId && ! $this->userHasRuangan($user, (int) $requestedRuanganId)) {
            return back()->withErrors(['ruangan_id' => 'Pilih ruangan yang menjadi tanggung jawab Anda.'])->withInput();
        }

        if (! $user->hasPermission('barang_keluar.review')) {
            $ruanganId = $requestedRuanganId;

            DB::transaction(function () use ($validated, $user, $ruanganId) {
                $penarikan = Penarikan::create([
                    'tanggal_keluar' => Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal_keluar'], config('app.timezone')),
                    'ulasan' => trim($validated['ulasan']),
                    'status' => 'pending',
                    'requested_by' => $user->id,
                    'ruangan_id' => $ruanganId,
                ]);

                $items = $this->normalizedItems($validated['items']);
                $this->simpanDetail($penarikan, $items);

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'barang_keluar',
                    'data_id' => $penarikan->id,
                    'nama_data' => $penarikan->ulasan,
                    'aksi' => 'REQUEST',
                    'catatan' => 'Permintaan barang keluar dibuat oleh guru.' . ($penarikan->ruangan_id ? ' Ruangan: ' . optional($penarikan->ruangan)->nama_ruangan : ''),
                ]);
            });

            return redirect()->route('barang-keluar')->with('success', 'Permintaan barang keluar berhasil dikirim.');
        }

        if (! $this->stokCukupUntukItems($validated['items'])) {
            return back()->withErrors(['global' => 'Stok barang tidak mencukupi untuk barang keluar ini.'])->withInput();
        }

        try {
            DB::transaction(function () use ($validated, $user, $requestedRuanganId) {
                $penarikan = Penarikan::create([
                'tanggal_keluar' => Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal_keluar'], config('app.timezone')),
                'ulasan' => trim($validated['ulasan']),
                'status' => 'approved',
                'requested_by' => $user->id,
                'ruangan_id' => $requestedRuanganId,
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
            ]);

            $items = $this->normalizedItems($validated['items']);
            $this->simpanDetailDanKurangiStok($penarikan, $items);
            $this->tambahkanStokRuanganDariItems($penarikan->ruangan_id, $items);

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'barang_keluar',
                    'data_id' => $penarikan->id,
                    'nama_data' => $penarikan->ulasan,
                    'aksi' => 'CREATE',
                    'catatan' => 'Barang keluar baru ditambahkan dan otomatis disetujui karena pelaku memiliki hak Setujui / Tolak Barang Keluar.' . ($penarikan->ruangan_id ? ' Ruangan: ' . optional($penarikan->ruangan)->nama_ruangan : ''),
                ]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            if ($exception->getStatusCode() === 422) {
                return back()->withErrors(['global' => 'Stok barang tidak mencukupi untuk barang keluar ini.'])->withInput();
            }

            throw $exception;
        }

        return redirect()->route('barang-keluar')->with('success', 'Barang keluar berhasil ditambahkan.');
    }

    private function exportRiwayatData(Request $request): array
    {
        $user = $request->user();
        $statusDipilih = $this->statusDipilih($request);
        $rows = $this->filteredRiwayatQuery($request, $user, $statusDipilih)->get()->map(function (Penarikan $item, int $index) use ($user) {
            $row = [
                $index + 1,
                optional($item->tanggal_keluar)->format('d/m/Y H:i'),
                match ($item->status) {
                    'pending' => 'Pending',
                    'rejected' => 'Ditolak',
                    default => 'Disetujui',
                },
            ];

            if ($user->hasPermission('barang_keluar.view')) {
                $row[] = $item->requester?->username ?? '-';
            }

            $row[] = $item->reviewer?->username ?? '-';
            $row[] = $item->ulasan;
            $row[] = $item->detail_count;

            return $row;
        })->all();

        $headers = ['No', 'Tanggal', 'Status'];
        if ($user->hasPermission('barang_keluar.view')) {
            $headers[] = 'Pengaju';
        }

        return [[...$headers, 'Ditinjau Oleh', 'Ulasan', 'Jumlah Item'], $rows];
    }

    private function filteredRiwayatQuery(Request $request, User $user, \Illuminate\Support\Collection $statusDipilih)
    {
        $query = Penarikan::query()
            ->with(['requester', 'reviewer', 'ruangan'])
            ->withCount('detail');

        if ($request->filled('cari')) {
            $cariBarang = trim((string) $request->input('cari'));
            $query->whereHas('detail.barang', function ($barangQuery) use ($cariBarang) {
                $barangQuery->where('nama_barang', 'like', '%' . $cariBarang . '%');
            });
        }

        if ($request->filled('kategori')) {
            $kategori = trim((string) $request->input('kategori'));
            $query->whereHas('detail.barang.kategori', function ($kategoriQuery) use ($kategori) {
                $kategoriQuery->where('nama_kategori', 'like', '%' . $kategori . '%');
            });
        }

        if ($request->filled('ulasan')) {
            $query->where('ulasan', 'like', '%' . trim((string) $request->input('ulasan')) . '%');
        }

        if ($request->filled('ruangan')) {
            $ruangan = trim((string) $request->input('ruangan'));
            $query->whereHas('ruangan', function ($ruanganQuery) use ($ruangan) {
                $ruanganQuery->where('nama_ruangan', 'like', '%' . $ruangan . '%');
            });
        }

        $ruanganIds = collect((array) $request->input('ruangan_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->values();

        if ($ruanganIds->isNotEmpty()) {
            $query->whereIn('ruangan_id', $ruanganIds->all());
        }

        if ($request->boolean('tanpa_ruangan')) {
            $query->whereNull('ruangan_id');
        }

        if ($statusDipilih->isNotEmpty()) {
            $query->whereIn('status', $statusDipilih->all());
        }

        if ($request->filled('mulai')) {
            $query->whereDate('tanggal_keluar', '>=', $request->input('mulai'));
        }

        if ($request->filled('selesai')) {
            $query->whereDate('tanggal_keluar', '<=', $request->input('selesai'));
        }

        if ($user->hasPermission('barang_keluar.view') && $request->filled('guru')) {
            $guru = trim((string) $request->input('guru'));
            $query->whereHas('requester', function ($userQuery) use ($guru) {
                $userQuery->where('username', 'like', '%' . $guru . '%');
            });
        }

        if ($user->hasPermission('barang_keluar.view') && $request->filled('ditinjau')) {
            $ditinjau = trim((string) $request->input('ditinjau'));
            $query->whereHas('reviewer', function ($userQuery) use ($ditinjau) {
                $userQuery->where('username', 'like', '%' . $ditinjau . '%');
            });
        }

        if (! $user->hasPermission('barang_keluar.view')) {
            $query->where('requested_by', $user->id);
        }

        $urutan = (string) $request->get('urutan', $request->get('urut', 'tanggal'));
        $urutan = in_array($urutan, ['tanggal', 'jumlah_barang', 'nama_ruangan'], true) ? $urutan : 'tanggal';
        $direction = $request->get('arah', 'desc') === 'asc' ? 'asc' : 'desc';

        if ($urutan === 'jumlah_barang') {
            return $query->orderBy('detail_count', $direction)->orderBy('id', $direction);
        }

        if ($urutan === 'nama_ruangan') {
            return $query
                ->leftJoin('ruangan', 'barang_keluar.ruangan_id', '=', 'ruangan.id')
                ->select('barang_keluar.*')
                ->orderBy('ruangan.nama_ruangan', $direction)
                ->orderBy('barang_keluar.id', $direction);
        }

        return $query->orderBy('tanggal_keluar', $direction)->orderBy('id', $direction);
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

    private function statusDipilih(Request $request): \Illuminate\Support\Collection
    {
        return collect($request->input('status', []))
            ->filter(fn ($status) => in_array($status, ['pending', 'approved', 'rejected'], true))
            ->values();
    }

    public function edit(Request $request, int $id): View
    {
        $penarikan = Penarikan::with(['detail.barang', 'requester', 'reviewer'])->findOrFail($id);
        $this->authorizeView($request->user(), $penarikan);

        return view('pages.penarikan-edit', array_merge([
            'judul' => 'Detail Barang Keluar',
        ], $this->detailViewData($request->user(), $penarikan)));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $request->merge([
            'ruangan_id' => $this->resolveRuanganId($request),
        ]);

        $validated = $this->validatePenarikan($request);
        $penarikan = Penarikan::with('detail')->findOrFail($id);
        $user = $request->user();

        if (! $this->canEdit($user, $penarikan)) {
            abort(403);
        }

        $ruanganIdBaru = $user->isTeacher() ? ($validated['ruangan_id'] ?? $this->defaultRuanganIdForUser($user)) : ($validated['ruangan_id'] ?? null);

        if ($ruanganIdBaru && ! $this->userHasRuangan($user, (int) $ruanganIdBaru)) {
            return back()->withErrors(['ruangan_id' => 'Pilih ruangan yang menjadi tanggung jawab Anda.'])->withInput();
        }

        DB::transaction(function () use ($validated, $penarikan, $user, $ruanganIdBaru) {
            $tanggalLama = optional($penarikan->tanggal_keluar)->timezone(config('app.timezone'))->format('d/m/Y H:i');
            $ulasanLama = $penarikan->ulasan;
            $ruanganLama = optional($penarikan->ruangan)->nama_ruangan;
            $detailLama = $this->detailSummary($penarikan->detail);
            $tanggalBaruCarbon = Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal_keluar'], config('app.timezone'));
            $tanggalBaru = $tanggalBaruCarbon->format('d/m/Y H:i');
            $ulasanBaru = trim($validated['ulasan']);
            $items = $this->normalizedItems($validated['items']);

            if ($penarikan->isApproved()) {
                if (! $this->stokCukupUpdate($validated['items'], $penarikan)) {
                    abort(422, 'Stok barang tidak mencukupi untuk barang keluar ini.');
                }

                if (! $this->stokRuanganCukupUntukRollback($penarikan->ruangan_id, $this->detailToItems($penarikan->detail))) {
                    abort(422, 'Stok ruangan tidak cukup untuk memperbarui transaksi ini.');
                }

                $this->kembalikanStok($penarikan->detail);
                $this->kurangiStokRuanganDariItems($penarikan->ruangan_id, $this->detailToItems($penarikan->detail));
                $penarikan->detail()->delete();
                $penarikan->update([
                    'tanggal_keluar' => $tanggalBaruCarbon,
                    'ulasan' => $ulasanBaru,
                    'ruangan_id' => $ruanganIdBaru,
                ]);
                $this->simpanDetailDanKurangiStok($penarikan, $items);
                $this->tambahkanStokRuanganDariItems($penarikan->ruangan_id, $items);
            } else {
                $penarikan->detail()->delete();
                $penarikan->update([
                    'tanggal_keluar' => $tanggalBaruCarbon,
                    'ulasan' => $ulasanBaru,
                    'ruangan_id' => $ruanganIdBaru,
                ]);
                $this->simpanDetail($penarikan, $items);
            }

            $detailBaru = $this->itemsSummary($items);

            LogEditHelper::catatPerubahan([
                'nama_tabel' => 'barang_keluar',
                'data_id' => $penarikan->id,
                'nama_data' => $ulasanBaru,
            ], [
                ['kolom' => 'Tanggal Barang Keluar', 'lama' => $tanggalLama, 'baru' => $tanggalBaru],
                ['kolom' => 'Ulasan', 'lama' => $ulasanLama, 'baru' => $ulasanBaru],
                ['kolom' => 'Ruangan', 'lama' => $ruanganLama, 'baru' => optional($penarikan->ruangan)->nama_ruangan],
                ['kolom' => 'Detail Barang', 'lama' => $detailLama, 'baru' => $detailBaru],
            ]);
        });

        return redirect()->route('barang-keluar', ['detail' => $penarikan->id])->with('success', $user->isTeacher() ? 'Permintaan barang keluar berhasil diperbarui.' : 'Barang keluar berhasil diperbarui.');
    }

    public function hapus(Request $request, int $id): RedirectResponse
    {
        $penarikan = Penarikan::with('detail')->findOrFail($id);
        $user = $request->user();

        if (! $this->canDelete($user, $penarikan)) {
            abort(403);
        }

        $restoreStock = $request->boolean('restore_stock', true);

        try {
            DB::transaction(function () use ($penarikan, $restoreStock) {
                $namaData = $penarikan->ulasan;

                if ($penarikan->isApproved() && $restoreStock) {
                    if (! $this->stokRuanganCukupUntukRollback($penarikan->ruangan_id, $this->detailToItems($penarikan->detail))) {
                        abort(422, 'Stok ruangan tidak cukup untuk mengembalikan transaksi ini.');
                    }
                    $this->kembalikanStok($penarikan->detail);
                    $this->kurangiStokRuanganDariItems($penarikan->ruangan_id, $this->detailToItems($penarikan->detail));
                }

                $penarikan->detail()->delete();
                $penarikan->delete();

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'barang_keluar',
                    'data_id' => $penarikan->id,
                    'nama_data' => $namaData,
                    'aksi' => 'DELETE',
                    'catatan' => $penarikan->isPending()
                        ? 'Status masih pending saat dihapus.'
                        : (($penarikan->status === 'rejected')
                            ? 'Status ditolak saat dihapus.'
                            : ($restoreStock ? 'Kembalikan stok: Ya' : 'Kembalikan stok: Tidak')),
                ]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            if ($exception->getStatusCode() === 422) {
                return redirect()->route('barang-keluar', ['detail' => $penarikan->id])->withErrors([
                    'global' => 'Stok ruangan tidak cukup untuk mengembalikan transaksi ini.',
                ]);
            }

            throw $exception;
        }

        return redirect()->route('barang-keluar')->with('success', $user->isTeacher() ? 'Permintaan barang keluar berhasil dihapus.' : 'Barang keluar berhasil dihapus.');
    }

    public function hapusMassal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:barang_keluar,id'],
        ], [
            'ids.required' => 'Pilih minimal satu barang keluar untuk dihapus.',
        ]);

        $user = $request->user();
        $restoreStock = $request->boolean('restore_stock', true);
        $jumlah = 0;

        try {
            DB::transaction(function () use ($validated, $user, $restoreStock, &$jumlah) {
                $list = Penarikan::with('detail')->whereIn('id', $validated['ids'])->orderBy('id')->get();

                foreach ($list as $penarikan) {
                    if (! $this->canDelete($user, $penarikan)) {
                        abort(403);
                    }

                    $namaData = $penarikan->ulasan;

                    if ($penarikan->isApproved() && $restoreStock) {
                        if (! $this->stokRuanganCukupUntukRollback($penarikan->ruangan_id, $this->detailToItems($penarikan->detail))) {
                            abort(422, 'Stok ruangan tidak cukup untuk mengembalikan transaksi ini.');
                        }
                        $this->kembalikanStok($penarikan->detail);
                        $this->kurangiStokRuanganDariItems($penarikan->ruangan_id, $this->detailToItems($penarikan->detail));
                    }

                    $penarikan->detail()->delete();
                    $penarikan->delete();

                    LogEditHelper::catatAksi([
                        'nama_tabel' => 'barang_keluar',
                        'data_id' => $penarikan->id,
                        'nama_data' => $namaData,
                        'aksi' => 'DELETE',
                        'catatan' => $penarikan->isPending()
                            ? 'Status masih pending saat dihapus.'
                            : (($penarikan->status === 'rejected')
                                ? 'Status ditolak saat dihapus.'
                                : ($restoreStock ? 'Kembalikan stok: Ya' : 'Kembalikan stok: Tidak')),
                    ]);

                    $jumlah++;
                }
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            if ($exception->getStatusCode() === 422) {
                return redirect()->route('barang-keluar')->with('error', 'Stok ruangan tidak cukup untuk mengembalikan salah satu transaksi.');
            }

            throw $exception;
        }

        return redirect()->route('barang-keluar')->with('success', $jumlah . ' barang keluar berhasil dihapus.');
    }

    public function setujui(Request $request, int $id): RedirectResponse
    {
        $penarikan = null;

        try {
            DB::transaction(function () use ($id, $request, &$penarikan) {
                $penarikan = Penarikan::with('detail')->lockForUpdate()->findOrFail($id);

                if (! $penarikan->isPending()) {
                    abort(409, 'Permintaan ini sudah diproses.');
                }

                $this->kurangiStokDariDetail($penarikan->detail);
                $this->tambahkanStokRuanganDariItems($penarikan->ruangan_id, $this->detailToItems($penarikan->detail));
                $penarikan->update([
                    'status' => 'approved',
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'alasan_penolakan' => null,
                ]);

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'barang_keluar',
                    'data_id' => $penarikan->id,
                    'nama_data' => $penarikan->ulasan,
                    'aksi' => 'APPROVE',
                    'catatan' => 'Permintaan barang keluar disetujui.',
                ]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            if ($exception->getStatusCode() === 409) {
                return back()->with('error', $exception->getMessage());
            }

            if ($exception->getStatusCode() === 422) {
                return back()->with('error', 'Stok barang tidak mencukupi saat approval.');
            }

            throw $exception;
        }

        return back()->with('success', 'Permintaan barang keluar berhasil disetujui.');
    }

    public function tolak(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:255'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $penarikan = Penarikan::findOrFail($id);

        if (! $penarikan->isPending()) {
            return back()->with('error', 'Permintaan ini sudah diproses.');
        }

        $penarikan->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'alasan_penolakan' => trim($validated['alasan_penolakan']),
        ]);

        LogEditHelper::catatAksi([
            'nama_tabel' => 'barang_keluar',
            'data_id' => $penarikan->id,
            'nama_data' => $penarikan->ulasan,
            'aksi' => 'REJECT',
            'catatan' => 'Permintaan barang keluar ditolak. Alasan: ' . trim($validated['alasan_penolakan']),
        ]);

        return back()->with('success', 'Permintaan barang keluar berhasil ditolak.');
    }

    private function createFormViewData(Request $request): array
    {
        return [
            'judul' => $request->user()->hasPermission('barang_keluar.manage') ? 'Tambah Barang Keluar' : 'Ajukan Barang Keluar',
            'barangList' => $this->barangListForPenarikanForm(),
            'ruanganTerpilih' => old('ruangan_id', $this->defaultRuanganIdForUser($request->user())),
            'ruanganNameTerpilih' => old('ruangan_name_display', optional($this->defaultRuanganForUser($request->user()))->nama_ruangan),
            'userRuangan' => $this->defaultRuanganForUser($request->user()),
            'items' => old('items', [
                ['barang_id' => '', 'barang_nama' => '', 'jumlah_baik' => 0, 'jumlah_kurang_baik' => 0, 'jumlah_rusak' => 0],
            ]),
        ];
    }

    private function resolveRuanganId(Request $request): ?int
    {
        $current = $request->input('ruangan_id');

        if (filled($current) && Ruangan::query()->whereKey($current)->exists()) {
            return (int) $current;
        }

        $name = trim((string) $request->input('ruangan_name_display', ''));

        if ($name === '' || mb_strtolower($name) === 'belum dipilih') {
            return null;
        }

        return Ruangan::query()->where('nama_ruangan', $name)->value('id');
    }

    private function detailViewData(User $user, Penarikan $penarikan): array
    {
        return [
            'transaksi' => $penarikan,
            'barangList' => $this->barangListForPenarikanForm(),
            'ruanganList' => $this->ruanganOptionsForUser($user),
            'ruanganNameTerpilih' => old('ruangan_name_display', $penarikan->ruangan?->nama_ruangan ?? optional($this->defaultRuanganForUser($user))->nama_ruangan),
            'userRuangan' => $this->defaultRuanganForUser($user),
            'items' => old('items', $penarikan->detail->map(function (DetailPenarikan $item) {
                return [
                    'barang_id' => $item->barang_id,
                    'barang_nama' => $item->barang?->nama_barang,
                    'jumlah_baik' => $item->jumlah_baik,
                    'jumlah_kurang_baik' => $item->jumlah_kurang_baik,
                    'jumlah_rusak' => $item->jumlah_rusak,
                ];
            })->all()),
            'canEdit' => $this->canEdit($user, $penarikan),
            'canDelete' => $this->canDelete($user, $penarikan),
            'canReview' => $user->hasPermission('barang_keluar.review') && $penarikan->isPending(),
            'showSeparateReviewSection' => $user->hasPermission('barang_keluar.review') && $penarikan->isPending(),
        ];
    }

    private function validatePenarikan(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'tanggal_keluar' => ['required', 'date_format:Y-m-d H:i'],
            'ulasan' => ['required', 'string', 'max:255'],
            'ruangan_id' => ['nullable', 'integer', 'exists:ruangan,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.barang_id' => ['nullable', 'integer'],
            'items.*.barang_nama' => ['nullable', 'string', 'max:80'],
            'items.*.jumlah_baik' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'items.*.jumlah_kurang_baik' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'items.*.jumlah_rusak' => ['nullable', 'integer', 'min:0', 'max:999999'],
        ], [
            'tanggal_keluar.required' => 'Tanggal barang keluar wajib diisi.',
            'ulasan.required' => 'Ulasan wajib diisi.',
            'items.required' => 'Minimal satu barang harus diisi.',
            'items.min' => 'Minimal satu barang harus diisi.',
        ]);

        $validator->after(function ($validator) use ($request) {
            $items = collect($request->input('items', []));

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
                    $validator->errors()->add("items.$index.jumlah_baik", 'Setiap barang harus memiliki jumlah barang keluar.');
                }

                if ($barangId > 0) {
                    if (in_array($barangId, $barangIds, true)) {
                        $validator->errors()->add("items.$index.barang_nama", 'Barang dalam satu transaksi tidak boleh duplikat.');
                    }

                    $barangIds[] = $barangId;
                }
            }
        });

        return $validator->validate();
    }

    private function barangListForPenarikanForm()
    {
        return Barang::query()
            ->withCount('stokRuangan')
            ->orderBy('nama_barang')
            ->get();
    }

    private function normalizedItems(array $items): array
    {
        return collect($items)->map(function (array $item) {
            return [
                'barang_id' => $this->resolveBarangId($item),
                'jumlah_baik' => (int) ($item['jumlah_baik'] ?? 0),
                'jumlah_kurang_baik' => (int) ($item['jumlah_kurang_baik'] ?? 0),
                'jumlah_rusak' => (int) ($item['jumlah_rusak'] ?? 0),
            ];
        })->all();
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

    private function stokCukupUntukItems(array $items): bool
    {
        foreach ($this->normalizedItems($items) as $item) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($item['barang_id']);
            if ($barang->stok_baik < $item['jumlah_baik'] || $barang->stok_kurang_baik < $item['jumlah_kurang_baik'] || $barang->stok_rusak < $item['jumlah_rusak']) {
                return false;
            }
        }

        return true;
    }

    private function stokCukupUpdate(array $items, ?Penarikan $ignore = null): bool
    {
        foreach ($this->normalizedItems($items) as $item) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($item['barang_id']);
            $stokBaik = $barang->stok_baik;
            $stokKurangBaik = $barang->stok_kurang_baik;
            $stokRusak = $barang->stok_rusak;

            if ($ignore && $ignore->isApproved()) {
                $detailLama = $ignore->detail->firstWhere('barang_id', $item['barang_id']);
                $stokBaik += $detailLama?->jumlah_baik ?? 0;
                $stokKurangBaik += $detailLama?->jumlah_kurang_baik ?? 0;
                $stokRusak += $detailLama?->jumlah_rusak ?? 0;
            }

            if ($stokBaik < $item['jumlah_baik'] || $stokKurangBaik < $item['jumlah_kurang_baik'] || $stokRusak < $item['jumlah_rusak']) {
                return false;
            }
        }

        return true;
    }

    private function simpanDetail(Penarikan $penarikan, array $items): void
    {
        foreach ($items as $item) {
            $penarikan->detail()->create($item);
        }
    }

    private function simpanDetailDanKurangiStok(Penarikan $penarikan, array $items): void
    {
        foreach ($items as $item) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($item['barang_id']);

            if ($barang->stok_baik < $item['jumlah_baik'] || $barang->stok_kurang_baik < $item['jumlah_kurang_baik'] || $barang->stok_rusak < $item['jumlah_rusak']) {
                abort(422, 'Stok barang tidak mencukupi.');
            }

            $penarikan->detail()->create($item);

            $barang->decrement('stok_baik', $item['jumlah_baik']);
            $barang->decrement('stok_kurang_baik', $item['jumlah_kurang_baik']);
            $barang->decrement('stok_rusak', $item['jumlah_rusak']);
        }
    }

    private function kurangiStokDariDetail($detailItems): void
    {
        foreach ($detailItems as $detail) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($detail->barang_id);

            if ($barang->stok_baik < $detail->jumlah_baik || $barang->stok_kurang_baik < $detail->jumlah_kurang_baik || $barang->stok_rusak < $detail->jumlah_rusak) {
                abort(422, 'Stok barang tidak mencukupi.');
            }

            $barang->decrement('stok_baik', $detail->jumlah_baik);
            $barang->decrement('stok_kurang_baik', $detail->jumlah_kurang_baik);
            $barang->decrement('stok_rusak', $detail->jumlah_rusak);
        }
    }

    private function kembalikanStok($detailItems): void
    {
        foreach ($detailItems as $detail) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($detail->barang_id);
            $barang->increment('stok_baik', $detail->jumlah_baik);
            $barang->increment('stok_kurang_baik', $detail->jumlah_kurang_baik);
            $barang->increment('stok_rusak', $detail->jumlah_rusak);
        }
    }

    private function tambahkanStokRuanganDariItems(?int $ruanganId, array $items): void
    {
        if (! $ruanganId) {
            return;
        }

        foreach ($this->normalizedItems($items) as $item) {
            $stok = StokRuangan::query()->firstOrCreate([
                'ruangan_id' => $ruanganId,
                'barang_id' => $item['barang_id'],
            ], [
                'stok_baik' => 0,
                'stok_kurang_baik' => 0,
                'stok_rusak' => 0,
            ]);

            $stok->increment('stok_baik', $item['jumlah_baik']);
            $stok->increment('stok_kurang_baik', $item['jumlah_kurang_baik']);
            $stok->increment('stok_rusak', $item['jumlah_rusak']);
        }
    }

    private function stokRuanganCukupUntukRollback(?int $ruanganId, array $items): bool
    {
        if (! $ruanganId) {
            return true;
        }

        foreach ($this->normalizedItems($items) as $item) {
            $stok = StokRuangan::query()->where('ruangan_id', $ruanganId)->where('barang_id', $item['barang_id'])->lockForUpdate()->first();
            if (! $stok || $stok->stok_baik < $item['jumlah_baik'] || $stok->stok_kurang_baik < $item['jumlah_kurang_baik'] || $stok->stok_rusak < $item['jumlah_rusak']) {
                return false;
            }
        }

        return true;
    }

    private function kurangiStokRuanganDariItems(?int $ruanganId, array $items): void
    {
        if (! $ruanganId) {
            return;
        }

        foreach ($this->normalizedItems($items) as $item) {
            $stok = StokRuangan::query()->where('ruangan_id', $ruanganId)->where('barang_id', $item['barang_id'])->lockForUpdate()->firstOrFail();
            $stok->decrement('stok_baik', $item['jumlah_baik']);
            $stok->decrement('stok_kurang_baik', $item['jumlah_kurang_baik']);
            $stok->decrement('stok_rusak', $item['jumlah_rusak']);
        }
    }

    private function detailSummary($detailItems): string
    {
        return collect($detailItems)->map(function ($detail) {
            return $detail->barang?->nama_barang . ' (B:' . $detail->jumlah_baik . ', KB:' . $detail->jumlah_kurang_baik . ', R:' . $detail->jumlah_rusak . ')';
        })->implode('; ');
    }

    private function itemsSummary(array $items): string
    {
        return collect($items)->map(function (array $item) {
            $barang = Barang::find($item['barang_id']);
            return ($barang?->nama_barang ?? 'Barang') . ' (B:' . $item['jumlah_baik'] . ', KB:' . $item['jumlah_kurang_baik'] . ', R:' . $item['jumlah_rusak'] . ')';
        })->implode('; ');
    }

    private function detailToItems($detailItems): array
    {
        return collect($detailItems)->map(function ($detail) {
            return [
                'barang_id' => $detail->barang_id,
                'jumlah_baik' => $detail->jumlah_baik,
                'jumlah_kurang_baik' => $detail->jumlah_kurang_baik,
                'jumlah_rusak' => $detail->jumlah_rusak,
            ];
        })->all();
    }

    private function ruanganOptionsForUser(User $user)
    {
        return Ruangan::query()
            ->with('guruLinks.role')
            ->when($user->isTeacher() && ! $user->hasPermission('ruangan.manage'), function ($query) use ($user) {
                $query->whereHas('guruLinks', fn ($guruQuery) => $guruQuery->where('users.id', $user->id));
            })
            ->orderBy('nama_ruangan')
            ->get();
    }

    private function defaultRuanganForUser(User $user): ?Ruangan
    {
        return $user->primaryRuanganLink();
    }

    private function defaultRuanganIdForUser(User $user): ?int
    {
        return $this->defaultRuanganForUser($user)?->id;
    }

    private function userHasRuangan(User $user, int $ruanganId): bool
    {
        if (! $user->isTeacher()) {
            return true;
        }

        return $user->hasRuanganAccess($ruanganId);
    }

    private function canView($user, Penarikan $penarikan): bool
    {
        if ($user->hasPermission('barang_keluar.view')) {
            return true;
        }

        return $user->hasPermission('barang_keluar.view_own') && (int) $penarikan->requested_by === (int) $user->id;
    }

    private function authorizeView($user, Penarikan $penarikan): void
    {
        if (! $this->canView($user, $penarikan)) {
            abort(403);
        }
    }

    private function canEdit($user, Penarikan $penarikan): bool
    {
        return $user->hasPermission('barang_keluar.manage');
    }

    private function canDelete($user, Penarikan $penarikan): bool
    {
        return $user->hasPermission('barang_keluar.manage');
    }
}
