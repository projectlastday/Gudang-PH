@extends('layouts.app')

@section('content')
    <section class="brand-card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold">Data Barang</h2>
            </div>
            <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center lg:justify-end [&>*:last-child:nth-child(odd)]:col-span-2">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('barang.export.docx', request()->query()) }}" class="brand-btn-secondary">Export DOCX</a>
                @endif
                @if (auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('barang.export.pdf', request()->query()) }}" class="brand-btn-secondary">Export PDF</a>
                @endif
                @php($showBarangDetail = filled($detailBarang ?? null))
                @php($hasBarangFormErrors = (! $showBarangDetail) && (request()->boolean('open_form') || request()->filled('kategori_nama') || $errors->has('kategori_nama') || $errors->has('nama_barang') || $errors->has('tanggal')))
                @if (auth()->user()->hasPermission('barang.manage'))
                    @if ($showBarangDetail || ! $hasBarangFormErrors)
                        <a href="{{ route('barang', array_merge(request()->except(['detail', 'open_form']), ['open_form' => 1])) }}" class="brand-btn-primary">Tambah Barang</a>
                    @else
                        <button type="button" class="brand-btn-primary" data-toggle-target="#barang-form-inline" data-toggle-open-text="Tutup Form Barang" data-toggle-closed-text="Tambah Barang" aria-expanded="{{ $hasBarangFormErrors ? 'true' : 'false' }}" aria-controls="barang-form-inline">Tambah Barang</button>
                    @endif
                @endif
            </div>
        </div>

        @if (session('success'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        @if (auth()->user()->hasPermission('barang.manage') && ! $showBarangDetail)
            <div id="barang-form-inline" class="mt-6 {{ $hasBarangFormErrors ? '' : 'hidden' }}" data-toggle-panel>
                @include('pages.partials.barang-form', [
                    'wrapperClass' => 'w-full max-w-none brand-card-soft-accent',
                    'isInline' => true,
                ])
            </div>
        @endif

        @if ($detailBarang && auth()->user()->hasPermission('barang.manage'))
            <div class="mt-6" id="barang-detail-inline">
                <div class="mb-3 flex justify-end">
                    <a href="{{ route('barang', request()->except(['detail', 'open_form'])) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Tutup Detail</a>
                </div>
                @include('pages.partials.barang-detail-content', [
                    'barang' => $detailBarang,
                    'daftarKategori' => $daftarKategori,
                    'isInline' => true,
                    'wrapperClass' => 'w-full max-w-none brand-card-soft-accent',
                ])
            </div>
        @endif

        <form method="GET" action="{{ route('barang') }}" class="mt-6 filter-panel" data-auto-filter-target="#barang-table-area">
            <div class="grid grid-cols-1 gap-4">
                <div class="grid grid-cols-1 gap-4">
                    <div class="flex flex-col gap-[6px]" data-ruangan-filter-multi>
                        <span class="filter-field__label">Cari Kategori</span>
                        <div class="filter-search relative">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input type="text" class="filter-search__input pr-4" placeholder="Pilih satu atau lebih kategori..." data-ruangan-filter-search data-local-filter-only autocomplete="off">
                        </div>
                        <div class="secondary-room-picker">
                            @foreach ($daftarKategori as $kategori)
                                @php($kategoriChecked = in_array((string) $kategori->id, array_map('strval', (array) request()->input('kategori_ids', [])), true))
                                <label class="secondary-room-option">
                                    <input type="checkbox" name="kategori_ids[]" value="{{ $kategori->id }}" data-ruangan-filter-option {{ $kategoriChecked ? 'checked' : '' }}>
                                    <span class="secondary-room-option__body">
                                        <span class="secondary-room-option__check">✓</span>
                                        <span class="secondary-room-option__text">
                                            <span class="secondary-room-option__name" data-ruangan-filter-name>{{ $kategori->nama_kategori }}</span>
                                            <span class="secondary-room-option__meta">{{ $kategori->barang_count }} barang</span>
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Cari barang</span>
                        <div class="filter-search relative">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="barang-search-input" type="text" name="cari" value="{{ request('cari') }}" data-rich-autocomplete="daftar-rekomendasi-barang" class="filter-search__input pr-4" placeholder="Cari barang..." autocomplete="off">
                        </div>
                    </label>
                </div>

                @php($defaultBarangOptions = collect($daftarBarang)->map(fn($barang) => ['id' => $barang->id, 'nama' => $barang->nama_barang, 'meta' => 'B:' . ($barang->stok_baik ?? 0) . ' · KB:' . ($barang->stok_kurang_baik ?? 0) . ' · R:' . ($barang->stok_rusak ?? 0), 'kategori_nama' => $barang->kategori?->nama_kategori, 'kategori_id' => $barang->kategori_id])->values())
                <datalist id="daftar-rekomendasi-barang" data-default-options='@json($defaultBarangOptions, JSON_UNESCAPED_UNICODE)'>
                    @foreach ($daftarBarang as $barang)
                        <option value="{{ $barang->nama_barang }}" label="{{ $barang->nama_barang }} — B:{{ $barang->stok_baik }} · KB:{{ $barang->stok_kurang_baik }} · R:{{ $barang->stok_rusak }}" data-barang-id="{{ $barang->id }}" data-kategori-id="{{ $barang->kategori_id ?? '' }}" data-kategori-nama="{{ $barang->kategori?->nama_kategori ?? '' }}"></option>
                    @endforeach
                </datalist>


                <div class="grid grid-cols-1 gap-4 md:grid-cols-3 xl:grid-cols-12">
                    <label class="flex flex-col gap-[6px] xl:col-span-4">
                        <span class="filter-field__label">Tipe Stok</span>
                        <select name="stok_tipe" class="brand-input w-full bg-white">
                            <option value="stok_total" {{ request('stok_tipe', 'stok_total') === 'stok_total' ? 'selected' : '' }}>Total Stok</option>
                            <option value="stok_baik" {{ request('stok_tipe') === 'stok_baik' ? 'selected' : '' }}>Stok Baik</option>
                            <option value="stok_kurang_baik" {{ request('stok_tipe') === 'stok_kurang_baik' ? 'selected' : '' }}>Stok Kurang Baik</option>
                            <option value="stok_rusak" {{ request('stok_tipe') === 'stok_rusak' ? 'selected' : '' }}>Stok Rusak</option>
                        </select>
                    </label>

                    <label class="flex flex-col gap-[6px] xl:col-span-4">
                        <span class="filter-field__label">Stok Min</span>
                        <input type="number" name="stok_min" value="{{ request('stok_min') }}" class="filter-number" min="0" step="1" inputmode="numeric">
                    </label>

                    <label class="flex flex-col gap-[6px] xl:col-span-4">
                        <span class="filter-field__label">Stok Max</span>
                        <input type="number" name="stok_max" value="{{ request('stok_max') }}" class="filter-number" min="0" step="1" inputmode="numeric">
                    </label>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-12">
                    <label class="flex flex-col gap-[6px] xl:col-span-6">
                        <span class="filter-field__label">Mulai</span>
                        <input type="date" name="mulai" value="{{ request('mulai') }}" class="brand-input w-full bg-white">
                    </label>

                    <label class="flex flex-col gap-[6px] xl:col-span-6">
                        <span class="filter-field__label">Selesai</span>
                        <input type="date" name="selesai" value="{{ request('selesai') }}" class="brand-input w-full bg-white">
                    </label>
                </div>

                <div class="filter-toolbar__footer">
                    <div class="filter-toolbar__sort">
                        <div class="grid gap-1">
                            <span class="filter-field__label">Urutkan</span>
                            <select name="stok_jenis" class="brand-input min-w-[190px] bg-white">
                                <option value="tanggal" {{ in_array(request('stok_jenis', 'tanggal'), ['tanggal', 'semua'], true) ? 'selected' : '' }}>Tanggal</option>
                                <option value="nama_barang" {{ request('stok_jenis') === 'nama_barang' ? 'selected' : '' }}>Nama Barang</option>
                                <option value="stok_baik" {{ request('stok_jenis') === 'stok_baik' ? 'selected' : '' }}>Stok Baik</option>
                                <option value="stok_kurang_baik" {{ request('stok_jenis') === 'stok_kurang_baik' ? 'selected' : '' }}>Stok Kurang Baik</option>
                                <option value="stok_rusak" {{ request('stok_jenis') === 'stok_rusak' ? 'selected' : '' }}>Stok Rusak</option>
                            </select>
                        </div>
                        <div class="grid gap-1">
                            <span class="filter-field__label">&nbsp</span>
                            <div class="flex flex-wrap gap-2">
                                <button type="submit" name="arah" value="asc" class="table-action {{ request('arah', 'desc') === 'asc' ? 'table-action--primary' : 'table-action--neutral' }}">↑ Naik</button>
                                <button type="submit" name="arah" value="desc" class="table-action {{ request('arah', 'desc') === 'desc' ? 'table-action--primary' : 'table-action--neutral' }}">↓ Turun</button>
                            </div>
                        </div>
                    </div>
                    <div class="filter-toolbar__actions">
                        <a href="{{ route('barang') }}" class="brand-btn-reset">Reset</a>
                    </div>
                </div>
            </div>
        </form>

        <div id="barang-table-area" class="mt-6">
            <div class="brand-table-wrap">
            <table class="brand-table">
                <thead class="brand-thead">
                    <tr>
                        @if (auth()->user()->hasPermission('barang.bulk_delete'))
                            <th class="hidden px-4 py-3" data-bulk-check-cell="barang"><input type="checkbox" data-bulk-check-all="barang"></th>
                        @endif
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Barang</th>
                        <th class="px-4 py-3">Baik</th>
                        <th class="px-4 py-3">Kurang Baik</th>
                        <th class="px-4 py-3">Rusak</th>
                        @if (auth()->user()->hasPermission('barang.manage'))
                            <th class="px-4 py-3">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($data as $item)
                        <tr>
                            @if (auth()->user()->hasPermission('barang.bulk_delete'))
                                <td class="hidden px-4 py-3" data-bulk-check-cell="barang"><input type="checkbox" name="ids[]" value="{{ $item->id }}" form="barang-bulk-delete-form" data-bulk-check-item="barang"></td>
                            @endif
                            <td class="px-4 py-3 text-slate-500">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ optional($item->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3">{{ $item->kategori?->nama_kategori ?? '-' }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $item->nama_barang }}</td>
                            <td class="px-4 py-3">{{ $item->stok_baik }}</td>
                            <td class="px-4 py-3">{{ $item->stok_kurang_baik }}</td>
                            <td class="px-4 py-3">{{ $item->stok_rusak }}</td>
                            @if (auth()->user()->hasPermission('barang.manage'))
                                <td class="px-4 py-3">
                                    <div class="table-actions">
                                        <a href="{{ ($detailId ?? 0) === $item->id ? route('barang', request()->except(['detail', 'open_form'])) : route('barang', array_merge(request()->query(), ['detail' => $item->id])) }}" class="table-action table-action--neutral">{{ ($detailId ?? 0) === $item->id ? 'Tutup' : 'Detail' }}</a>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->hasPermission('barang.bulk_delete') ? 9 : 7 }}" class="px-4 py-6 text-center text-slate-500">Belum ada barang aktif.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
            <div class="table-truncate-toolbar" data-table-truncate-toolbar="true">
                <div class="table-truncate-toolbar__field">
                    <span class="table-truncate-toolbar__hint">Baris 0 = semua data</span>
                    <button type="button" class="table-truncate-toolbar__button" data-page-prev>Sebelumnya</button>
                    <input type="number" min="0" step="1" inputmode="numeric" class="table-truncate-toolbar__input" value="0" aria-label="Jumlah baris, isi 0 untuk semua data">
                    <span class="table-truncate-toolbar__page" data-page-label>1 / 1</span>
                    <button type="button" class="table-truncate-toolbar__button" data-page-next>Berikutnya</button>
                </div>
            </div>
            @if (auth()->user()->hasPermission('barang.bulk_delete'))
                <div data-table-toolbar-extra>
                    <button type="button" class="table-truncate-toolbar__button table-truncate-toolbar__button--danger" data-bulk-toggle="barang" data-bulk-open-text="Batal Hapus Massal" data-bulk-closed-text="Hapus Massal">Hapus Massal</button>
                </div>
                <form id="barang-bulk-delete-form" method="POST" action="{{ route('barang.hapus-massal') }}" data-confirm-message="Hapus semua barang yang dipilih?" class="mt-4 hidden rounded-2xl border border-red-100 bg-red-50 px-4 py-3" data-bulk-delete-panel="barang">
                    @csrf
                    @method('DELETE')
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="text-sm font-medium text-red-700">Centang barang yang ingin dihapus, lalu klik hapus.</p>
                        <button type="submit" class="brand-btn-danger">Hapus Dipilih</button>
                    </div>
                </form>
            @endif
        </div>
    </section>

@endsection
