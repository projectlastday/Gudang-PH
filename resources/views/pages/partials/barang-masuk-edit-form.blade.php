@php
    $isInline = $isInline ?? false;
    $wrapperClass = $wrapperClass ?? 'grid gap-6 xl:grid-cols-3';
    $canReviewBarangMasuk = auth()->user()->hasPermission('barang_masuk.review');
    $canManageBarangMasuk = auth()->user()->hasPermission('barang_masuk.manage');
@endphp

<section class="{{ $wrapperClass }}">
        <form method="POST" id="barang-masuk-update-form" action="{{ route('barang-masuk.update', $transaksi->id) }}" class="contents" enctype="multipart/form-data" {{ ! $canManageBarangMasuk ? 'data-readonly-form-scope' : '' }}>
            @csrf
            @method('PUT')
            <div class="brand-card {{ $isInline ? 'brand-card-soft-accent xl:col-span-1' : 'xl:col-span-1' }}">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <h2 class="text-lg font-semibold text-slate-900">Edit Barang Masuk</h2>
                    </div>
                    <div class="inline-flex self-start items-center rounded-full px-3 py-1 text-xs font-semibold {{ $transaksi->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($transaksi->status === 'rejected' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700') }}">
                        {{ $transaksi->status === 'approved' ? 'Disetujui' : ($transaksi->status === 'rejected' ? 'Ditolak' : 'Pending') }}
                    </div>
                </div>

                <div class="mt-6 grid gap-4">
                    <div class="grid gap-2">
                        <label class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Pengaju</label>
                        <input type="text" class="brand-input w-full bg-slate-50" value="{{ $transaksi->requester?->username ?? '-' }}" readonly>
                    </div>

                    <div class="grid gap-2">
                        <label for="tanggal_masuk" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal Masuk</label>
                        <input id="tanggal_masuk" name="tanggal_masuk" type="text" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" value="{{ old('tanggal_masuk', optional($transaksi->tanggal_masuk)->timezone(config('app.timezone'))->format('Y-m-d H:i')) }}" placeholder="YYYY-MM-DD HH:MM">
                        @error('tanggal_masuk')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid gap-2">
                        <label for="sumber" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Sumber</label>
                        <div class="relative">
                            <input id="sumber" name="sumber" type="text" class="brand-input w-full bg-slate-50 pr-4 focus:outline-none focus:ring-2" value="{{ old('sumber', $transaksi->sumber) }}" placeholder="Tulis sumber...">
                        </div>
                        @error('sumber')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid gap-2">
                        <label for="dana_keluar" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Dana Keluar</label>
                        <input id="dana_keluar" name="dana_keluar" type="number" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" value="{{ old('dana_keluar', $transaksi->dana_keluar) }}" min="0" step="1" placeholder="Tulis jumlah dana keluar...">
                        @error('dana_keluar')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid gap-2">
                        <label for="catatan" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Catatan</label>
                        <div class="relative">
                            <textarea id="catatan" name="catatan" class="min-h-[102px] w-full rounded-lg border border-gray-200 bg-slate-50 px-4 py-3 pr-4 text-sm text-gray-700 placeholder:text-gray-400 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-400" placeholder="Tulis catatan tambahan...">{{ old('catatan', $transaksi->catatan) }}</textarea>
                        </div>
                        @error('catatan')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                @if ($transaksi->reviewer)
                    <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                        Ditinjau oleh <span class="font-semibold text-slate-900">{{ $transaksi->reviewer->username }}</span>
                        @if ($transaksi->reviewed_at)
                            pada {{ $transaksi->reviewed_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                        @endif
                        @if ($transaksi->alasan_penolakan)
                            <div class="mt-2 text-red-700">Alasan: {{ $transaksi->alasan_penolakan }}</div>
                        @endif
                    </div>
                @endif

                @if ($errors->has('barang_masuk'))
                    <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                        {{ $errors->first('barang_masuk') }}
                    </div>
                @endif

            </div>

            <div class="brand-card {{ $isInline ? 'brand-card-soft-accent xl:col-span-2' : 'xl:col-span-2' }}">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Daftar Barang</h2>
                    </div>
                    @if ($canManageBarangMasuk)
                        <button type="button" class="brand-btn-primary w-full sm:w-auto whitespace-nowrap" data-add-item>+ Tambah Barang</button>
                    @endif
                </div>

                @if ($errors->has('items'))
                    <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                        {{ $errors->first('items') }}
                    </div>
                @endif

                <datalist id="daftar-barang-masuk">
                    @foreach ($barangList as $barang)
                        <option value="{{ $barang->nama_barang }}" label="{{ $barang->nama_barang }} — B:{{ $barang->stok_baik }} · KB:{{ $barang->stok_kurang_baik }} · R:{{ $barang->stok_rusak }}" data-barang-id="{{ $barang->id }}" data-kategori-id="{{ $barang->kategori_id }}" data-kategori-nama="{{ $barang->kategori?->nama_kategori }}"></option>
                    @endforeach
                </datalist>

                <div class="mt-6 space-y-4" data-items-wrapper>
                    @foreach ($items as $index => $item)
                        <div class="rounded-2xl border border-dashed border-orange-200 bg-orange-50/40 p-4 sm:p-5" data-item-row>
                            <div class="flex flex-col gap-4 lg:grid lg:grid-cols-[minmax(0,1fr)_96px_128px_96px_auto] lg:items-end lg:gap-4">
                                <label class="flex flex-col gap-[6px]">
                                    <span class="filter-field__label">Cari Barang</span>
                                    <div class="relative">
                                        <input id="barang-masuk-item-{{ $index }}" name="items[{{ $index }}][barang_nama]" type="text" data-rich-autocomplete="daftar-barang-masuk" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" class="brand-input w-full bg-white pr-4" value="{{ old('items.' . $index . '.barang_nama', $item['barang_nama'] ?? '') }}" placeholder="Ketik nama barang...">
                                    </div>
                                    <input type="hidden" name="items[{{ $index }}][barang_id]" value="{{ $item['barang_id'] ?? '' }}">
                                </label>

                                <div class="grid grid-cols-3 gap-3 lg:contents">
                                    <label class="flex flex-col gap-[6px]">
                                        <span class="filter-field__label whitespace-nowrap">Baik</span>
                                        <input type="number" name="items[{{ $index }}][jumlah_baik]" class="brand-input w-full bg-white" value="{{ $item['jumlah_baik'] ?? 0 }}" min="0">
                                    </label>

                                    <label class="flex flex-col gap-[6px]">
                                        <span class="filter-field__label whitespace-nowrap lg:hidden">Kurang</span>
                                        <span class="filter-field__label hidden lg:inline whitespace-nowrap">Kurang Baik</span>
                                        <input type="number" name="items[{{ $index }}][jumlah_kurang_baik]" class="brand-input w-full bg-white" value="{{ $item['jumlah_kurang_baik'] ?? 0 }}" min="0">
                                    </label>

                                    <label class="flex flex-col gap-[6px]">
                                        <span class="filter-field__label whitespace-nowrap">Rusak</span>
                                        <input type="number" name="items[{{ $index }}][jumlah_rusak]" class="brand-input w-full bg-white" value="{{ $item['jumlah_rusak'] ?? 0 }}" min="0">
                                    </label>
                                </div>

                                @if ($canManageBarangMasuk)
                                    <div class="flex justify-end lg:block">
                                        <button type="button" class="table-action table-action--danger w-full lg:w-auto" data-remove-item>Hapus</button>
                                    </div>
                                @endif

                                @if ($errors->has('items.' . $index . '.barang_nama') || $errors->has('items.' . $index . '.jumlah_baik') || $errors->has('items.' . $index . '.jumlah_kurang_baik') || $errors->has('items.' . $index . '.jumlah_rusak'))
                                    <div class="lg:col-span-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                                        @error('items.' . $index . '.barang_nama')
                                            <p>{{ $message }}</p>
                                        @enderror
                                        @error('items.' . $index . '.jumlah_baik')
                                            <p>{{ $message }}</p>
                                        @enderror
                                        @error('items.' . $index . '.jumlah_kurang_baik')
                                            <p>{{ $message }}</p>
                                        @enderror
                                        @error('items.' . $index . '.jumlah_rusak')
                                            <p>{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4 flex items-center justify-between gap-4 rounded-xl bg-slate-50 px-4 py-3 text-sm">
                    <span class="text-slate-500">Ringkasan item transaksi</span>
                    <div class="font-semibold text-slate-900">Total item: <span data-total-items>{{ count($items) }}</span></div>
                </div>
            </div>

            @php
                $gambarList = collect($transaksi->gambar_paths ?? []);
                if ($gambarList->isEmpty() && $transaksi->gambar_path) {
                    $gambarList->push($transaksi->gambar_path);
                }
                $gambarList = $gambarList->filter()->values();
            @endphp
            <section class="mt-6 brand-card {{ $isInline ? 'brand-card-soft-accent' : '' }} col-span-full w-full min-w-0 col-span-full-desktop">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Gambar Transaksi</h2>
                    </div>
                    @if ($canManageBarangMasuk)
                        <button type="button" class="brand-btn-secondary w-full lg:w-auto whitespace-nowrap" data-image-trigger>
                            {{ $gambarList->isNotEmpty() ? 'Tambah Gambar Lagi' : 'Tambah Gambar' }}
                        </button>
                    @endif
                </div>

                <div class="mt-6">
                    @if ($errors->has('gambar'))
                        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                            {{ $errors->first('gambar') }}
                        </div>
                    @endif
                    @error('gambar.*')
                        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $message }}</div>
                    @enderror

                    <input id="gambar" name="gambar[]" type="file" accept="image/*" multiple class="hidden" data-image-input>
                    <div data-existing-remove-inputs></div>

                    <div data-image-empty class="rounded-2xl border border-dashed border-slate-300 px-6 py-10 text-center text-sm text-slate-500 {{ $gambarList->isNotEmpty() ? 'hidden' : '' }}">
                        Belum ada gambar untuk transaksi ini.
                    </div>

                    <div data-image-preview-grid class="{{ $gambarList->isNotEmpty() ? 'flex' : 'hidden' }} w-full flex-wrap gap-3 items-start">
                        @foreach ($gambarList as $path)
                            <div class="relative" data-image-existing data-image-path="{{ $path }}">
                                <button type="button" class="block w-16 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-50 text-left sm:w-[72px]" data-image-thumb data-image-src="{{ asset($path) }}">
                                    <img src="{{ asset($path) }}" alt="Gambar transaksi {{ $transaksi->sumber }}" class="h-16 w-16 object-cover sm:h-[72px] sm:w-[72px]">
                                </button>
                                @if ($canManageBarangMasuk)
                                    <button type="button" class="absolute -right-2 -top-2 inline-flex h-6 w-6 items-center justify-center rounded-full border border-white bg-red-500 text-xs font-bold text-white shadow" data-image-remove-existing="{{ $path }}" aria-label="Hapus gambar">×</button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            @if ($transaksi->status === 'pending' && $canReviewBarangMasuk)
                <section class="mt-6 brand-card {{ $isInline ? 'brand-card-soft-accent' : '' }} col-span-full w-full min-w-0">
                    <p class="mb-3 text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Tinjau Barang Masuk</p>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" id="submit-approve-btn" class="brand-btn-primary">Setujui</button>
                    </div>
                    <div class="mt-3 grid gap-3">
                        <label class="grid gap-2">
                            <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Alasan Penolakan</span>
                            <textarea name="alasan_penolakan_input" id="alasan_penolakan_input" class="min-h-[96px] w-full rounded-lg border border-gray-200 bg-slate-50 px-4 py-3 text-sm text-gray-700 placeholder:text-gray-400 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-400" placeholder="Tulis alasan penolakan...">{{ old('alasan_penolakan') }}</textarea>
                        </label>
                        @error('alasan_penolakan')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                        <button type="button" id="submit-reject-btn" class="brand-btn-danger justify-self-start">Tolak</button>
                    </div>
                </section>
            @endif

            @if ($canManageBarangMasuk)
                <div class="col-span-full mt-6 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <button type="submit" form="barang-masuk-update-form" class="brand-btn-primary w-full sm:flex-1">Update Transaksi</button>
                    @if (! $isInline)
                        <a href="{{ route('barang-masuk') }}" class="brand-btn-secondary w-full sm:flex-1">Batal</a>
                    @endif
                    <button type="button" class="brand-btn-danger w-full sm:w-auto sm:ml-auto" data-delete-modal-open="barang-masuk-delete-modal">
                        Hapus Transaksi
                    </button>
                </div>
            @endif
        </form>

        <div data-image-lightbox class="fixed inset-0 z-[9999] hidden items-center justify-center bg-slate-950/80 p-4">
            <img data-image-lightbox-preview src="" alt="Preview fullscreen gambar barang masuk" class="max-h-[90vh] max-w-[95vw] rounded-2xl bg-white object-contain shadow-2xl">
        </div>

        {{-- Hidden Approval Forms --}}
        <form id="barang-masuk-approve-form" action="{{ route('barang-masuk.setujui', $transaksi->id) }}" method="POST" class="hidden">
            @csrf
            @method('PATCH')
        </form>

        <form id="barang-masuk-reject-form" action="{{ route('barang-masuk.tolak', $transaksi->id) }}" method="POST" class="hidden">
            @csrf
            @method('PATCH')
            <input type="hidden" name="alasan_penolakan" id="alasan_penolakan_hidden">
        </form>

    </section>

    @if ($canManageBarangMasuk)
    <template id="barang-masuk-item-template">
        <div class="rounded-2xl border border-dashed border-orange-200 bg-orange-50/40 p-4 sm:p-5" data-item-row>
            <div class="flex flex-col gap-4 lg:grid lg:grid-cols-[minmax(0,1fr)_96px_128px_96px_auto] lg:items-end lg:gap-4">
                <label class="flex flex-col gap-[6px]">
                    <span class="filter-field__label">Cari Barang</span>
                    <div class="relative">
                        <input id="__ID__" name="__NAME__[barang_nama]" type="text" data-rich-autocomplete="daftar-barang-masuk" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" class="brand-input w-full bg-white pr-4" value="" placeholder="Ketik nama barang...">
                    </div>
                    <input type="hidden" name="__NAME__[barang_id]" value="">
                </label>

                <div class="grid grid-cols-3 gap-3 lg:contents">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label whitespace-nowrap">Baik</span>
                        <input type="number" name="__NAME__[jumlah_baik]" class="brand-input w-full bg-white" value="0" min="0">
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label whitespace-nowrap lg:hidden">Kurang</span>
                        <span class="filter-field__label hidden lg:inline whitespace-nowrap">Kurang Baik</span>
                        <input type="number" name="__NAME__[jumlah_kurang_baik]" class="brand-input w-full bg-white" value="0" min="0">
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label whitespace-nowrap">Rusak</span>
                        <input type="number" name="__NAME__[jumlah_rusak]" class="brand-input w-full bg-white" value="0" min="0">
                    </label>
                </div>

                <div class="flex justify-end lg:block">
                    <button type="button" class="table-action table-action--danger w-full lg:w-auto" data-remove-item>Hapus</button>
                </div>
            </div>
        </div>
    </template>

    <div id="barang-masuk-delete-modal" data-delete-modal-id="barang-masuk-delete-modal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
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
                @if ($transaksi->isPending() || $transaksi->isRejected())
                    <p class="mt-2 text-sm text-slate-600">Transaksi {{ $transaksi->isPending() ? 'masih pending' : 'ditolak' }} dan belum memengaruhi stok. Yakin ingin menghapus?</p>
                    <div class="mt-6 grid gap-3">
                        <form method="POST" action="{{ route('barang-masuk.hapus', $transaksi->id) }}">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="restore_stock" value="0">
                            <button type="submit" class="brand-btn-danger w-full justify-center py-3">Hapus Transaksi</button>
                        </form>
                    </div>
                @else
                    <p class="mt-2 text-sm text-slate-600">Bagaimana Anda ingin menghapus transaksi ini? Pilih salah satu opsi di bawah.</p>

                    <div class="mt-6 grid gap-3">
                        <form method="POST" action="{{ route('barang-masuk.hapus', $transaksi->id) }}">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="restore_stock" value="1">
                            <button type="submit" class="brand-btn-danger w-full justify-center py-3">Hapus & Kembalikan Stok</button>
                        </form>

                        <form method="POST" action="{{ route('barang-masuk.hapus', $transaksi->id) }}">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="restore_stock" value="0">
                            <button type="submit" class="brand-btn-secondary w-full justify-center py-3 border-red-200 text-red-600 hover:bg-red-50">Hapus Saja (Tanpa Balik Stok)</button>
                        </form>
                    </div>
                @endif

                <div class="mt-6 pt-4 border-t border-slate-100">
                    <button type="button" class="text-sm font-medium text-slate-500 hover:text-slate-700" data-delete-modal-close>Batal</button>
                </div>
            </div>
        </div>
    </div>
    @endif
