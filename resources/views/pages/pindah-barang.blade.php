@extends('layouts.app')

@section('content')
    @php
        $user = auth()->user();
        $canManage = $user->hasPermission('pindah_barang.manage');
        $isManager = $user->isManager() || $user->isAdmin() || $canManage;
        $pindahBarangActionText = $canManage ? 'Tambah Pindah Barang' : 'Ajukan Pindah Barang';
        $canRequest = $user->hasPermission('pindah_barang.request');
        $canBulkDelete = $user->hasPermission('pindah_barang.bulk_delete');
        $canReview = $user->hasPermission('pindah_barang.review');
        $isEditing = filled($editTransaksi ?? null);
        $hasFormErrors = $isEditing || request()->boolean('open_form') || $errors->has('ruangan_asal_id') || $errors->has('ruangan_tujuan_id') || $errors->has('items') || collect($errors->keys())->contains(fn ($key) => str_starts_with($key, 'items.'));
        $showDetail = filled($detailTransaksi ?? null);
        $hasAccessibleRuanganPindah = true;
        $hasEnoughRuanganPindah = true;
    @endphp

    <section class="brand-card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div><h2 class="text-lg font-semibold">Pindah Barang</h2></div>
            <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('pindah-barang.export.docx', request()->all()) }}" class="brand-btn-secondary">Export DOCX</a>
                @endif
                @if (auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('pindah-barang.export.pdf', request()->all()) }}" class="brand-btn-secondary">Export PDF</a>
                @endif
                @if ($canRequest)
                    @if ($showDetail)
                         <a href="{{ route('pindah-barang', array_merge(request()->except(['detail', 'open_form']), ['open_form' => 1])) }}" class="brand-btn-primary">{{ $pindahBarangActionText }}</a>
                    @else
                        <button type="button" class="brand-btn-primary" data-toggle-target="#pindah-barang-form-inline" data-toggle-open-text="Tutup Form Pindah" data-toggle-closed-text="{{ $pindahBarangActionText }}" aria-expanded="{{ $hasFormErrors ? 'true' : 'false' }}" aria-controls="pindah-barang-form-inline">
                            {{ $hasFormErrors ? 'Tutup Form Pindah' : $pindahBarangActionText }}
                        </button>
                    @endif
                @endif
            </div>
        </div>

        @if (session('success'))<div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ session('error') }}</div>@endif

        @if (($canRequest && ! $showDetail) || ($canManage && $isEditing))
            <div id="pindah-barang-form-inline" class="mt-6 {{ $hasFormErrors ? '' : 'hidden' }}" data-toggle-panel>
                <section class="grid gap-6 xl:grid-cols-3">
                    <form action="{{ $isEditing ? route('pindah-barang.update', $editTransaksi->id) : route('pindah-barang.simpan') }}" method="POST" class="contents" data-pindah-barang-form>
                        @csrf
                        @if ($isEditing)
                            @method('PATCH')
                        @endif
                        <div class="brand-card brand-card-soft-accent xl:col-span-1">
                            <h2 class="mt-3 text-lg font-semibold text-slate-900">{{ $isManager ? 'Form Pindah Barang' : 'Form Pengajuan Pindah' }}</h2>
                            <div class="mt-6 grid gap-4">
                                <label class="grid gap-2">
                                    <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Ruangan Asal</span>
                                    <div class="relative">
                                        <input type="text" data-rich-autocomplete="daftar-ruangan-pindah-barang-form" data-pindah-ruangan-display="asal" autocomplete="off" class="brand-input w-full bg-slate-50" placeholder="Pilih ruangan asal..." value="{{ old('ruangan_asal_nama', optional($ruanganList->firstWhere('id', (int) ($formRuanganAsalId ?? old('ruangan_asal_id'))))->nama_ruangan) }}">
                                    </div>
                                    <input type="hidden" name="ruangan_asal_id" data-pindah-ruangan-hidden="asal" value="{{ $formRuanganAsalId ?? old('ruangan_asal_id') }}">
                                    @error('ruangan_asal_id')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                                </label>
                                <label class="grid gap-2">
                                    <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Ruangan Tujuan</span>
                                    <div class="relative">
                                        <input type="text" data-rich-autocomplete="daftar-ruangan-pindah-barang-form" data-pindah-ruangan-display="tujuan" autocomplete="off" class="brand-input w-full bg-slate-50" placeholder="Pilih ruangan tujuan..." value="{{ old('ruangan_tujuan_nama', optional($ruanganList->firstWhere('id', (int) ($formRuanganTujuanId ?? old('ruangan_tujuan_id'))))->nama_ruangan) }}">
                                    </div>
                                    <input type="hidden" name="ruangan_tujuan_id" data-pindah-ruangan-hidden="tujuan" value="{{ $formRuanganTujuanId ?? old('ruangan_tujuan_id') }}">
                                    @error('ruangan_tujuan_id')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                                </label>
                                <label class="grid gap-2">
                                    <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Catatan / Kebutuhan</span>
                                    <textarea name="catatan" class="min-h-[96px] w-full rounded-lg border border-gray-200 bg-slate-50 px-4 py-3 text-sm text-gray-700" placeholder="Tulis alasan atau detail pemindahan...">{{ $formCatatan ?? old('catatan') }}</textarea>
                                    @error('catatan')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                                </label>
                            </div>
                        </div>
                        <div class="brand-card brand-card-soft-accent xl:col-span-2">
                            <div class="flex items-center justify-between gap-3">
                                <h2 class="mt-3 text-lg font-semibold text-slate-900">Barang Dipindahkan</h2>
                                <button type="button" class="brand-btn-primary whitespace-nowrap" data-add-item>+ Tambah Barang</button>
                            </div>
                            <datalist id="daftar-ruangan-pindah-barang-form">
                                @foreach ($ruanganList as $ruangan)
                                    @php($picUsername = $ruangan->pic?->username)
                                    @php($secondaryUsers = $ruangan->guruLinks->reject(fn ($guruLink) => (bool) ($guruLink->pivot->utama ?? false))->pluck('username')->filter()->reject(fn ($username) => $picUsername && $username === $picUsername)->values())
                                    @php($barangOptionsJson = json_encode($ruangan->barang_options->toArray(), JSON_UNESCAPED_UNICODE))
                                    <option value="{{ $ruangan->nama_ruangan }}" label="{{ $ruangan->nama_ruangan }} — {{ $picUsername ? 'PIC Utama: ' . $picUsername : 'Belum ada PIC Utama' }}{{ $secondaryUsers->isNotEmpty() ? ' · Secondary: ' . $secondaryUsers->implode(', ') : '' }}" data-id="{{ $ruangan->id }}" data-barang-options='{{ $barangOptionsJson }}'></option>
                                @endforeach
                            </datalist>
                            <datalist id="daftar-barang-pindah-barang">
                                @foreach ($barangList as $barang)
                                    <option value="{{ $barang->nama_barang }}" label="{{ $barang->nama_barang }} — B:{{ $barang->stok_baik }} · KB:{{ $barang->stok_kurang_baik }} · R:{{ $barang->stok_rusak }}" data-barang-id="{{ $barang->id }}"></option>
                                @endforeach
                            </datalist>
                            <div class="mt-6 space-y-4" data-items-wrapper>
                                @foreach ($items as $index => $item)
                                    <div class="rounded-2xl border border-dashed border-[#f3e3d4] bg-[#fffdf9] p-5" data-item-row>
                                        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_96px_128px_96px_auto] lg:items-end">
                                            <label class="flex flex-col gap-[6px]">
                                                <span class="filter-field__label">Cari Barang</span>
                                                <div class="relative">
                                                    <input name="items[{{ $index }}][barang_nama]" type="text" data-rich-autocomplete="daftar-barang-pindah-barang" class="brand-input w-full bg-white" value="{{ old('items.' . $index . '.barang_nama', $item['barang_nama'] ?? '') }}" placeholder="Ketik nama barang..." autocomplete="off">
                                                </div>
                                                <input type="hidden" name="items[{{ $index }}][barang_id]" value="{{ $item['barang_id'] ?? '' }}">
                                                @error("items.$index.barang_nama")<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                                            </label>
                                            <label class="flex flex-col gap-[6px]"><span class="filter-field__label">Baik</span><input type="number" name="items[{{ $index }}][jumlah_baik]" class="brand-input w-full bg-white" value="{{ $item['jumlah_baik'] ?? 0 }}" min="0"></label>
                                            <label class="flex flex-col gap-[6px]"><span class="filter-field__label">Kurang Baik</span><input type="number" name="items[{{ $index }}][jumlah_kurang_baik]" class="brand-input w-full bg-white" value="{{ $item['jumlah_kurang_baik'] ?? 0 }}" min="0"></label>
                                            <label class="flex flex-col gap-[6px]"><span class="filter-field__label">Rusak</span><input type="number" name="items[{{ $index }}][jumlah_rusak]" class="brand-input w-full bg-white" value="{{ $item['jumlah_rusak'] ?? 0 }}" min="0"></label>
                                            <button type="button" class="table-action table-action--danger" data-remove-item>Hapus</button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            @error('items')<p class="mt-4 text-sm text-red-600 font-medium">{{ $message }}</p>@enderror
                        </div>
                        <div class="col-span-full mt-6 flex flex-col gap-3 sm:flex-row sm:items-center">
                            <button type="submit" class="brand-btn-primary w-full sm:flex-1">{{ $isEditing ? 'Update Transaksi' : 'Simpan Pindah' }}</button>
                            @if ($isEditing)
                                <a href="{{ route('pindah-barang', ['detail' => $editTransaksi->id]) }}" class="brand-btn-secondary w-full sm:flex-1">Batal Edit</a>
                            @endif
                        </div>
                    </form>
                </section>
            </div>
        @endif

        @if ($detailTransaksi)
            <div class="mt-6" id="pindah-barang-detail-inline">
                <div class="mb-3 flex justify-end">
                    <a href="{{ route('pindah-barang', request()->except(['detail', 'open_form'])) }}" class="brand-btn-secondary">Tutup Detail</a>
                </div>
                @include('pages.partials.pindah-barang-detail-form', [
                    'isInline' => true,
                    'wrapperClass' => 'grid gap-6 xl:grid-cols-3',
                    'transaksi' => $detailTransaksi,
                ])
            </div>
        @endif

        <form method="GET" action="{{ route('pindah-barang') }}" class="mt-6 filter-panel" data-auto-filter-target="#pindah-barang-table-area">
            <div class="grid grid-cols-1 gap-6">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Ruangan Asal</span>
                        <div class="relative">
                            <input type="text" name="asal" value="{{ request('asal') }}" data-rich-autocomplete="daftar-ruangan-pindah-barang" data-pindah-filter-ruangan="asal" class="brand-input w-full bg-white" placeholder="Cari ruangan asal..." autocomplete="off">
                        </div>
                    </label>
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Ruangan Tujuan</span>
                        <div class="relative">
                            <input type="text" name="tujuan" value="{{ request('tujuan') }}" data-rich-autocomplete="daftar-ruangan-pindah-barang" data-pindah-filter-ruangan="tujuan" class="brand-input w-full bg-white" placeholder="Cari ruangan tujuan..." autocomplete="off">
                        </div>
                    </label>
                </div>
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Cari Kategori</span>
                        <div class="relative">
                            <input type="text" name="kategori" value="{{ request('kategori') }}" data-rich-autocomplete="daftar-kategori-pindah-barang-filter" class="brand-input w-full bg-white" placeholder="Cari kategori..." autocomplete="off">
                        </div>
                    </label>
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Cari Barang</span>
                        <div class="relative">
                            <input type="text" name="barang" value="{{ request('barang') }}" data-rich-autocomplete="daftar-barang-pindah-barang-filter" class="brand-input w-full bg-white" placeholder="Cari barang..." autocomplete="off">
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
                <datalist id="daftar-ruangan-pindah-barang">
                    @foreach ($daftarRuangan as $ruangan)
                        @php($barangOptionsJson = json_encode(($ruangan->barang_options ?? collect())->toArray(), JSON_UNESCAPED_UNICODE))
                        <option value="{{ $ruangan->nama }}" label="{{ $ruangan->nama }} — {{ $ruangan->meta }}" data-barang-options='{{ $barangOptionsJson }}'></option>
                    @endforeach
                </datalist>
                <datalist id="daftar-kategori-pindah-barang-filter">
                    @foreach (($daftarKategori ?? collect()) as $kategori)
                        <option value="{{ $kategori->nama }}" label="{{ $kategori->nama }} — {{ $kategori->meta }}"></option>
                    @endforeach
                </datalist>
                @php($defaultBarangOptions = collect($daftarBarang)->map(fn($barang) => ['id' => $barang->id ?? '', 'nama' => $barang->nama, 'meta' => $barang->meta, 'kategori_nama' => $barang->kategori_nama ?? null, 'kategori_id' => $barang->kategori_id ?? null])->values())
                <datalist id="daftar-barang-pindah-barang-filter" data-default-options='@json($defaultBarangOptions, JSON_UNESCAPED_UNICODE)'>
                    @foreach ($daftarBarang as $barang)
                        <option value="{{ $barang->nama }}" label="{{ $barang->nama }} — {{ $barang->meta }}" data-barang-id="{{ $barang->id }}" data-kategori-id="{{ $barang->kategori_id ?? '' }}" data-kategori-nama="{{ $barang->kategori_nama ?? '' }}"></option>
                    @endforeach
                </datalist>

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
                                <option value="tanggal" {{ in_array(request('urutan', request('urut', 'tanggal')), ['tanggal', 'terbaru'], true) ? 'selected' : '' }}>Tanggal</option>
                                <option value="jumlah_barang" {{ in_array(request('urutan', request('urut')), ['jumlah_barang', 'jumlah'], true) ? 'selected' : '' }}>Jumlah Barang</option>
                                <option value="nama_ruangan" {{ in_array(request('urutan', request('urut')), ['nama_ruangan', 'ruangan_asal', 'asal'], true) ? 'selected' : '' }}>Nama Ruangan Asal</option>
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
                    <div class="filter-toolbar__actions">
                        <a href="{{ route('pindah-barang') }}" class="brand-btn-reset">Reset</a>
                    </div>
                </div>
            </div>
        </form>

        <div id="pindah-barang-table-area" class="mt-6">
            <div class="brand-table-wrap">
                <table class="brand-table">
                    <thead class="brand-thead">
                        <tr>
                            @if ($canBulkDelete)
                                <th class="hidden" data-bulk-check-cell="pindah-barang"><input type="checkbox" data-bulk-check-all="pindah-barang"></th>
                            @endif
                            <th class="px-4 py-3">No</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Pengaju</th>
                            <th class="px-4 py-3">Ditinjau Oleh</th>
                            <th class="px-4 py-3">Asal</th>
                            <th class="px-4 py-3">Tujuan</th>
                            <th class="px-4 py-3">Jumlah Barang</th>
                            <th class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($data as $item)
                            <tr>
                                @if ($canBulkDelete)
                                    <td class="hidden" data-bulk-check-cell="pindah-barang"><input type="checkbox" name="ids[]" value="{{ $item->id }}" form="pindah-barang-bulk-delete-form" data-bulk-check-item="pindah-barang"></td>
                                @endif
                                <td class="px-4 py-3 text-slate-500">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-sm text-slate-500">{{ optional($item->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3">
                                    <span class="status-badge status-badge--{{ $item->status === 'approved' ? 'approved' : ($item->status === 'rejected' ? 'rejected' : 'pending') }}">
                                        {{ $item->status === 'approved' ? 'Disetujui' : ($item->status === 'rejected' ? 'Ditolak' : 'Pending') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-600">{{ $item->pembuat?->username ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-slate-600">{{ $item->reviewer?->username ?? '-' }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $item->asal?->nama_ruangan ?? '-' }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $item->tujuan?->nama_ruangan ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-slate-600">{{ $item->detail_count }} barang</td>
                                <td class="px-4 py-3">
                                    <div class="table-actions">
                                        <a href="{{ ($detailId ?? 0) === $item->id ? route('pindah-barang', request()->except(['detail', 'open_form'])) : route('pindah-barang', array_merge(request()->except(['detail', 'open_form']), ['detail' => $item->id])) }}" class="table-action table-action--neutral">{{ ($detailId ?? 0) === $item->id ? 'Tutup' : ($canReview && $item->status === 'pending' ? 'Review' : 'Detail') }}</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ 9 + ($canBulkDelete ? 1 : 0) }}" class="px-4 py-6 text-center text-slate-500">Belum ada pindah barang.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($canBulkDelete)
                <div data-table-toolbar-extra>
                    <button type="button" class="table-truncate-toolbar__button table-truncate-toolbar__button--danger" data-bulk-toggle="pindah-barang" data-bulk-open-text="Batal Hapus Massal" data-bulk-closed-text="Hapus Massal">Hapus Massal</button>
                </div>
            @endif

        </div>
        @if ($canBulkDelete)
            <form id="pindah-barang-bulk-delete-form" method="POST" action="{{ route('pindah-barang.hapus-massal') }}" data-bulk-delete-confirm="Hapus pindah barang yang dipilih?" class="mt-4 hidden rounded-2xl border border-red-100 bg-red-50 px-4 py-3" data-bulk-delete-panel="pindah-barang">
                @csrf
                @method('DELETE')
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="grid gap-2 text-sm text-red-700">
                        <p class="font-medium">Centang pindah barang yang ingin dihapus.</p>
                        <label class="inline-flex items-center gap-2"><input type="radio" name="restore_stock" value="1" checked> Kembalikan stok ke ruangan asal</label>
                        <label class="inline-flex items-center gap-2"><input type="radio" name="restore_stock" value="0"> Tidak kembalikan stok</label>
                    </div>
                    <button type="submit" class="brand-btn-danger">Hapus Dipilih</button>
                </div>
            </form>
        @endif
    </section>

    <template id="pindah-barang-item-template"><div class="rounded-2xl border border-dashed border-[#f3e3d4] bg-[#fffdf9] p-5" data-item-row><div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_96px_128px_96px_auto] lg:items-end"><label class="flex flex-col gap-[6px]"><span class="filter-field__label">Cari Barang</span><div class="relative"><input name="__NAME__[barang_nama]" type="text" data-rich-autocomplete="daftar-barang-pindah-barang" class="brand-input w-full bg-white" placeholder="Ketik nama barang..." autocomplete="off"></div><input type="hidden" name="__NAME__[barang_id]" value=""></label><label class="flex flex-col gap-[6px]"><span class="filter-field__label">Baik</span><input type="number" name="__NAME__[jumlah_baik]" class="brand-input w-full bg-white" value="0" min="0"></label><label class="flex flex-col gap-[6px]"><span class="filter-field__label">Kurang Baik</span><input type="number" name="__NAME__[jumlah_kurang_baik]" class="brand-input w-full bg-white" value="0" min="0"></label><label class="flex flex-col gap-[6px]"><span class="filter-field__label">Rusak</span><input type="number" name="__NAME__[jumlah_rusak]" class="brand-input w-full bg-white" value="0" min="0"></label><button type="button" class="table-action table-action--danger" data-remove-item>Hapus</button></div></div></template>

@endsection
