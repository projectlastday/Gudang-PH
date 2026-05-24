@extends('layouts.app')

@section('content')
    @php($canBulkDeleteBarangMasuk = auth()->user()->hasPermission('barang_masuk.bulk_delete'))
    @php($canReviewBarangMasuk = auth()->user()->hasPermission('barang_masuk.review'))
    @php($canRequestBarangMasuk = auth()->user()->hasPermission('barang_masuk.request'))
    @php($canOpenBarangMasukDetail = auth()->user()->hasPermission('barang_masuk.manage') || $canReviewBarangMasuk || $canRequestBarangMasuk)
    <section class="brand-card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold">Riwayat Barang Masuk</h2>
            </div>
            <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('barang-masuk.export.docx', request()->query()) }}" class="brand-btn-secondary">Export DOCX</a>
                @endif
                @if (auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('barang-masuk.export.pdf', request()->query()) }}" class="brand-btn-secondary">Export PDF</a>
                @endif
                @php($showBarangMasukDetail = filled($detailTransaksi ?? null))
                @php($hasBarangMasukFormErrors = (! $showBarangMasukDetail) && (request()->boolean('open_form') || request()->filled('barang_nama') || $errors->has('tanggal_masuk') || $errors->has('sumber') || $errors->has('dana_keluar') || $errors->has('catatan') || $errors->has('gambar') || $errors->has('gambar.*') || $errors->has('items') || collect($errors->keys())->contains(fn ($key) => str_starts_with($key, 'items.'))))
                @if ($canRequestBarangMasuk || auth()->user()->hasPermission('barang_masuk.manage'))
                    @php($barangMasukActionText = ($canRequestBarangMasuk && !auth()->user()->hasPermission('barang_masuk.manage')) ? 'Ajukan Barang Masuk' : 'Tambah Barang Masuk')
                    @if ($showBarangMasukDetail || ! $hasBarangMasukFormErrors)
                        <a href="{{ route('barang-masuk', array_merge(request()->except(['detail', 'open_form']), ['open_form' => 1])) }}" class="brand-btn-primary">{{ $barangMasukActionText }}</a>
                    @else
                        <button type="button" class="brand-btn-primary" data-toggle-target="#barang-masuk-form-inline" data-toggle-open-text="Tutup Form Barang Masuk" data-toggle-closed-text="{{ $barangMasukActionText }}" aria-expanded="{{ $hasBarangMasukFormErrors ? 'true' : 'false' }}" aria-controls="barang-masuk-form-inline">{{ $barangMasukActionText }}</button>
                    @endif
                @endif
            </div>
        </div>

        @if (session('success'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->has('global'))
            <div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                {{ $errors->first('global') }}
            </div>
        @endif

        @if ($canRequestBarangMasuk && ! $showBarangMasukDetail)
            <div id="barang-masuk-form-inline" class="mt-6 {{ $hasBarangMasukFormErrors ? '' : 'hidden' }}" data-toggle-panel>
                @include('pages.partials.barang-masuk-form', [
                    'isInline' => true,
                    'wrapperClass' => 'grid gap-6 xl:grid-cols-3',
                ])
            </div>
        @endif

        @if ($detailTransaksi && $canOpenBarangMasukDetail)
            <div class="mt-6" id="barang-masuk-detail-inline">
                <div class="mb-3 flex justify-end">
                    <a href="{{ route('barang-masuk', request()->except(['detail', 'open_form'])) }}" class="brand-btn-secondary">Tutup Detail</a>
                </div>
                @include('pages.partials.barang-masuk-edit-form', [
                    'isInline' => true,
                    'wrapperClass' => 'grid gap-6 xl:grid-cols-3',
                ])
            </div>
        @endif

        <form method="GET" action="{{ route('barang-masuk') }}" class="mt-6 filter-panel" data-auto-filter-target="#barang-masuk-table-area">
            <div class="grid grid-cols-1 gap-6">
                <label class="flex flex-col gap-[6px]">
                    <span class="filter-field__label">Cari Sumber</span>
                    <div class="filter-search relative">
                        <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"></circle>
                            <path d="M20 20l-3.5-3.5"></path>
                        </svg>
                        <input id="barang-masuk-sumber-search" type="text" name="sumber" value="{{ request('sumber') }}" data-rich-autocomplete="daftar-rekomendasi-sumber-barang-masuk" autocomplete="off" class="filter-search__input pr-4" placeholder="Cari sumber...">
                    </div>
                </label>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Kategori</span>
                        <div class="filter-search relative">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="barang-masuk-kategori-search" type="text" name="kategori" value="{{ request('kategori') }}" data-rich-autocomplete="daftar-kategori-barang-masuk" autocomplete="off" class="filter-search__input pr-4" placeholder="Cari kategori barang masuk...">
                        </div>
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Cari Barang</span>
                        <div class="filter-search relative">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="barang-masuk-barang-search" type="text" name="barang" value="{{ request('barang') }}" data-rich-autocomplete="daftar-barang-masuk" autocomplete="off" class="filter-search__input pr-4" placeholder="Cari barang masuk...">
                        </div>
                    </label>
                </div>

                <div class="flex flex-col gap-3 w-full">
                    <span class="filter-field__label whitespace-nowrap">Status</span>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 w-full text-sm text-slate-700">
                        <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                            <input type="checkbox" name="status[]" value="pending" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ ($statusDipilih ?? collect())->contains('pending') ? 'checked' : '' }}>
                            <span>Pending</span>
                        </label>
                        <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                            <input type="checkbox" name="status[]" value="approved" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ ($statusDipilih ?? collect())->contains('approved') ? 'checked' : '' }}>
                            <span>Disetujui</span>
                        </label>
                        <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                            <input type="checkbox" name="status[]" value="rejected" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ ($statusDipilih ?? collect())->contains('rejected') ? 'checked' : '' }}>
                            <span>Ditolak</span>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Dana Min</span>
                        <input type="number" name="dana_min" value="{{ request('dana_min') }}" class="brand-input w-full bg-white" min="0" step="1" inputmode="numeric">
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Dana Max</span>
                        <input type="number" name="dana_max" value="{{ request('dana_max') }}" class="brand-input w-full bg-white" min="0" step="1" inputmode="numeric">
                    </label>
                </div>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Mulai</span>
                        <input type="date" name="mulai" value="{{ request('mulai') }}" class="brand-input w-full bg-white">
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Selesai</span>
                        <input type="date" name="selesai" value="{{ request('selesai') }}" class="brand-input w-full bg-white">
                    </label>
                </div>

                <div class="column-visibility-panel">
                    <div class="column-visibility-panel__header">
                        <div>
                            <span class="column-visibility-panel__title">Kolom Tabel</span>
                            <p class="column-visibility-panel__hint">Pilih kolom yang ingin ditampilkan.</p>
                        </div>
                        <div class="column-visibility-panel__actions">
                            <button type="button" class="column-visibility-panel__btn" data-action="reset">Reset Kolom</button>
                        </div>
                    </div>
                    <div class="column-visibility-panel__grid">
                        <label class="column-visibility-option" data-column-index="{{ $canBulkDeleteBarangMasuk ? 1 : 0 }}">
                            <input type="checkbox" data-column-visibility-control="true">
                            <span>No</span>
                        </label>
                        <label class="column-visibility-option" data-column-index="{{ $canBulkDeleteBarangMasuk ? 2 : 1 }}">
                            <input type="checkbox" data-column-visibility-control="true">
                            <span>Tanggal</span>
                        </label>
                        <label class="column-visibility-option" data-column-index="{{ $canBulkDeleteBarangMasuk ? 3 : 2 }}">
                            <input type="checkbox" data-column-visibility-control="true">
                            <span>Sumber</span>
                        </label>
                        <label class="column-visibility-option" data-column-index="{{ $canBulkDeleteBarangMasuk ? 4 : 3 }}">
                            <input type="checkbox" data-column-visibility-control="true">
                            <span>Status</span>
                        </label>
                        <label class="column-visibility-option" data-column-index="{{ $canBulkDeleteBarangMasuk ? 5 : 4 }}">
                            <input type="checkbox" data-column-visibility-control="true">
                            <span>Pengaju</span>
                        </label>
                        <label class="column-visibility-option" data-column-index="{{ $canBulkDeleteBarangMasuk ? 6 : 5 }}">
                            <input type="checkbox" data-column-visibility-control="true">
                            <span>Ditinjau Oleh</span>
                        </label>
                        <label class="column-visibility-option" data-column-index="{{ $canBulkDeleteBarangMasuk ? 7 : 6 }}">
                            <input type="checkbox" data-column-visibility-control="true">
                            <span>Jumlah Barang</span>
                        </label>
                        <label class="column-visibility-option" data-column-index="{{ $canBulkDeleteBarangMasuk ? 8 : 7 }}">
                            <input type="checkbox" data-column-visibility-control="true">
                            <span>Dana</span>
                        </label>
                        @if ($canOpenBarangMasukDetail)
                            <label class="column-visibility-option" data-column-index="{{ $canBulkDeleteBarangMasuk ? 9 : 8 }}">
                                <input type="checkbox" data-column-visibility-control="true">
                                <span>Aksi</span>
                            </label>
                        @endif
                    </div>
                </div>

                <div class="filter-toolbar__footer">
                    <div class="filter-toolbar__sort">
                        <div class="grid gap-1">
                            <span class="filter-field__label">Urutkan</span>
                            <select name="urutan" class="brand-input min-w-[190px] bg-white">
                                <option value="tanggal" {{ request('urutan', 'tanggal') === 'tanggal' ? 'selected' : '' }}>Tanggal</option>
                                <option value="jumlah_barang" {{ request('urutan') === 'jumlah_barang' ? 'selected' : '' }}>Jumlah Barang</option>
                                <option value="nama_sumber" {{ request('urutan') === 'nama_sumber' ? 'selected' : '' }}>Nama Sumber</option>
                            </select>
                        </div>
                        <div class="grid gap-1">
                            <span class="filter-field__label">&nbsp;</span>
                            <div class="flex flex-wrap gap-2">
                                <button type="submit" name="arah" value="asc" class="table-action {{ request('arah', 'desc') === 'asc' ? 'table-action--primary' : 'table-action--neutral' }}">↑ Naik</button>
                                <button type="submit" name="arah" value="desc" class="table-action {{ request('arah', 'desc') === 'desc' ? 'table-action--primary' : 'table-action--neutral' }}">↓ Turun</button>
                            </div>
                        </div>
                    </div>
                    <div class="filter-toolbar__actions w-full">
                        <a href="{{ route('barang-masuk') }}" class="brand-btn-reset w-full">Reset</a>
                    </div>
                </div>
            </div>
        </form>

        <div id="barang-masuk-table-area" class="mt-6">
            <div class="brand-table-wrap">
                <table class="brand-table">
                    <thead class="brand-thead">
                        <tr>
                            @if ($canBulkDeleteBarangMasuk)
                                <th class="hidden" data-bulk-check-cell="barang-masuk"><input type="checkbox" data-bulk-check-all="barang-masuk"></th>
                            @endif
                            <th class="px-4 py-3">No</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Sumber</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Pengaju</th>
                            <th class="px-4 py-3">Ditinjau Oleh</th>
                            <th class="px-4 py-3 whitespace-nowrap">Jumlah Barang</th>
                            <th class="px-4 py-3">Dana</th>
                            @if ($canOpenBarangMasukDetail)
                                <th class="px-4 py-3">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($riwayat as $item)
                            <tr>
                                @if ($canBulkDeleteBarangMasuk)
                                    <td class="hidden" data-bulk-check-cell="barang-masuk"><input type="checkbox" name="ids[]" value="{{ $item->id }}" form="barang-masuk-bulk-delete-form" data-bulk-check-item="barang-masuk"></td>
                                @endif
                                <td class="px-4 py-3 text-slate-500">{{ ($riwayat->firstItem() ?? 1) + $loop->index }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ optional($item->tanggal_masuk)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $item->sumber }}</td>
                                <td class="px-4 py-3"><span class="status-badge status-badge--{{ $item->status === 'approved' ? 'approved' : ($item->status === 'rejected' ? 'rejected' : 'pending') }}">{{ $item->status === 'approved' ? 'Disetujui' : ($item->status === 'rejected' ? 'Ditolak' : 'Pending') }}</span></td>
                                <td class="px-4 py-3">{{ $item->requester?->username ?? '-' }}</td>
                                <td class="px-4 py-3">{{ $item->reviewer?->username ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-500">{{ $item->detail_count }} barang</td>
                                <td class="px-4 py-3">{{ is_null($item->dana_keluar) ? '-' : 'Rp ' . number_format($item->dana_keluar, 0, ',', '.') }}</td>
                                @if ($canOpenBarangMasukDetail)
                                    <td class="px-4 py-3">
                                        <div class="table-actions">
                                            <a href="{{ ($detailId ?? 0) === $item->id ? route('barang-masuk', request()->except(['detail', 'open_form'])) : route('barang-masuk', array_merge(request()->query(), ['detail' => $item->id])) }}" class="table-action table-action--neutral">{{ ($detailId ?? 0) === $item->id ? 'Tutup' : ($item->status === 'pending' ? 'Review' : 'Detail') }}</a>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ ($canOpenBarangMasukDetail ? 9 : 8) + ($canBulkDeleteBarangMasuk ? 1 : 0) }}" class="px-4 py-6 text-center text-slate-500">Belum ada riwayat barang masuk.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($canBulkDeleteBarangMasuk)
                <div data-table-toolbar-extra>
                    <button type="button" class="table-truncate-toolbar__button table-truncate-toolbar__button--danger" data-bulk-toggle="barang-masuk" data-bulk-open-text="Batal Hapus Massal" data-bulk-closed-text="Hapus Massal">Hapus Massal</button>
                </div>
                <form id="barang-masuk-bulk-delete-form" method="POST" action="{{ route('barang-masuk.hapus-massal') }}" data-bulk-delete-confirm="Hapus barang masuk yang dipilih?" class="mt-4 hidden rounded-2xl border border-red-100 bg-red-50 px-4 py-3" data-bulk-delete-panel="barang-masuk">
                    @csrf
                    @method('DELETE')
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="grid gap-2 text-sm text-red-700">
                            <p class="font-medium">Centang barang masuk yang ingin dihapus.</p>
                            <label class="inline-flex items-center gap-2"><input type="radio" name="restore_stock" value="1" checked> Kembalikan stok</label>
                            <label class="inline-flex items-center gap-2"><input type="radio" name="restore_stock" value="0"> Tidak kembalikan stok</label>
                        </div>
                        <button type="submit" class="brand-btn-danger">Hapus Dipilih</button>
                    </div>
                </form>
            @endif

        </div>

        {{-- Datalists moved to the end of the section --}}
        <datalist id="daftar-rekomendasi-sumber-barang-masuk">
            @foreach ($daftarSumber as $sumber)
                <option value="{{ $sumber->nama }}" label="{{ $sumber->nama }} — {{ $sumber->meta }}"></option>
            @endforeach
        </datalist>

        <datalist id="daftar-rekomendasi-barang-masuk">
            @foreach ($daftarBarang as $barang)
                <option value="{{ $barang->nama }}" label="{{ $barang->nama }} — {{ $barang->meta }}"></option>
            @endforeach
        </datalist>

        <datalist id="daftar-kategori-barang-masuk">
            @foreach ($daftarKategori as $kategori)
                <option value="{{ $kategori->nama }}" label="{{ $kategori->nama }} — {{ $kategori->meta }}"></option>
            @endforeach
        </datalist>

        <datalist id="daftar-barang-masuk">
            @foreach ($daftarBarangMasuk as $barang)
                <option value="{{ $barang->nama }}" label="{{ $barang->nama }} — {{ $barang->meta }}"></option>
            @endforeach
        </datalist>
    </section>
@endsection
