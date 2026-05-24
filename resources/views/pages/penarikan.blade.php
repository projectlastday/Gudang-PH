@extends('layouts.app')

@php
    $canManagePenarikan = auth()->user()->hasPermission('barang_keluar.manage');
    $barangKeluarActionText = $canManagePenarikan ? 'Tambah Barang Keluar' : 'Ajukan Barang Keluar';
    $canRequestPenarikan = auth()->user()->hasPermission('barang_keluar.request');
    $canBulkDeletePenarikan = auth()->user()->hasPermission('barang_keluar.bulk_delete');
    $canReviewPenarikan = auth()->user()->hasPermission('barang_keluar.review');
    $isManager = auth()->user()->isManager() || auth()->user()->isAdmin() || auth()->user()->hasPermission('barang_keluar.view');
    $showPenarikanDetail = filled($detailTransaksi ?? null);
    $hasPenarikanFormErrors = (! $showPenarikanDetail) && (
        request()->boolean('open_form')
        || $errors->has('tanggal_keluar')
        || $errors->has('ulasan')
        || $errors->has('ruangan_id')
        || $errors->has('items')
        || $errors->has('global')
        || collect($errors->keys())->contains(fn ($key) => str_starts_with($key, 'items.'))
    );
    $sortBarangKeluar = in_array(request('urutan', request('urut', 'tanggal')), ['tanggal', 'jumlah_barang', 'nama_ruangan'], true) ? request('urutan', request('urut', 'tanggal')) : 'tanggal';
@endphp

@section('content')
    <section class="brand-card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold">Riwayat Barang Keluar</h2>
            </div>
            <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('barang-keluar.export.docx', request()->query()) }}" class="brand-btn-secondary">Export DOCX</a>
                @endif
                @if (auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('barang-keluar.export.pdf', request()->query()) }}" class="brand-btn-secondary">Export PDF</a>
                @endif
                @if ($canManagePenarikan || $canRequestPenarikan)
                    @if ($showPenarikanDetail || ! $hasPenarikanFormErrors)
                        <a href="{{ route('barang-keluar', array_merge(request()->except(['detail', 'open_form']), ['open_form' => 1])) }}" class="brand-btn-primary">{{ $barangKeluarActionText }}</a>
                    @else
                        <button type="button" class="brand-btn-primary" data-toggle-target="#penarikan-form-inline" data-toggle-open-text="Tutup Form Barang Keluar" data-toggle-closed-text="{{ $barangKeluarActionText }}" aria-expanded="{{ $hasPenarikanFormErrors ? 'true' : 'false' }}" aria-controls="penarikan-form-inline">{{ $barangKeluarActionText }}</button>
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

        @if (($canManagePenarikan || $canRequestPenarikan) && ! $showPenarikanDetail)
            <div id="penarikan-form-inline" class="mt-6 {{ $hasPenarikanFormErrors ? '' : 'hidden' }}" data-toggle-panel>
                @if ($hasPenarikanFormErrors)
                    @include('pages.partials.penarikan-form', [
                        'isInline' => true,
                        'showCancelLink' => false,
                        'wrapperClass' => 'grid gap-6 xl:grid-cols-3',
                    ])
                @endif
            </div>
        @endif

        @if ($detailTransaksi)
            <div class="mt-6" id="barang-keluar-detail-inline">
                <div class="mb-3 flex justify-end">
                    <a href="{{ route('barang-keluar', request()->except(['detail', 'open_form'])) }}" class="brand-btn-secondary">Tutup Detail</a>
                </div>
                @include('pages.partials.penarikan-detail-form', [
                    'isInline' => true,
                    'wrapperClass' => 'grid gap-6 xl:grid-cols-3',
                ])
            </div>
        @endif

        <form method="GET" action="{{ route('barang-keluar') }}" class="mt-6 filter-panel" data-auto-filter-target="#barang-keluar-table-area" data-ajax-filter="barang-keluar">
            <div class="grid grid-cols-1 gap-6">
                <div class="flex flex-col gap-2 md:col-span-full" data-ruangan-filter-multi>
                    <span class="filter-field__label whitespace-nowrap">Ruangan</span>
                    <div class="filter-search relative">
                        <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"></circle>
                            <path d="M20 20l-3.5-3.5"></path>
                        </svg>
                        <input type="text" class="filter-search__input pr-4" placeholder="Pilih satu atau lebih ruangan..." data-ruangan-filter-search data-local-filter-only autocomplete="off" oninput="const q=this.value.toLowerCase().trim(); this.closest('[data-ruangan-filter-multi]')?.querySelectorAll('.secondary-room-option').forEach((el)=>{ const n=(el.querySelector('[data-ruangan-filter-name]')?.textContent||'').toLowerCase(); el.style.display=(!q||n.includes(q)) ? '' : 'none'; });">
                    </div>
                    <div class="secondary-room-picker">
                        @foreach (($ruanganList ?? collect()) as $ruangan)
                            @php($ruanganChecked = in_array((string) $ruangan->id, array_map('strval', (array) request()->input('ruangan_ids', [])), true))
                            <label class="secondary-room-option">
                                <input type="checkbox" name="ruangan_ids[]" value="{{ $ruangan->id }}" data-ruangan-filter-option {{ $ruanganChecked ? 'checked' : '' }}>
                                <span class="secondary-room-option__body">
                                    <span class="secondary-room-option__check">✓</span>
                                    <span class="secondary-room-option__text">
                                        <span class="secondary-room-option__name" data-ruangan-filter-name>{{ $ruangan->nama_ruangan }}</span>
                                        <span class="secondary-room-option__meta">Ruangan</span>
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex flex-col gap-3 w-full md:col-span-full">
                    <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full text-sm text-slate-700 shadow-sm">
                        <input type="checkbox" name="tanpa_ruangan" value="1" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ request('tanpa_ruangan') ? 'checked' : '' }}>
                        <span>Hanya transaksi tanpa ruangan</span>
                    </label>
                </div>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-2">
                        <span class="filter-field__label whitespace-nowrap">Kategori</span>
                        <div class="filter-search relative">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="barang-keluar-kategori-search" type="text" name="kategori" value="{{ request('kategori') }}" data-rich-autocomplete="daftar-kategori-barang-keluar" autocomplete="off" class="filter-search__input pr-4" placeholder="Cari kategori...">
                        </div>
                    </label>

                    <label class="flex flex-col gap-2">
                        <span class="filter-field__label">Cari Barang</span>
                        <div class="filter-search relative">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="barang-keluar-search" type="text" name="cari" value="{{ request('cari') }}" data-rich-autocomplete="daftar-rekomendasi-barang-keluar" autocomplete="off" class="filter-search__input pr-4" placeholder="Cari barang...">
                        </div>
                    </label>
                </div>

                @if ($isManager)
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <label class="flex flex-col gap-2">
                            <span class="filter-field__label whitespace-nowrap">Nama Pengaju</span>
                            <div class="filter-search relative">
                                <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7"></circle>
                                    <path d="M20 20l-3.5-3.5"></path>
                                </svg>
                                <input id="barang-keluar-guru-search" type="text" name="guru" value="{{ request('guru') }}" data-rich-autocomplete="daftar-guru-barang-keluar" autocomplete="off" class="filter-search__input pr-4" placeholder="Ketik username pengaju...">
                            </div>
                        </label>

                        <label class="flex flex-col gap-2">
                            <span class="filter-field__label whitespace-nowrap">Ditinjau Oleh</span>
                            <div class="filter-search relative">
                                <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7"></circle>
                                    <path d="M20 20l-3.5-3.5"></path>
                                </svg>
                                <input id="barang-keluar-reviewer-search" type="text" name="ditinjau" value="{{ request('ditinjau') }}" data-rich-autocomplete="daftar-reviewer-barang-keluar" autocomplete="off" class="filter-search__input pr-4" placeholder="Ketik username peninjau...">
                            </div>
                        </label>
                    </div>
                @endif

                <label class="flex flex-col gap-2">
                    <span class="filter-field__label whitespace-nowrap">Ulasan</span>
                    <div class="filter-search relative">
                        <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"></circle>
                            <path d="M20 20l-3.5-3.5"></path>
                        </svg>
                        <input id="barang-keluar-ulasan-search" type="text" name="ulasan" value="{{ request('ulasan') }}" class="filter-search__input pr-4" placeholder="Ketik ulasan barang keluar...">
                    </div>
                </label>

                <div class="flex flex-col gap-3 w-full">
                    <span class="filter-field__label whitespace-nowrap">Status</span>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 w-full text-sm text-slate-700">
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
                        <span class="filter-field__label">Mulai</span>
                        <input type="date" name="mulai" value="{{ request('mulai') }}" class="brand-input w-full bg-white">
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Selesai</span>
                        <input type="date" name="selesai" value="{{ request('selesai') }}" class="brand-input w-full bg-white">
                    </label>
                </div>

                <div class="filter-toolbar__footer">
                    <div class="filter-toolbar__sort">
                        <div class="grid gap-1">
                            <span class="filter-field__label">Urutkan</span>
                            <select name="urutan" class="brand-input min-w-[190px] bg-white">
                                <option value="tanggal" {{ $sortBarangKeluar === 'tanggal' ? 'selected' : '' }}>Tanggal</option>
                                <option value="jumlah_barang" {{ $sortBarangKeluar === 'jumlah_barang' ? 'selected' : '' }}>Jumlah Barang</option>
                                <option value="nama_ruangan" {{ $sortBarangKeluar === 'nama_ruangan' ? 'selected' : '' }}>Nama Ruangan</option>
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
                    <div class="filter-toolbar__actions w-full">
                        <a href="{{ route('barang-keluar') }}" class="brand-btn-reset w-full">Reset</a>
                    </div>
                </div>
            </div>
        </form>

        <div id="barang-keluar-table-area" class="mt-6">
            <div class="brand-table-wrap">
                <table class="brand-table">
                    <thead class="brand-thead">
                        <tr>
                            @if ($canBulkDeletePenarikan)
                                <th class="hidden" data-bulk-check-cell="barang-keluar"><input type="checkbox" data-bulk-check-all="barang-keluar"></th>
                            @endif
                            <th class="px-4 py-3">No</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Pengaju</th>
                            <th class="px-4 py-3">Ditinjau Oleh</th>
                            <th class="px-4 py-3">Ruangan</th>
                            <th class="px-4 py-3">Ulasan</th>
                            <th class="px-4 py-3">Jumlah Barang</th>
                            <th class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($riwayat as $item)
                            <tr>
                                @if ($canBulkDeletePenarikan)
                                    <td class="hidden" data-bulk-check-cell="barang-keluar"><input type="checkbox" name="ids[]" value="{{ $item->id }}" form="barang-keluar-bulk-delete-form" data-bulk-check-item="barang-keluar"></td>
                                @endif
                                <td class="px-4 py-3 text-slate-500">{{ ($riwayat->firstItem() ?? 1) + $loop->index }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ optional($item->tanggal_keluar)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3"><span class="status-badge status-badge--{{ $item->status ?? 'approved' }}">{{ match($item->status) { 'pending' => 'Pending', 'rejected' => 'Ditolak', default => 'Disetujui' } }}</span></td>
                                <td class="px-4 py-3">{{ $item->requester?->username ?? '-' }}</td>
                                <td class="px-4 py-3">{{ $item->reviewer?->username ?? '-' }}</td>
                                <td class="px-4 py-3">{{ $item->ruangan?->nama_ruangan ?? '-' }}</td>
                                <td class="px-4 py-3">{{ $item->ulasan }}</td>
                                <td class="px-4 py-3">{{ $item->detail_count }} barang</td>
                                <td class="px-4 py-3">
                                    <div class="table-actions">
                                        <a href="{{ ($detailId ?? 0) === $item->id ? route('barang-keluar', request()->except(['detail', 'open_form'])) : route('barang-keluar', array_merge(request()->except(['detail', 'open_form']), ['detail' => $item->id])) }}" class="table-action table-action--neutral">{{ ($detailId ?? 0) === $item->id ? 'Tutup' : ($canReviewPenarikan && $item->status === 'pending' ? 'Review' : 'Detail') }}</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 9 + ($canBulkDeletePenarikan ? 1 : 0) }}" class="px-4 py-6 text-center text-slate-500">Belum ada riwayat barang keluar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($canBulkDeletePenarikan)
                <div data-table-toolbar-extra>
                    <button type="button" class="table-truncate-toolbar__button table-truncate-toolbar__button--danger" data-bulk-toggle="barang-keluar" data-bulk-open-text="Batal Hapus Massal" data-bulk-closed-text="Hapus Massal">Hapus Massal</button>
                </div>
            @endif

        </div>
        @if ($canBulkDeletePenarikan)
            <form id="barang-keluar-bulk-delete-form" method="POST" action="{{ route('barang-keluar.hapus-massal') }}" data-confirm-message="Hapus barang keluar yang dipilih?" class="mt-4 hidden rounded-2xl border border-red-100 bg-red-50 px-4 py-3" data-bulk-delete-panel="barang-keluar">
                @csrf
                @method('DELETE')
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="grid gap-2 text-sm text-red-700">
                        <p class="font-medium">Centang barang keluar yang ingin dihapus.</p>
                        <label class="inline-flex items-center gap-2"><input type="radio" name="restore_stock" value="1" checked> Kembalikan stok</label>
                        <label class="inline-flex items-center gap-2"><input type="radio" name="restore_stock" value="0"> Tidak kembalikan stok</label>
                    </div>
                    <button type="submit" class="brand-btn-danger">Hapus Dipilih</button>
                </div>
            </form>
        @endif

        {{-- Datalists moved to the end of the section --}}
        @if ($isManager)
            <datalist id="daftar-guru-barang-keluar">
                @foreach ($guruList as $guru)
                    <option value="{{ $guru->username }}" label="{{ $guru->username }} — {{ $guru->meta }}"></option>
                @endforeach
            </datalist>

            <datalist id="daftar-reviewer-barang-keluar">
                @foreach ($reviewerList as $reviewer)
                    <option value="{{ $reviewer->username }}" label="{{ $reviewer->username }} — {{ $reviewer->meta }}"></option>
                @endforeach
            </datalist>
        @endif

        @php($defaultBarangOptions = $daftarBarang->map(fn($barang) => ['id' => $barang->id ?? '', 'nama' => $barang->nama, 'meta' => $barang->meta, 'kategori_nama' => $barang->kategori_nama ?? null, 'kategori_id' => $barang->kategori_id ?? null])->values())
        <datalist id="daftar-rekomendasi-barang-keluar" data-default-options='@json($defaultBarangOptions, JSON_UNESCAPED_UNICODE)'>
            @foreach ($daftarBarang as $barang)
                <option value="{{ $barang->nama }}" label="{{ $barang->nama }} — {{ $barang->meta }}" data-barang-id="{{ $barang->id ?? '' }}" data-kategori-id="{{ $barang->kategori_id ?? '' }}" data-kategori-nama="{{ $barang->kategori_nama ?? '' }}"></option>
            @endforeach
        </datalist>

        <datalist id="daftar-kategori-barang-keluar">
            @foreach ($daftarKategori as $kategori)
                <option value="{{ $kategori->nama }}" label="{{ $kategori->nama }} — {{ $kategori->meta }}"></option>
            @endforeach
        </datalist>

        <datalist id="daftar-ruangan-barang-keluar">
            @foreach (($daftarRuangan ?? collect()) as $ruangan)
                <option value="{{ $ruangan->nama }}" label="{{ $ruangan->nama }} — {{ $ruangan->meta }}"></option>
            @endforeach
        </datalist>
    </section>
@endsection
