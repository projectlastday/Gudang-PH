<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Penarikan;
use App\Models\Ruangan;
use App\Models\StokRuangan;
use App\Models\User;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use App\Support\LogEditHelper;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RuanganController extends Controller
{
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if ($user->isTeacher() && ! $user->hasPermission('ruangan.manage')) {
            $ruanganListGuru = $user->ruanganLinks()->with('guruLinks.role')->orderByPivot('utama', 'desc')->orderBy('nama_ruangan')->get();

            if ($ruanganListGuru->isEmpty()) {
                return view('pages.ruangan-guru', [
                    'judul' => 'Ruangan Saya',
                    'ruangan' => null,
                    'ruanganListGuru' => collect(),
                    'barangList' => collect(),
                    'filters' => [],
                    'daftarKategori' => [],
                    'daftarBarang' => [],
                ]);
            }

            $requestedRuanganId = (int) $request->input('ruangan_id', 0);
            $ruangan = $ruanganListGuru->firstWhere('id', $requestedRuanganId)
                ?? $ruanganListGuru->first(fn ($item) => (bool) ($item->pivot->utama ?? false))
                ?? $ruanganListGuru->first();

            $barangList = $this->filteredRuanganStokQuery($request, $ruangan->id)->get();
            $daftarBarang = $barangList->map(fn ($stok) => (object) [
                'id' => $stok->barang_id,
                'nama_barang' => $stok->barang?->nama_barang,
                'stok_baik' => $stok->stok_baik,
                'stok_kurang_baik' => $stok->stok_kurang_baik,
                'stok_rusak' => $stok->stok_rusak,
            ])->sortBy('nama_barang')->values();

            $daftarKategori = $barangList->groupBy('barang.kategori.nama_kategori')
                ->map(fn ($group, $name) => (object) [
                    'nama_kategori' => $name,
                    'barang_count' => $group->count(),
                ])
                ->filter(fn ($item) => ! empty($item->nama_kategori))
                ->sortBy('nama_kategori')
                ->values();

            return view('pages.ruangan-guru', [
                'judul' => 'Ruangan Saya',
                'ruangan' => $ruangan,
                'ruanganListGuru' => $ruanganListGuru,
                'barangList' => $barangList,
                'filters' => array_merge($request->all(), ['ruangan_id' => $ruangan->id]),
                'daftarKategori' => $daftarKategori,
                'daftarBarang' => $daftarBarang,
            ]);
        }

        $detailRuangan = null;
        $detailViewData = [];
        $detailId = (int) $request->input('detail', 0);

        if ($detailId > 0) {
            $detailRuangan = Ruangan::with(['guruLinks.role'])->find($detailId);

            if ($detailRuangan) {
                [, $detailViewData] = $this->detailViewData($detailRuangan->id);
            }
        }

        $query = $this->filteredQuery($request);

        $picTerpilih = null;
        if ($request->filled('pic_user_id')) {
            $picTerpilih = User::find($request->input('pic_user_id'));
        }

        return view('pages.ruangan', array_merge([
            'judul' => 'Ruangan',
            'data' => $query->paginate(20)->withQueryString(),
            'detailId' => $detailId,
            'detailRuangan' => $detailRuangan,
            'daftarRuangan' => Ruangan::query()
                ->with('guruLinks')
                ->orderBy('nama_ruangan')
                ->get()
                ->map(function ($ruangan) {
                    $picUsername = $ruangan->pic?->username;

                    $secondaryUsers = $ruangan->guruLinks
                        ->reject(fn ($user) => (bool) ($user->pivot->utama ?? false))
                        ->pluck('username')
                        ->filter()
                        ->reject(fn ($username) => $picUsername && $username === $picUsername)
                        ->values();

                    $metaParts = [
                        $picUsername ? 'PIC Utama: ' . $picUsername : 'Belum ada PIC Utama',
                    ];

                    if ($secondaryUsers->isNotEmpty()) {
                        $metaParts[] = 'Secondary: ' . $secondaryUsers->implode(', ');
                    }

                    return (object) [
                        'nama' => $ruangan->nama_ruangan,
                        'meta' => implode(' · ', $metaParts),
                    ];
                })
                ->unique('nama')
                ->values(),
            'daftarPic' => User::query()
                ->with(['role', 'ruanganLinks.guruLinks'])
                ->orderBy('username')
                ->get()
                ->map(function ($user) {
                    $utamaRooms = $user->ruanganLinks
                        ->filter(fn ($ruangan) => $ruangan->pic?->id === $user->id)
                        ->pluck('nama_ruangan')
                        ->filter()
                        ->unique()
                        ->values();

                    $secondaryRooms = $user->ruanganLinks
                        ->filter(function ($ruangan) use ($user) {
                            if ($ruangan->pic?->id === $user->id) {
                                return false;
                            }

                            $secondaryUsers = $ruangan->guruLinks
                                ->reject(fn ($guruLink) => (bool) ($guruLink->pivot->utama ?? false));

                            return $secondaryUsers->contains(fn ($secondaryUser) => $secondaryUser->id === $user->id);
                        })
                        ->pluck('nama_ruangan')
                        ->filter()
                        ->unique()
                        ->values();

                    $metaParts = [$user->roleLabel()];

                    if ($utamaRooms->isNotEmpty()) {
                        $metaParts[] = 'Utama: ' . $utamaRooms->implode(', ');
                    }

                    if ($secondaryRooms->isNotEmpty()) {
                        $metaParts[] = 'Secondary: ' . $secondaryRooms->implode(', ');
                    }

                    return (object) [
                        'username' => $user->username,
                        'meta' => implode(' · ', $metaParts),
                    ];
                })
                ->unique('username')
                ->values(),
            'daftarBarang' => DB::table('stok_ruangan')
                ->join('barang', 'stok_ruangan.barang_id', '=', 'barang.id')
                ->leftJoin('kategori', 'barang.kategori_id', '=', 'kategori.id')
                ->select(
                    'barang.id',
                    'barang.nama_barang',
                    'barang.kategori_id',
                    'kategori.nama_kategori',
                    DB::raw('SUM(COALESCE(stok_ruangan.stok_baik, 0)) as stok_baik'),
                    DB::raw('SUM(COALESCE(stok_ruangan.stok_kurang_baik, 0)) as stok_kurang_baik'),
                    DB::raw('SUM(COALESCE(stok_ruangan.stok_rusak, 0)) as stok_rusak')
                )
                ->whereNull('stok_ruangan.deleted_at')
                ->whereNull('barang.deleted_at')
                ->groupBy('barang.id', 'barang.nama_barang', 'barang.kategori_id', 'kategori.nama_kategori')
                ->havingRaw('SUM(COALESCE(stok_ruangan.stok_baik, 0) + COALESCE(stok_ruangan.stok_kurang_baik, 0) + COALESCE(stok_ruangan.stok_rusak, 0)) > 0')
                ->orderBy('barang.nama_barang')
                ->get()
                ->map(fn($b) => (object) [
                    'id' => $b->id,
                    'nama_barang' => $b->nama_barang,
                    'stok_baik' => (int) $b->stok_baik,
                    'stok_kurang_baik' => (int) $b->stok_kurang_baik,
                    'stok_rusak' => (int) $b->stok_rusak,
                    'kategori_id' => $b->kategori_id,
                    'kategori_nama' => $b->nama_kategori,
                ]),
            'daftarKategori' => DB::table('stok_ruangan')
                ->join('barang', 'stok_ruangan.barang_id', '=', 'barang.id')
                ->join('kategori', 'barang.kategori_id', '=', 'kategori.id')
                ->select('kategori.nama_kategori as nama', DB::raw('SUM(COALESCE(stok_ruangan.stok_baik, 0) + COALESCE(stok_ruangan.stok_kurang_baik, 0) + COALESCE(stok_ruangan.stok_rusak, 0)) as total_barang'))
                ->whereNull('stok_ruangan.deleted_at')
                ->whereNull('barang.deleted_at')
                ->whereNull('kategori.deleted_at')
                ->whereRaw('(COALESCE(stok_ruangan.stok_baik, 0) + COALESCE(stok_ruangan.stok_kurang_baik, 0) + COALESCE(stok_ruangan.stok_rusak, 0)) > 0')
                ->groupBy('kategori.nama_kategori')
                ->orderBy('kategori.nama_kategori')
                ->get()
                ->map(fn($k) => (object)[
                    'nama' => $k->nama,
                    'meta' => $k->total_barang . ' barang'
                ]),
            'picList' => $this->availablePicUsers(),
            'picSecondaryList' => $this->availableSecondaryPicUsers(),
            'tipeOptions' => Ruangan::TIPE_OPTIONS,
            'picTerpilih' => $picTerpilih,
        ], $detailViewData));
    }

    public function tambah(): RedirectResponse
    {
        return redirect()->route('ruangan', ['open_form' => 1]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $request->merge([
            'pic_user_id' => $this->resolvePicUserId($request),
            'secondary_user_ids' => collect($request->input('secondary_user_ids', []))->map(fn ($id) => (int) $id)->filter()->values()->all(),
        ]);

        if ($this->hasInvalidPicName($request)) {
            return back()->withErrors(['pic_user_id' => 'Pilih PIC utama dari daftar akun yang tersedia.'])->withInput();
        }

        $validated = $this->validateRuangan($request);

        if ($this->isPicUserTakenByAnotherRuangan($validated['pic_user_id'] ?? null)) {
            return back()->withErrors(['pic_user_id' => 'PIC utama itu sudah dipakai sebagai ruangan utama di ruangan lain.'])->withInput();
        }

        if (($validated['pic_user_id'] ?? null) && in_array((int) $validated['pic_user_id'], $validated['secondary_user_ids'] ?? [], true)) {
            return back()->withErrors(['secondary_user_ids' => 'PIC utama tidak boleh dipilih sebagai PIC secondary.'])->withInput();
        }

        $ruangan = DB::transaction(function () use ($validated) {
            $ruangan = Ruangan::create([
                'nama_ruangan' => trim($validated['nama_ruangan']),
                'tipe_ruangan' => $validated['tipe_ruangan'],
                'created_at' => Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal'], config('app.timezone')),
            ]);

            $this->syncRuanganPic($ruangan, $validated['pic_user_id'] ?? null, $validated['secondary_user_ids'] ?? []);

            return $ruangan->fresh('guruLinks');
        });

        LogEditHelper::catatAksi([
            'nama_tabel' => 'ruangan',
            'data_id' => $ruangan->id,
            'nama_data' => $ruangan->nama_ruangan,
            'aksi' => 'CREATE',
            'catatan' => 'Ruangan baru ditambahkan. Tipe: ' . $ruangan->tipeLabel(),
        ]);

        if (($validated['aksi_lanjut'] ?? '') === 'tambah_akun') {
            return redirect()
                ->route('admin.akun.index', ['open_form' => 1, 'ruangan_id' => $ruangan->id])
                ->with('success', 'Ruangan berhasil ditambahkan. Silakan lanjut tambah akun.');
        }

        return redirect()->route('ruangan')->with('success', 'Ruangan berhasil ditambahkan.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $request->merge([
            'pic_user_id' => $this->resolvePicUserId($request),
            'secondary_user_ids' => collect($request->input('secondary_user_ids', []))->map(fn ($id) => (int) $id)->filter()->values()->all(),
        ]);

        if ($this->hasInvalidPicName($request)) {
            return back()->withErrors(['pic_user_id' => 'Pilih PIC utama dari daftar akun yang tersedia.'])->withInput();
        }

        $validated = $this->validateRuangan($request);
        $ruangan = Ruangan::with('guruLinks.role')->findOrFail($id);

        if ($this->isPicUserTakenByAnotherRuangan($validated['pic_user_id'] ?? null, $ruangan->id)) {
            return back()->withErrors(['pic_user_id' => 'PIC utama itu sudah dipakai sebagai ruangan utama di ruangan lain.'])->withInput();
        }

        if (($validated['pic_user_id'] ?? null) && in_array((int) $validated['pic_user_id'], $validated['secondary_user_ids'] ?? [], true)) {
            return back()->withErrors(['secondary_user_ids' => 'PIC utama tidak boleh dipilih sebagai PIC secondary.'])->withInput();
        }

        $namaLama = $ruangan->nama_ruangan;
        $tipeLama = $ruangan->tipeLabel();
        $picLama = $ruangan->pic?->username ?? '-';
        $tanggalLama = optional($ruangan->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i');

        $tanggalBaru = Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal'], config('app.timezone'));
        DB::transaction(function () use ($ruangan, $validated, $tanggalBaru) {
            $ruangan->update([
                'nama_ruangan' => trim($validated['nama_ruangan']),
                'tipe_ruangan' => $validated['tipe_ruangan'],
                'created_at' => $tanggalBaru,
            ]);

            $this->syncRuanganPic($ruangan, $validated['pic_user_id'] ?? null, $validated['secondary_user_ids'] ?? []);
        });
        $ruangan->refresh()->load('guruLinks.role');

        LogEditHelper::catatPerubahan([
            'nama_tabel' => 'ruangan',
            'data_id' => $ruangan->id,
            'nama_data' => $ruangan->nama_ruangan,
        ], [
            ['kolom' => 'Nama Ruangan', 'lama' => $namaLama, 'baru' => $ruangan->nama_ruangan],
            ['kolom' => 'Tipe Ruangan', 'lama' => $tipeLama, 'baru' => $ruangan->tipeLabel()],
            ['kolom' => 'PIC', 'lama' => $picLama, 'baru' => $ruangan->pic?->username ?? '-'],
            ['kolom' => 'Tanggal', 'lama' => $tanggalLama, 'baru' => $tanggalBaru->format('d/m/Y H:i')],
        ]);

        return redirect()->route('ruangan', ['detail' => $ruangan->id])->with('success', 'Ruangan berhasil diperbarui.');
    }

    public function hapus(Request $request, int $id): RedirectResponse
    {
        $ruangan = Ruangan::with(['stok.barang'])->findOrFail($id);
        $restoreStock = $request->boolean('restore_stock', true);

        DB::transaction(function () use ($ruangan, $restoreStock) {
            if ($restoreStock) {
                foreach ($ruangan->stok as $stokRuangan) {
                    $barang = $stokRuangan->barang;
                    if (! $barang) {
                        continue;
                    }

                    $barang->increment('stok_baik', (int) $stokRuangan->stok_baik);
                    $barang->increment('stok_kurang_baik', (int) $stokRuangan->stok_kurang_baik);
                    $barang->increment('stok_rusak', (int) $stokRuangan->stok_rusak);
                }
            }

            $ruangan->guruLinks()->detach();
            $ruangan->delete();

            LogEditHelper::catatAksi([
                'nama_tabel' => 'ruangan',
                'data_id' => $ruangan->id,
                'nama_data' => $ruangan->nama_ruangan,
                'aksi' => 'DELETE',
                'catatan' => $restoreStock ? 'Kembalikan stok: Ya' : 'Kembalikan stok: Tidak',
            ]);
        });

        return redirect()->route('ruangan')->with('success', 'Ruangan berhasil dihapus.');
    }

    public function hapusMassal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:ruangan,id'],
        ], [
            'ids.required' => 'Pilih minimal satu ruangan untuk dihapus.',
        ]);

        $restoreStock = $request->boolean('restore_stock', true);
        $jumlah = 0;

        DB::transaction(function () use ($validated, $restoreStock, &$jumlah) {
            $list = Ruangan::with(['stok.barang'])->whereIn('id', $validated['ids'])->orderBy('id')->get();

            foreach ($list as $ruangan) {
                if ($restoreStock) {
                    foreach ($ruangan->stok as $stokRuangan) {
                        $barang = $stokRuangan->barang;
                        if (! $barang) {
                            continue;
                        }

                        $barang->increment('stok_baik', (int) $stokRuangan->stok_baik);
                        $barang->increment('stok_kurang_baik', (int) $stokRuangan->stok_kurang_baik);
                        $barang->increment('stok_rusak', (int) $stokRuangan->stok_rusak);
                    }
                }

                $ruangan->guruLinks()->detach();
                $ruangan->delete();

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'ruangan',
                    'data_id' => $ruangan->id,
                    'nama_data' => $ruangan->nama_ruangan,
                    'aksi' => 'DELETE',
                    'catatan' => $restoreStock ? 'Kembalikan stok: Ya' : 'Kembalikan stok: Tidak',
                ]);

                $jumlah++;
            }
        });

        return redirect()->route('ruangan')->with('success', $jumlah . ' ruangan berhasil dihapus.');
    }

    public function exportDocx(Request $request, DocxTableExportService $exportService)
    {
        return $exportService->download('Laporan Ruangan', ['No', 'Nama Ruangan', 'Tipe', 'PIC Utama', 'PIC Secondary', 'Jumlah Stok Barang'], $this->exportRows($request), 'ruangan-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $exportService)
    {
        return $exportService->download('Laporan Ruangan', ['No', 'Nama Ruangan', 'Tipe', 'PIC Utama', 'PIC Secondary', 'Jumlah Stok Barang'], $this->exportRows($request), 'ruangan-' . now()->format('Ymd-His'));
    }

    public function exportDetailStokDocx(Request $request, int $id, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        if (! $this->canAccessRuanganDetail($request->user(), $id)) {
            return redirect()->route('ruangan')->with('error', 'Anda tidak punya hak akses untuk melihat detail ruangan itu.');
        }

        [$ruangan, $data] = $this->detailViewData($id);
        $rows = $data['barangList']->map(fn ($stok, $index) => [
            $index + 1,
            $stok->barang?->kategori?->nama_kategori ?? '-',
            $stok->barang?->nama_barang ?? '-',
            $stok->stok_baik,
            $stok->stok_kurang_baik,
            $stok->stok_rusak,
            $stok->total(),
        ])->toArray();

        return $docx->download('Stok Ruangan: ' . $ruangan->nama_ruangan, ['No', 'Kategori', 'Barang', 'Baik', 'Kurang Baik', 'Rusak', 'Total'], $rows, 'stok-ruangan-' . Str::slug($ruangan->nama_ruangan) . '-' . now()->format('Ymd-His'));
    }

    public function exportDetailStokPdf(Request $request, int $id, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        if (! $this->canAccessRuanganDetail($request->user(), $id)) {
            return redirect()->route('ruangan')->with('error', 'Anda tidak punya hak akses untuk melihat detail ruangan itu.');
        }

        [$ruangan, $data] = $this->detailViewData($id);
        $rows = $data['barangList']->map(fn ($stok, $index) => [
            $index + 1,
            $stok->barang?->kategori?->nama_kategori ?? '-',
            $stok->barang?->nama_barang ?? '-',
            $stok->stok_baik,
            $stok->stok_kurang_baik,
            $stok->stok_rusak,
            $stok->total(),
        ])->toArray();

        return $pdf->download('Stok Ruangan: ' . $ruangan->nama_ruangan, ['No', 'Kategori', 'Barang', 'Baik', 'Kurang Baik', 'Rusak', 'Total'], $rows, 'stok-ruangan-' . Str::slug($ruangan->nama_ruangan) . '-' . now()->format('Ymd-His'));
    }

    public function exportDetailRiwayatDocx(Request $request, int $id, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        if (! $this->canAccessRuanganDetail($request->user(), $id)) {
            return redirect()->route('ruangan')->with('error', 'Anda tidak punya hak akses untuk melihat detail ruangan itu.');
        }

        [$ruangan, $data] = $this->detailViewData($id);
        $rows = $data['riwayatKeluar']->map(fn ($item, $index) => [
            $index + 1,
            optional($item->tanggal_keluar)->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            $item->requester?->username ?? '-',
            ucfirst($item->status),
            $item->ulasan,
            $item->detail->count() . ' barang',
        ])->toArray();

        return $docx->download('Riwayat Keluar: ' . $ruangan->nama_ruangan, ['No', 'Tanggal', 'Pengaju', 'Status', 'Ulasan', 'Jumlah'], $rows, 'riwayat-keluar-' . Str::slug($ruangan->nama_ruangan) . '-' . now()->format('Ymd-His'));
    }

    public function exportDetailRiwayatPdf(Request $request, int $id, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        if (! $this->canAccessRuanganDetail($request->user(), $id)) {
            return redirect()->route('ruangan')->with('error', 'Anda tidak punya hak akses untuk melihat detail ruangan itu.');
        }

        [$ruangan, $data] = $this->detailViewData($id);
        $rows = $data['riwayatKeluar']->map(fn ($item, $index) => [
            $index + 1,
            optional($item->tanggal_keluar)->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            $item->requester?->username ?? '-',
            ucfirst($item->status),
            $item->ulasan,
            $item->detail->count() . ' barang',
        ])->toArray();

        return $pdf->download('Riwayat Keluar: ' . $ruangan->nama_ruangan, ['No', 'Tanggal', 'Pengaju', 'Status', 'Ulasan', 'Jumlah'], $rows, 'riwayat-keluar-' . Str::slug($ruangan->nama_ruangan) . '-' . now()->format('Ymd-His'));
    }

    private function exportRows(Request $request): array
    {
        return $this->filteredQuery($request)->get()->map(function (Ruangan $item, int $index) {
            return [
                $index + 1,
                $this->exportText($item->nama_ruangan),
                $item->tipeLabel(),
                $this->exportText($item->pic?->username),
                $this->exportText($this->secondaryPicNames($item), 48),
                $item->stok_count,
            ];
        })->all();
    }

    private function secondaryPicNames(Ruangan $ruangan): string
    {
        return $ruangan->guruLinks
            ->filter(fn ($user) => (bool) ($user->pivot?->secondary ?? false))
            ->pluck('username')
            ->filter()
            ->implode(', ');
    }

    private function exportText(?string $value, int $limit = 36): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '-';
        }

        return Str::limit($value, $limit, '...');
    }

    private function resolvePicUserId(Request $request): ?int
    {
        $current = $request->input('pic_user_id');

        if (filled($current) && User::query()->whereKey($current)->exists()) {
            return (int) $current;
        }

        $name = trim((string) $request->input('pic_user_name_display', ''));

        if ($name === '' || mb_strtolower($name) === 'belum dipilih') {
            return null;
        }

        return User::query()->where('username', $name)->value('id');
            
    }

    private function hasInvalidPicName(Request $request): bool
    {
        $name = trim((string) $request->input('pic_user_name_display', ''));

        if ($name === '' || mb_strtolower($name) === 'belum dipilih') {
            return false;
        }

        return blank($request->input('pic_user_id'));
    }

    private function validateRuangan(Request $request): array
    {
        return $request->validate([
            'nama_ruangan' => ['required', 'string', 'max:60'],
            'tipe_ruangan' => ['required', 'string', 'max:40'],
            'pic_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'secondary_user_ids' => ['nullable', 'array'],
            'secondary_user_ids.*' => ['integer', 'exists:users,id', 'distinct'],
            'tanggal' => ['required', 'date_format:Y-m-d H:i'],
            'aksi_lanjut' => ['nullable', 'string'],
        ], [
            'nama_ruangan.required' => 'Nama ruangan wajib diisi.',
            'tipe_ruangan.required' => 'Tipe ruangan wajib dipilih.',
            'tanggal.required' => 'Tanggal wajib diisi.',
        ]);
    }

    private function availablePicUsers(?Ruangan $currentRuangan = null)
    {
        $occupiedUserIds = DB::table('ruangan_user')
            ->where('utama', true)
            ->when($currentRuangan, fn ($query) => $query->where('ruangan_id', '!=', $currentRuangan->id))
            ->pluck('user_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        // PIC candidates are role-agnostic: every active account is eligible,
        // including custom roles created from Website Pengaturan.
        return User::query()
            ->with('role')
            ->when($occupiedUserIds->isNotEmpty(), fn ($query) => $query->whereNotIn('id', $occupiedUserIds->all()))
            ->orderBy('username')
            ->get();
    }

    private function isPicUserTakenByAnotherRuangan($userId, ?int $exceptRuanganId = null): bool
    {
        if (! $userId) {
            return false;
        }

        return DB::table('ruangan_user')
            ->where('user_id', (int) $userId)
            ->where('utama', true)
            ->when($exceptRuanganId, fn ($query) => $query->where('ruangan_id', '!=', $exceptRuanganId))
            ->exists();
    }

    private function syncRuanganPic(Ruangan $ruangan, ?int $userId, array $secondaryUserIds = []): void
    {
        $ruangan->refresh();
        $userId = $userId ?: null;

        $secondaryUserIds = collect($secondaryUserIds)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values();

        if ($userId) {
            $secondaryUserIds = $secondaryUserIds->reject(fn ($id) => $id === (int) $userId)->values();
        }

        DB::table('ruangan_user')
            ->where('ruangan_id', $ruangan->id)
            ->update(['utama' => false, 'secondary' => false]);

        if ($userId) {
            DB::table('ruangan_user')
                ->where('user_id', $userId)
                ->where('ruangan_id', '!=', $ruangan->id)
                ->update(['utama' => false]);

            $ruangan->guruLinks()->syncWithoutDetaching([
                $userId => ['utama' => true, 'secondary' => true],
            ]);
        }

        if ($secondaryUserIds->isNotEmpty()) {
            $syncPayload = $secondaryUserIds
                ->mapWithKeys(fn ($id) => [(int) $id => ['utama' => false, 'secondary' => true]])
                ->all();

            $ruangan->guruLinks()->syncWithoutDetaching($syncPayload);
        }

        DB::table('ruangan_user')
            ->where('ruangan_id', $ruangan->id)
            ->where('utama', false)
            ->where('secondary', false)
            ->delete();
    }

    private function filteredQuery(Request $request)
    {
        $user = $request->user();

        return Ruangan::query()
            ->with(['guruLinks.role'])
            ->when($user?->isTeacher() && ! $user?->hasPermission('ruangan.manage'), function ($query) use ($user) {
                $query->where(function ($scope) use ($user) {
                    $scope->whereHas('guruLinks', fn ($guruQuery) => $guruQuery->where('users.id', $user->id));
                });
            })
            ->withCount('stok')
            ->when($request->filled('cari'), function ($query) use ($request) {
                $query->where('nama_ruangan', 'like', '%' . trim((string) $request->input('cari')) . '%');
            })
            ->when($request->filled('pic'), function ($query) use ($request) {
                $pic = trim((string) $request->input('pic'));
                $query->whereHas('guruLinks', function ($userQuery) use ($pic) {
                    $userQuery
                        ->where('users.username', 'like', '%' . $pic . '%')
                        ->where(function ($pivotQuery) {
                            $pivotQuery->where('ruangan_user.utama', true)
                                ->orWhere('ruangan_user.secondary', true);
                        });
                });
            })
            ->when($request->filled('barang'), function ($query) use ($request) {
                $barang = trim((string) $request->input('barang'));
                $query->whereHas('stok.barang', fn ($barangQuery) => $barangQuery->where('nama_barang', 'like', '%' . $barang . '%'));
            })
            ->when($request->filled('kategori'), function ($query) use ($request) {
                $kategori = trim((string) $request->input('kategori'));
                $query->whereHas('stok.barang.kategori', fn ($kategoriQuery) => $kategoriQuery->where('nama_kategori', 'like', '%' . $kategori . '%'));
            })
            ->when($request->filled('mulai'), fn ($query) => $query->whereDate('created_at', '>=', $request->input('mulai')))
            ->when($request->filled('selesai'), fn ($query) => $query->whereDate('created_at', '<=', $request->input('selesai')))
            ->tap(function ($query) use ($request) {
                $urutan = (string) $request->input('urutan', 'tanggal');
                $urutan = in_array($urutan, ['tanggal', 'nama_ruangan', 'jumlah'], true) ? $urutan : 'tanggal';
                $arah = $request->input('arah', 'desc') === 'asc' ? 'asc' : 'desc';

                if ($urutan === 'nama_ruangan') {
                    $query->orderBy('nama_ruangan', $arah)->orderBy('id', $arah);
                    return;
                }

                if ($urutan === 'jumlah') {
                    $query->orderBy('stok_count', $arah)->orderBy('id', $arah);
                    return;
                }

                $query->orderBy('created_at', $arah)->orderBy('id', $arah);
            });
    }

    private function canAccessRuanganDetail(?User $user, int $ruanganId): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->isTeacher()) {
            if ($user->hasPermission('ruangan.manage')) {
                return true;
            }
            return $user->hasRuanganAccess($ruanganId);
        }

        return $user->isAdmin() || $user->isManager() || $user->hasPermission('ruangan.manage');
    }

    private function filteredRuanganStokQuery(Request $request, int $ruanganId)
    {
        $stokTipe = (string) $request->input('stok_tipe', 'stok_total');
        $stokTipe = in_array($stokTipe, ['stok_total', 'stok_baik', 'stok_kurang_baik', 'stok_rusak'], true)
            ? $stokTipe
            : 'stok_total';

        return StokRuangan::query()
            ->with(['ruangan', 'barang.kategori'])
            ->where('ruangan_id', $ruanganId)
            ->where(fn ($query) => $query->where('stok_baik', '>', 0)->orWhere('stok_kurang_baik', '>', 0)->orWhere('stok_rusak', '>', 0))
            ->when($request->filled('cari'), function ($query) use ($request) {
                $cari = trim((string) $request->input('cari'));
                $query->whereHas('barang', fn ($barangQuery) => $barangQuery->where('nama_barang', 'like', "%{$cari}%"));
            })
            ->when($request->filled('kategori'), function ($query) use ($request) {
                $kategori = trim((string) $request->input('kategori'));
                $query->whereHas('barang.kategori', fn ($kategoriQuery) => $kategoriQuery->where('nama_kategori', 'like', "%{$kategori}%"));
            })
            ->when($request->filled('stok_min'), function ($query) use ($request, $stokTipe) {
                $min = (int) $request->input('stok_min');
                if ($stokTipe === 'stok_total') {
                    $query->whereRaw('(stok_baik + stok_kurang_baik + stok_rusak) >= ?', [$min]);
                } else {
                    $query->where($stokTipe, '>=', $min);
                }
            })
            ->when($request->filled('stok_max'), function ($query) use ($request, $stokTipe) {
                $max = (int) $request->input('stok_max');
                if ($stokTipe === 'stok_total') {
                    $query->whereRaw('(stok_baik + stok_kurang_baik + stok_rusak) <= ?', [$max]);
                } else {
                    $query->where($stokTipe, '<=', $max);
                }
            })
            ->when($request->filled('stok_jenis') && $request->input('stok_jenis') !== 'semua', function ($query) use ($request) {
                $stokJenis = (string) $request->input('stok_jenis');
                if ($stokJenis === 'stok_baik') {
                    $query->where('stok_baik', '>', 0);
                } elseif ($stokJenis === 'stok_kurang_baik') {
                    $query->where('stok_kurang_baik', '>', 0);
                } elseif ($stokJenis === 'stok_rusak') {
                    $query->where('stok_rusak', '>', 0);
                }
            })
            ->when($request->filled('arah'), function ($query) use ($request) {
                $arah = (string) $request->input('arah');
                $query->orderBy('stok_baik', $arah);
            })
            ->orderBy('barang_id');
    }

    private function detailViewData(int $id): array
    {
        $ruangan = Ruangan::with(['guruLinks.role', 'stok.barang.kategori'])->findOrFail($id);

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

        return [$ruangan, [
            'ruangan' => $ruangan,
            'barangList' => $barangList,
            'riwayatKeluar' => $riwayatKeluar,
            'riwayatMutasiMasuk' => $riwayatMutasiMasuk,
            'riwayatMutasiKeluar' => $riwayatMutasiKeluar,
            'picList' => $this->availablePicUsers($ruangan),
            'picSecondaryList' => $this->availableSecondaryPicUsers($ruangan),
        ]];
    }

    private function availableSecondaryPicUsers(?Ruangan $currentRuangan = null)
    {
        // Secondary PIC candidates are role-agnostic and may already have a
        // different ruangan utama. Only the currently selected PIC utama is
        // prevented from being picked as secondary by JS + backend validation.
        return User::query()
            ->with('role')
            ->orderBy('username')
            ->get();
    }
}
