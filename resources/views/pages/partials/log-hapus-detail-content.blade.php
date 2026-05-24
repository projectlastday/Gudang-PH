@php
    $type = $detailPayload['type'] ?? ($detailLog->nama_tabel ?? null);
    $model = $detailPayload['model'] ?? null;

    $restoreRoute = match ($type) {
        'kategori' => route('log-hapus.pulihkan-kategori', $detailLog->data_id),
        'ruangan' => route('log-hapus.pulihkan-ruangan', $detailLog->data_id),
        'barang' => route('log-hapus.pulihkan-barang', $detailLog->data_id),
        'barang_masuk' => route('log-hapus.pulihkan-barang-masuk', $detailLog->data_id),
        'barang_keluar' => route('log-hapus.pulihkan-penarikan', $detailLog->data_id),
        'stok_opname' => route('log-hapus.pulihkan-stok-opname', $detailLog->data_id),
        'pindah_barang' => route('log-hapus.pulihkan-pindah-barang', $detailLog->data_id),
        default => null,
    };

    $deleteRoute = match ($type) {
        'kategori' => route('log-hapus.hapus-kategori', $detailLog->data_id),
        'ruangan' => route('log-hapus.hapus-ruangan', $detailLog->data_id),
        'barang' => route('log-hapus.hapus-barang', $detailLog->data_id),
        'barang_masuk' => route('log-hapus.hapus-barang-masuk', $detailLog->data_id),
        'barang_keluar' => route('log-hapus.hapus-penarikan', $detailLog->data_id),
        'stok_opname' => route('log-hapus.hapus-stok-opname', $detailLog->data_id),
        'pindah_barang' => route('log-hapus.hapus-pindah-barang', $detailLog->data_id),
        default => null,
    };
@endphp

@if ($type === 'kategori' && !empty($detailPayload['model']))
    @include('pages.partials.kategori-detail-content', [
        'isInline' => true,
        'showTag' => false,
        'detailMode' => 'restore',
        'restoreRoute' => $restoreRoute,
        'deleteRoute' => $deleteRoute,
        'closeRoute' => route('log-hapus', request()->except('detail_log')),
        'hideOpenPageButtons' => true,
        'kategori' => $detailPayload['model'],
        'barangList' => $detailPayload['barangList'],
        'riwayatBarangMasuk' => $detailPayload['riwayatBarangMasuk'],
        'riwayatBarangKeluar' => $detailPayload['riwayatBarangKeluar'],
    ])
@elseif ($type === 'ruangan' && !empty($detailPayload['ruangan']))
    <div class="mt-6">
        <div class="log-hapus-readonly-ruangan">
            @include('pages.partials.ruangan-detail-content', [
                'isInline' => true,
                'wrapperClass' => 'grid gap-6 xl:grid-cols-3',
                'ruangan' => $detailPayload['ruangan'],
                'barangList' => $detailPayload['barangList'] ?? collect(),
                'riwayatKeluar' => $detailPayload['riwayatKeluar'] ?? collect(),
                'riwayatMutasiMasuk' => $detailPayload['riwayatMutasiMasuk'] ?? collect(),
                'riwayatMutasiKeluar' => $detailPayload['riwayatMutasiKeluar'] ?? collect(),
                'picList' => $detailPayload['picList'] ?? collect(),
                'tipeOptions' => $detailPayload['tipeOptions'] ?? \App\Models\Ruangan::TIPE_OPTIONS,
            ])
        </div>
        <div class="kategori-detail-actions log-hapus-detail-actions mt-4">
            @if (auth()->user()->hasPermission('log_hapus.manage') && $detailLog->bisa_dipulihkan && $restoreRoute)
                <form method="POST" action="{{ $restoreRoute }}" class="inline-flex w-full sm:w-auto" data-confirm-message="Pulihkan data ini?">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="brand-btn-primary kategori-detail-actions__button">Pulihkan</button>
                </form>
            @endif
            @if (auth()->user()->hasPermission('log_hapus.manage') && $deleteRoute)
                <form method="POST" action="{{ $deleteRoute }}" class="inline-flex w-full sm:w-auto" data-confirm-message="Hapus permanen data ini?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="brand-btn-danger kategori-detail-actions__button">Hapus</button>
                </form>
            @endif
        </div>
    </div>
@elseif ($type === 'barang_masuk' && !empty($detailPayload['transaksi']))
    <div class="mt-6">
        <div class="log-hapus-readonly-bm">
            @include('pages.partials.barang-masuk-edit-form', [
                'isInline' => true,
                'wrapperClass' => 'grid gap-6 xl:grid-cols-3',
                'transaksi' => $detailPayload['transaksi'],
                'items' => $detailPayload['items'] ?? [],
                'barangList' => $detailPayload['barangList'] ?? collect(),
            ])
        </div>
        <div class="kategori-detail-actions log-hapus-detail-actions mt-4">
            @if (auth()->user()->hasPermission('log_hapus.manage') && $detailLog->bisa_dipulihkan && $restoreRoute)
                <form method="POST" action="{{ $restoreRoute }}" class="inline-flex w-full sm:w-auto" data-confirm-message="Pulihkan data ini?">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="brand-btn-primary kategori-detail-actions__button">Pulihkan</button>
                </form>
            @endif
            @if (auth()->user()->hasPermission('log_hapus.manage') && $deleteRoute)
                <form method="POST" action="{{ $deleteRoute }}" class="inline-flex w-full sm:w-auto" data-confirm-message="Hapus permanen data ini?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="brand-btn-danger kategori-detail-actions__button">Hapus</button>
                </form>
            @endif
        </div>
    </div>
@elseif ($type === 'barang_keluar' && !empty($detailPayload['transaksi']))
    <div class="mt-6">
        <div class="log-hapus-readonly-bk">
            @include('pages.partials.penarikan-detail-form', [
                'isInline' => true,
                'wrapperClass' => 'grid gap-6 xl:grid-cols-3',
                'transaksi' => $detailPayload['transaksi'],
                'items' => $detailPayload['items'] ?? [],
                'barangList' => $detailPayload['barangList'] ?? collect(),
                'ruanganList' => $detailPayload['ruanganList'] ?? collect(),
                'ruanganNameTerpilih' => $detailPayload['ruanganNameTerpilih'] ?? '',
                'userRuangan' => $detailPayload['userRuangan'] ?? null,
                'canEdit' => false,
                'canDelete' => false,
                'canReview' => false,
                'showSeparateReviewSection' => false,
            ])
        </div>
        <div class="kategori-detail-actions log-hapus-detail-actions mt-4">
            @if (auth()->user()->hasPermission('log_hapus.manage') && $detailLog->bisa_dipulihkan && $restoreRoute)
                <form method="POST" action="{{ $restoreRoute }}" class="inline-flex w-full sm:w-auto" data-confirm-message="Pulihkan data ini?">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="brand-btn-primary kategori-detail-actions__button">Pulihkan</button>
                </form>
            @endif
            @if (auth()->user()->hasPermission('log_hapus.manage') && $deleteRoute)
                <form method="POST" action="{{ $deleteRoute }}" class="inline-flex w-full sm:w-auto" data-confirm-message="Hapus permanen data ini?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="brand-btn-danger kategori-detail-actions__button">Hapus</button>
                </form>
            @endif
        </div>
    </div>
@elseif ($type === 'pindah_barang' && !empty($detailPayload['transaksi']))
    <div class="mt-6">
        <div class="log-hapus-readonly-pb">
            @include('pages.partials.pindah-barang-detail-form', [
                'isInline' => true,
                'wrapperClass' => 'grid gap-6 xl:grid-cols-3',
                'transaksi' => $detailPayload['transaksi'],
                'showManagementActions' => false,
            ])
        </div>
        <div class="kategori-detail-actions log-hapus-detail-actions mt-4">
            @if (auth()->user()->hasPermission('log_hapus.manage') && $detailLog->bisa_dipulihkan && $restoreRoute)
                <form method="POST" action="{{ $restoreRoute }}" class="inline-flex w-full sm:w-auto" data-confirm-message="Pulihkan data ini?">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="brand-btn-primary kategori-detail-actions__button">Pulihkan</button>
                </form>
            @endif
            @if (auth()->user()->hasPermission('log_hapus.manage') && $deleteRoute)
                <form method="POST" action="{{ $deleteRoute }}" class="inline-flex w-full sm:w-auto" data-confirm-message="Hapus permanen data ini?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="brand-btn-danger kategori-detail-actions__button">Hapus</button>
                </form>
            @endif
        </div>
    </div>
@elseif ($type === 'stok_opname' && !empty($detailPayload['transaksi']))
    <div class="mt-6">
        <div class="log-hapus-readonly-so">
            @include('pages.partials.stok-opname-edit-form', [
                'transaksi' => $detailPayload['transaksi'],
                'barangList' => $detailPayload['barangList'] ?? collect(),
                'barangTerpilih' => $detailPayload['barangTerpilih'] ?? null,
            ])
        </div>
        <div class="kategori-detail-actions log-hapus-detail-actions mt-4">
            @if (auth()->user()->hasPermission('log_hapus.manage') && $detailLog->bisa_dipulihkan && $restoreRoute)
                <form method="POST" action="{{ $restoreRoute }}" class="inline-flex w-full sm:w-auto" data-confirm-message="Pulihkan data ini?">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="brand-btn-primary kategori-detail-actions__button">Pulihkan</button>
                </form>
            @endif
            @if (auth()->user()->hasPermission('log_hapus.manage') && $deleteRoute)
                <form method="POST" action="{{ $deleteRoute }}" class="inline-flex w-full sm:w-auto" data-confirm-message="Hapus permanen data ini?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="brand-btn-danger kategori-detail-actions__button">Hapus</button>
                </form>
            @endif
        </div>
    </div>
@else
    <div class="mt-6 brand-card brand-card-soft-accent">
        <h3 class="text-lg font-semibold">Detail {{ str($detailLog->nama_tabel)->replace('_', ' ')->title() }}</h3>

        @if ($model)
            <div class="mt-4 grid gap-3 md:grid-cols-2">
                @if ($type === 'barang')
                    <label class="grid gap-1"><span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Kategori</span><input class="brand-input bg-slate-50" readonly value="{{ $model->kategori?->nama_kategori ?? '-' }}"></label>
                    <label class="grid gap-1"><span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Nama Barang</span><input class="brand-input bg-slate-50" readonly value="{{ $model->nama_barang }}"></label>
                    <label class="grid gap-1 md:col-span-2"><span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal</span><input class="brand-input bg-slate-50" readonly value="{{ optional($model->created_at)->timezone(config('app.timezone'))->format('Y-m-d H:i') }}"></label>
                @elseif ($type === 'ruangan')
                    <label class="grid gap-1"><span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Nama Ruangan</span><input class="brand-input bg-slate-50" readonly value="{{ $model->nama_ruangan }}"></label>
                    <label class="grid gap-1"><span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tipe</span><input class="brand-input bg-slate-50" readonly value="{{ $model->tipeLabel() }}"></label>
                    <label class="grid gap-1 md:col-span-2"><span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">PIC Utama</span><input class="brand-input bg-slate-50" readonly value="{{ $model->pic?->username ?? '-' }}"></label>
                @elseif ($type === 'barang_masuk')
                    <label class="grid gap-1"><span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal Masuk</span><input class="brand-input bg-slate-50" readonly value="{{ optional($model->tanggal_masuk)->timezone(config('app.timezone'))->format('Y-m-d H:i') }}"></label>
                    <label class="grid gap-1"><span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Sumber</span><input class="brand-input bg-slate-50" readonly value="{{ $model->sumber }}"></label>
                    <label class="grid gap-1 md:col-span-2"><span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Catatan</span><textarea class="brand-input bg-slate-50 min-h-[90px]" readonly>{{ $model->catatan }}</textarea></label>
                @elseif ($type === 'barang_keluar')
                    <label class="grid gap-1"><span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal Keluar</span><input class="brand-input bg-slate-50" readonly value="{{ optional($model->tanggal_keluar)->timezone(config('app.timezone'))->format('Y-m-d H:i') }}"></label>
                    <label class="grid gap-1"><span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Ruangan</span><input class="brand-input bg-slate-50" readonly value="{{ $model->ruangan?->nama_ruangan ?? '-' }}"></label>
                    <label class="grid gap-1 md:col-span-2"><span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Ulasan</span><textarea class="brand-input bg-slate-50 min-h-[90px]" readonly>{{ $model->ulasan }}</textarea></label>
                @endif
            </div>
        @else
            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                Detail data utama tidak ditemukan, tapi aksi masih tersedia.
            </div>
        @endif

        @if (in_array($type, ['barang_masuk', 'barang_keluar']) && !empty($detailPayload['detail']))
            <div class="mt-4 brand-table-wrap">
                <table class="brand-table">
                    <thead class="brand-thead"><tr><th class="px-4 py-3">No</th><th class="px-4 py-3">Barang</th><th class="px-4 py-3">Baik</th><th class="px-4 py-3">Kurang Baik</th><th class="px-4 py-3">Rusak</th></tr></thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach (($detailPayload['detail'] ?? collect()) as $d)
                            <tr><td class="px-4 py-3">{{ $loop->iteration }}</td><td class="px-4 py-3">{{ $d->barang?->nama_barang ?? '-' }}</td><td class="px-4 py-3">{{ $d->jumlah_baik }}</td><td class="px-4 py-3">{{ $d->jumlah_kurang_baik }}</td><td class="px-4 py-3">{{ $d->jumlah_rusak }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="kategori-detail-actions log-hapus-detail-actions mt-4">
            @if (auth()->user()->hasPermission('log_hapus.manage') && $detailLog->bisa_dipulihkan && $restoreRoute)
                <form method="POST" action="{{ $restoreRoute }}" class="inline-flex w-full sm:w-auto" data-confirm-message="Pulihkan data ini?">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="brand-btn-primary kategori-detail-actions__button">Pulihkan</button>
                </form>
            @endif
            @if (auth()->user()->hasPermission('log_hapus.manage') && $deleteRoute)
                <form method="POST" action="{{ $deleteRoute }}" class="inline-flex w-full sm:w-auto" data-confirm-message="Hapus permanen data ini?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="brand-btn-danger kategori-detail-actions__button">Hapus</button>
                </form>
            @endif
        </div>
    </div>
@endif
