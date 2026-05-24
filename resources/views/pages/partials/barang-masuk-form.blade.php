@php
    $isInline = $isInline ?? false;
    $wrapperClass = $wrapperClass ?? 'contents';
@endphp

<section class="{{ $wrapperClass }}">
    <form method="POST" action="{{ route('barang-masuk.simpan') }}" class="contents" enctype="multipart/form-data">
        @csrf
        <div class="brand-card {{ $isInline ? 'brand-card-soft-accent xl:col-span-1' : 'xl:col-span-1' }}">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="mt-3 text-lg font-semibold text-slate-900">Form Barang Masuk</h2>
                </div>
            </div>

            <div class="mt-6 grid gap-4">
                <div class="grid gap-2">
                    <label class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Pengaju</label>
                    <input type="text" class="brand-input w-full bg-slate-50" value="{{ auth()->user()?->username ?? '-' }}" readonly>
                </div>

                <div class="grid gap-2">
                    <label for="tanggal_masuk" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal Masuk</label>
                    <input id="tanggal_masuk" name="tanggal_masuk" type="text" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" value="{{ old('tanggal_masuk', now()->timezone(config('app.timezone'))->format('Y-m-d H:i')) }}" placeholder="YYYY-MM-DD HH:MM">
                    @error('tanggal_masuk')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="grid gap-2" data-barang-masuk-source-mode>
                    <label class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Sumber</label>

                    <label class="inline-flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="sumber_dari_ruangan" value="1" data-source-ruangan-toggle {{ old('sumber_dari_ruangan', $sumberDariRuangan ?? false) ? 'checked' : '' }}>
                        Ambil dari Ruangan
                    </label>

                    <div class="relative" data-source-text-wrapper>
                        <input id="sumber" name="sumber" type="text" class="brand-input w-full bg-slate-50 pr-4 focus:outline-none focus:ring-2" value="{{ old('sumber') }}" placeholder="Tulis Sumber...">
                    </div>

                    <div class="relative hidden" data-source-ruangan-wrapper>
                        <input type="hidden" name="sumber_ruangan_id" data-source-ruangan-hidden value="{{ old('sumber_ruangan_id', $sumberRuanganTerpilih ?? '') }}">
                        <input type="text" name="sumber_ruangan_name_display" data-rich-autocomplete="daftar-ruangan-barang-masuk" data-source-ruangan-display autocomplete="off" class="brand-input w-full bg-slate-50 pr-4 focus:outline-none focus:ring-2" placeholder="Pilih ruangan sumber..." value="{{ old('sumber_ruangan_name_display', $sumberRuanganNamaTerpilih ?? '') }}">
                    </div>

                    @error('sumber')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    @error('sumber_ruangan_id')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="grid gap-2">
                    <label for="dana_keluar" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Dana Keluar <span class="normal-case text-slate-400">(opsional)</span></label>
                    <input id="dana_keluar" name="dana_keluar" type="number" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" value="{{ old('dana_keluar') }}" min="0" step="1" placeholder="Tulis jumlah dana keluar...">
                    @error('dana_keluar')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="grid gap-2">
                    <label for="catatan" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Catatan</label>
                    <div class="relative">
                        <textarea id="catatan" name="catatan" class="min-h-[102px] w-full rounded-lg border border-gray-200 bg-slate-50 px-4 py-3 pr-4 text-sm text-gray-700 placeholder:text-gray-400 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-400" placeholder="Tulis catatan tambahan...">{{ old('catatan') }}</textarea>
                    </div>
                    @error('catatan')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs leading-5 text-amber-800">
                Disimpan sebagai <span class="font-semibold">pending</span> sampai disetujui manager.
            </div>
        </div>

        <div class="brand-card {{ $isInline ? 'brand-card-soft-accent xl:col-span-2' : 'xl:col-span-2' }}">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <h2 class="mt-3 text-lg font-semibold text-slate-900">Tambah Barang</h2>
                </div>
                <button type="button" class="brand-btn-primary w-full lg:w-auto whitespace-nowrap" data-add-item>+ Tambah Barang</button>
            </div>

            @if ($errors->has('items'))
                <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                    {{ $errors->first('items') }}
                </div>
            @endif

            @php($defaultBarangOptions = $barangList->map(fn($barang) => ['id' => $barang->id, 'nama' => $barang->nama_barang, 'meta' => 'B:' . ($barang->stok_baik ?? 0) . ' · KB:' . ($barang->stok_kurang_baik ?? 0) . ' · R:' . ($barang->stok_rusak ?? 0), 'kategori_nama' => $barang->kategori?->nama_kategori, 'kategori_id' => $barang->kategori_id])->values())
            <datalist id="daftar-barang-masuk" data-default-options='@json($defaultBarangOptions, JSON_UNESCAPED_UNICODE)'>
                @foreach ($barangList as $barang)
                    <option value="{{ $barang->nama_barang }}" label="{{ $barang->nama_barang }} — B:{{ $barang->stok_baik }} · KB:{{ $barang->stok_kurang_baik }} · R:{{ $barang->stok_rusak }}" data-barang-id="{{ $barang->id }}" data-kategori-id="{{ $barang->kategori_id }}" data-kategori-nama="{{ $barang->kategori?->nama_kategori }}"></option>
                @endforeach
            </datalist>

            <datalist id="daftar-ruangan-barang-masuk">
                @foreach (($ruanganList ?? collect()) as $ruangan)
                    @php($picUsername = $ruangan->pic?->username)
                    @php($secondaryUsers = $ruangan->guruLinks->reject(fn ($guruLink) => (bool) ($guruLink->pivot->utama ?? false))->pluck('username')->filter()->reject(fn ($username) => $picUsername && $username === $picUsername)->values())
                    <option value="{{ $ruangan->nama_ruangan }}" label="{{ $ruangan->nama_ruangan }} — {{ $picUsername ? 'PIC Utama: ' . $picUsername : 'Belum ada PIC Utama' }}{{ $secondaryUsers->isNotEmpty() ? ' · Secondary: ' . $secondaryUsers->implode(', ') : '' }}" data-id="{{ $ruangan->id }}" data-barang-options="{{ e(json_encode(($ruangan->barang_options ?? collect())->toArray(), JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT)) }}"></option>
                @endforeach
            </datalist>

            <div class="mt-6 space-y-4" data-items-wrapper>
                @foreach ($items as $index => $item)
                    <div class="rounded-2xl border border-dashed border-[#f3e3d4] bg-[#fffdf9] p-4 sm:p-5" data-item-row>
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

                            <div class="flex justify-end lg:block">
                                <button type="button" class="table-action table-action--danger w-full lg:w-auto" data-remove-item>Hapus</button>
                            </div>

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

        <section class="mt-6 brand-card {{ $isInline ? 'brand-card-soft-accent' : '' }} col-span-full w-full min-w-0 col-span-full-desktop">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Gambar Transaksi</h2>
                </div>
                <button type="button" class="brand-btn-secondary w-full lg:w-auto whitespace-nowrap" data-image-trigger>Tambah Gambar</button>
            </div>

            <div class="mt-6">
                @error('gambar')
                    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $message }}</div>
                @enderror
                @error('gambar.*')
                    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $message }}</div>
                @enderror

                <input id="gambar" name="gambar[]" type="file" accept="image/*" multiple class="hidden" data-image-input>

                <div data-image-empty class="rounded-2xl border border-dashed border-slate-300 px-6 py-10 text-center text-sm text-slate-500">
                    Belum ada gambar untuk transaksi ini.
                </div>

                <div data-image-preview-grid class="hidden w-full flex flex-wrap gap-3 items-start"></div>
            </div>
        </section>

        <div data-image-lightbox class="fixed inset-0 z-[9999] hidden items-center justify-center bg-slate-950/80 p-4">
            <img data-image-lightbox-preview src="" alt="Preview fullscreen gambar barang masuk" class="max-h-[90vh] max-w-[95vw] rounded-2xl bg-white object-contain shadow-2xl">
        </div>

        <div class="col-span-full mt-6 flex flex-col gap-3 sm:flex-row sm:items-center">
            <button type="submit" class="brand-btn-primary w-full sm:flex-1">Simpan Transaksi</button>
            @if (! $isInline)
                <a href="{{ route('barang-masuk') }}" class="brand-btn-secondary w-full sm:flex-1">Batal</a>
            @endif
        </div>
    </form>

</section>

<template id="barang-masuk-item-template">
    <div class="rounded-2xl border border-dashed border-[#f3e3d4] bg-[#fffdf9] p-4 sm:p-5" data-item-row>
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
