@php
    $isInline = $isInline ?? false;
    $wrapperClass = $wrapperClass ?? 'grid gap-6 xl:grid-cols-3';
    $isManager = auth()->user()->isManager() || auth()->user()->isAdmin();
    $canReview = auth()->user()->hasPermission('pindah_barang.review');
    $canDelete = auth()->user()->hasPermission('pindah_barang.manage');
    $showManagementActions = $showManagementActions ?? true;
    $statusLabel = match ($transaksi->status) {
        'pending' => 'Pending',
        'rejected' => 'Ditolak',
        default => 'Disetujui',
    };
@endphp

<section class="{{ $wrapperClass }}">
    <div class="brand-card {{ $isInline ? 'brand-card-soft-accent xl:col-span-1' : 'xl:col-span-1' }}">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Detail Pindah Barang</h2>
            </div>
            <span class="status-badge status-badge--{{ $transaksi->status }}">{{ $statusLabel }}</span>
        </div>

        <div class="mt-6 grid gap-4">
            <div class="rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200">
                <div class="grid gap-3 text-sm text-slate-600">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Pengaju</p>
                        <p class="mt-1 font-medium text-slate-900">{{ $transaksi->pembuat?->username ?? '-' }}</p>
                    </div>
                    @if ($transaksi->reviewer)
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Ditinjau Oleh</p>
                            <p class="mt-1 font-medium text-slate-900">{{ $transaksi->reviewer->username }}</p>
                        </div>
                    @endif
                    @if ($transaksi->reviewed_at)
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Waktu Tinjau</p>
                            <p class="mt-1 font-medium text-slate-900">{{ $transaksi->reviewed_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
                        </div>
                    @endif
                    @if ($transaksi->alasan_penolakan)
                        <div class="border-l-4 border-red-300 pl-3">
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-red-500">Alasan Penolakan</p>
                            <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $transaksi->alasan_penolakan }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="grid gap-2">
                <label class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal</label>
                <input type="text" class="brand-input w-full bg-slate-50" value="{{ optional($transaksi->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}" readonly>
            </div>

            <div class="grid gap-2">
                <label class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Ruangan Asal</label>
                <input type="text" class="brand-input w-full bg-slate-50" value="{{ $transaksi->asal?->nama_ruangan ?? '-' }}" readonly>
            </div>

            <div class="grid gap-2">
                <label class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Ruangan Tujuan</label>
                <input type="text" class="brand-input w-full bg-slate-50" value="{{ $transaksi->tujuan?->nama_ruangan ?? '-' }}" readonly>
            </div>

            <div class="grid gap-2">
                <label class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Catatan</label>
                <textarea class="min-h-[102px] w-full rounded-lg border border-gray-200 bg-slate-50 px-4 py-3 text-sm text-gray-700" readonly>{{ $transaksi->catatan }}</textarea>
            </div>
        </div>
    </div>

    <div class="brand-card {{ $isInline ? 'brand-card-soft-accent xl:col-span-2' : 'xl:col-span-2' }}">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <h2 class="mt-3 text-lg font-semibold text-slate-900">Daftar Barang</h2>
            </div>
            <div class="flex flex-wrap gap-2">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('pindah-barang.detail.export.docx', $transaksi->id) }}" class="table-action table-action--neutral" title="Export DOCX">DOCX</a>
                @endif
                @if (auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('pindah-barang.detail.export.pdf', $transaksi->id) }}" class="table-action table-action--neutral" title="Export PDF">PDF</a>
                @endif
            </div>
        </div>

        <div class="mt-6 space-y-4">
            @foreach ($transaksi->detail as $item)
                <div class="rounded-2xl border border-dashed border-orange-200 bg-orange-50/40 p-5">
                    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_96px_128px_96px] lg:items-end">
                        <label class="flex flex-col gap-[6px]">
                            <span class="filter-field__label">Barang</span>
                            <input type="text" class="brand-input w-full bg-white" value="{{ $item->barang?->nama_barang ?? '-' }}" readonly>
                        </label>

                        <label class="flex flex-col gap-[6px]">
                            <span class="filter-field__label whitespace-nowrap">Baik</span>
                            <input type="number" class="brand-input w-full bg-white" value="{{ $item->jumlah_baik }}" readonly>
                        </label>

                        <label class="flex flex-col gap-[6px]">
                            <span class="filter-field__label whitespace-nowrap">Kurang Baik</span>
                            <input type="number" class="brand-input w-full bg-white" value="{{ $item->jumlah_kurang_baik }}" readonly>
                        </label>

                        <label class="flex flex-col gap-[6px]">
                            <span class="filter-field__label whitespace-nowrap">Rusak</span>
                            <input type="number" class="brand-input w-full bg-white" value="{{ $item->jumlah_rusak }}" readonly>
                        </label>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4 flex items-center justify-between gap-4 rounded-xl bg-slate-50 px-4 py-3 text-sm">
            <div class="font-semibold text-slate-900">Total item: <span>{{ count($transaksi->detail) }}</span></div>
        </div>
    </div>

    @if ($canDelete && $showManagementActions)
        <div id="pindah-barang-delete-modal" data-delete-modal-id="pindah-barang-delete-modal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
            <div class="absolute inset-0 bg-slate-900/40" data-delete-modal-close></div>
            <div class="relative flex min-h-screen items-center justify-center p-4">
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-slate-200 text-center">
                    <div class="flex justify-center mb-4">
                        <div class="rounded-full bg-red-50 p-3">
                            <svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                            </svg>
                        </div>
                    </div>
                    <h3 class="text-lg font-semibold text-slate-900">Konfirmasi Hapus</h3>
                    <p class="mt-2 text-sm text-slate-600">Pilih apakah barang dikembalikan ke ruangan asal saat transaksi dihapus.</p>

                    <div class="mt-6 grid gap-3">
                        <form method="POST" action="{{ route('pindah-barang.hapus', $transaksi->id) }}">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="restore_stock" value="1">
                            <button type="submit" class="brand-btn-danger w-full justify-center py-3">Hapus & Kembalikan ke Ruangan Asal</button>
                        </form>

                        <form method="POST" action="{{ route('pindah-barang.hapus', $transaksi->id) }}">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="restore_stock" value="0">
                            <button type="submit" class="brand-btn-secondary w-full justify-center py-3 border-red-200 text-red-600 hover:bg-red-50">Hapus Saja (Tidak Dikembalikan)</button>
                        </form>
                    </div>

                    <div class="mt-6 pt-4 border-t border-slate-100">
                        <button type="button" class="text-sm font-medium text-slate-500 hover:text-slate-700" data-delete-modal-close>Batal</button>
                    </div>
                </div>
            </div>
        </div>

    @endif

    @if ($showManagementActions && $canReview && $transaksi->isPending())
        <div class="col-span-full mt-6 brand-card {{ $isInline ? 'brand-card-soft-accent' : '' }}">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Tinjau Permintaan</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <form method="POST" action="{{ route('pindah-barang.setujui', $transaksi->id) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="brand-btn-primary">Setujui</button>
                </form>
            </div>
            <form method="POST" action="{{ route('pindah-barang.tolak', $transaksi->id) }}" class="mt-4 grid gap-3">
                @csrf
                @method('PATCH')
                <label class="grid gap-2">
                    <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Alasan Penolakan</span>
                    <textarea name="alasan_penolakan" class="min-h-[96px] w-full rounded-lg border border-gray-200 bg-slate-50 px-4 py-3 text-sm text-gray-700 placeholder:text-gray-400 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-400" placeholder="Tulis alasan penolakan..." required></textarea>
                </label>
                <button type="submit" class="brand-btn-danger justify-self-start">Tolak</button>
            </form>
        </div>
    @endif

    @if ($canDelete && $showManagementActions)
        <div class="col-span-full mt-6">
            <button type="button" class="brand-btn-danger w-full justify-center" data-delete-modal-open="pindah-barang-delete-modal">
                Hapus Transaksi
            </button>
        </div>
    @endif
</section>
