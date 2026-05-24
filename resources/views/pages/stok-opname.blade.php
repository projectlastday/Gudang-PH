@extends('layouts.app')

@section('content')
    @php($canBulkDeleteStokOpname = auth()->user()->hasPermission('stok_opname.bulk_delete'))
    @php($sortStokOpname = in_array(request('urutan', 'tanggal'), ['tanggal', 'barang', 'jumlah'], true) ? request('urutan', 'tanggal') : 'tanggal')
    <section class="brand-card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold">Riwayat Stok Opname</h2>
            </div>
            <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('stok-opname.export.docx', request()->query()) }}" class="brand-btn-secondary">Export DOCX</a>
                @endif
                @if (auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('stok-opname.export.pdf', request()->query()) }}" class="brand-btn-secondary">Export PDF</a>
                @endif
                @if (auth()->user()->hasPermission('stok_opname.manage'))
                    @if (! $showInlineForm)
                        <a href="{{ route('stok-opname', array_merge(request()->except(['open_form']), ['open_form' => 1])) }}" class="brand-btn-primary">Tambah Stok Opname</a>
                    @else
                        <button type="button" class="brand-btn-primary" data-toggle-target="#stok-opname-form-inline" data-toggle-open-text="Tutup Form Stok Opname" data-toggle-closed-text="Tambah Stok Opname" aria-expanded="{{ $showInlineForm ? 'true' : 'false' }}" aria-controls="stok-opname-form-inline">Tambah Stok Opname</button>
                    @endif
                @endif
            </div>
        </div>

        @if (session('success'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ session('error') }}</div>
        @endif

        @if (!empty($detailTransaksi) && auth()->user()->hasPermission('stok_opname.manage'))
            <div class="mt-6" id="stok-opname-detail-inline">
                @include('pages.partials.stok-opname-edit-form', [
                    'transaksi' => $detailTransaksi,
                    'barangList' => $detailBarangList,
                    'barangTerpilih' => $detailBarangTerpilih,
                ])
            </div>
        @endif

        @if (auth()->user()->hasPermission('stok_opname.manage'))
            <div id="stok-opname-form-inline" class="mt-6 {{ $showInlineForm ? '' : 'hidden' }}" data-toggle-panel>
                @if ($showInlineForm)
                    @include('pages.partials.stok-opname-form', [
                        'wrapperClass' => 'w-full max-w-none brand-card-soft-accent',
                        'isInline' => true,
                        'previewRouteName' => 'stok-opname',
                    ])
                @endif
            </div>
        @endif

        <form method="GET" action="{{ route('stok-opname') }}" class="mt-6 filter-panel" data-auto-filter-target="#stok-opname-table-area">
            <div class="grid grid-cols-1 gap-6">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-2">
                        <span class="filter-field__label">Kategori</span>
                        <div class="filter-search relative">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="stok-opname-kategori-search" type="text" name="kategori" value="{{ request('kategori') }}" data-rich-autocomplete="daftar-kategori-stok-opname" autocomplete="off" class="filter-search__input pr-4" placeholder="Cari kategori...">
                        </div>
                    </label>

                    <label class="flex flex-col gap-2">
                        <span class="filter-field__label">Cari Barang</span>
                        <div class="filter-search relative">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="stok-opname-search" type="text" name="cari" value="{{ request('cari') }}" data-rich-autocomplete="daftar-rekomendasi-barang-stok-opname" autocomplete="off" class="filter-search__input pr-4" placeholder="Cari nama barang...">
                        </div>
                    </label>
                </div>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-3">
                        <span class="filter-field__label">Kondisi Dari</span>
                        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                            <div class="flex flex-col gap-4 text-sm text-slate-700">
                                @foreach ($daftarKondisi as $value => $label)
                                    <label class="inline-flex items-center gap-3 leading-6">
                                        <input type="checkbox" name="kondisi_dari[]" value="{{ $value }}" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ $kondisiDariDipilih->contains($value) ? 'checked' : '' }}>
                                        <span>{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </label>

                    <label class="flex flex-col gap-3">
                        <span class="filter-field__label">Kondisi Ke</span>
                        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                            <div class="flex flex-col gap-4 text-sm text-slate-700">
                                @foreach ($daftarKondisi as $value => $label)
                                    <label class="inline-flex items-center gap-3 leading-6">
                                        <input type="checkbox" name="kondisi_ke[]" value="{{ $value }}" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ $kondisiKeDipilih->contains($value) ? 'checked' : '' }}>
                                        <span>{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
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

                <div class="filter-toolbar__footer">
                    <div class="filter-toolbar__sort">
                        <div class="grid gap-1">
                            <span class="filter-field__label">Urutkan</span>
                            <select name="urutan" class="brand-input min-w-[190px] bg-white">
                                <option value="tanggal" {{ $sortStokOpname === 'tanggal' ? 'selected' : '' }}>Tanggal</option>
                                <option value="barang" {{ $sortStokOpname === 'barang' ? 'selected' : '' }}>Nama Barang</option>
                                <option value="jumlah" {{ $sortStokOpname === 'jumlah' ? 'selected' : '' }}>Jumlah</option>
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
                        <a href="{{ route('stok-opname') }}" class="brand-btn-reset w-full">Reset</a>
                    </div>
                </div>
            </div>
        </form>

        <div id="stok-opname-table-area" class="mt-6">
            <div class="brand-table-wrap">
                <table class="brand-table">
                    <thead class="brand-thead">
                        <tr>
                            @if ($canBulkDeleteStokOpname)
                                <th class="hidden" data-bulk-check-cell="stok-opname"><input type="checkbox" data-bulk-check-all="stok-opname"></th>
                            @endif
                            <th class="px-4 py-3">No</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Barang</th>
                            <th class="px-4 py-3">Dari</th>
                            <th class="px-4 py-3">Ke</th>
                            <th class="px-4 py-3">Jumlah</th>
                            @if (auth()->user()->hasPermission('stok_opname.manage'))
                                <th class="px-4 py-3">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($riwayat as $item)
                            <tr>
                                @if ($canBulkDeleteStokOpname)
                                    <td class="hidden" data-bulk-check-cell="stok-opname"><input type="checkbox" name="ids[]" value="{{ $item->id }}" form="stok-opname-bulk-delete-form" data-bulk-check-item="stok-opname"></td>
                                @endif
                                <td class="px-4 py-3 text-slate-500">{{ ($riwayat->firstItem() ?? 1) + $loop->index }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ optional($item->tanggal_stok_opname)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $item->barang?->nama_barang ?? '-' }}</td>
                                <td class="px-4 py-3">{{ str($item->dari_kondisi)->replace('_', ' ')->title() }}</td>
                                <td class="px-4 py-3">{{ str($item->ke_kondisi)->replace('_', ' ')->title() }}</td>
                                <td class="px-4 py-3">{{ $item->qty }}</td>
                                @if (auth()->user()->hasPermission('stok_opname.manage'))
                                    <td class="px-4 py-3">
                                        <div class="table-actions">
                                            @if (($detailId ?? 0) === $item->id)
                                                <a href="{{ route('stok-opname', request()->except(['detail', 'open_form'])) }}" class="table-action table-action--neutral">Tutup</a>
                                            @else
                                                <a href="{{ route('stok-opname', array_merge(request()->query(), ['detail' => $item->id])) }}" class="table-action table-action--neutral">Edit</a>
                                            @endif
                                            <form action="{{ route('stok-opname.hapus', $item->id) }}" method="POST" data-confirm-message="Hapus stok opname ini?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="table-action table-action--danger">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ (auth()->user()->hasPermission('stok_opname.manage') ? 7 : 6) + ($canBulkDeleteStokOpname ? 1 : 0) }}" class="px-4 py-6 text-center text-slate-500">Belum ada riwayat stok opname.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($canBulkDeleteStokOpname)
                <div data-table-toolbar-extra>
                    <button type="button" class="table-truncate-toolbar__button table-truncate-toolbar__button--danger" data-bulk-toggle="stok-opname" data-bulk-open-text="Batal Hapus Massal" data-bulk-closed-text="Hapus Massal">Hapus Massal</button>
                </div>
            @endif

        </div>
        @if ($canBulkDeleteStokOpname)
            <form id="stok-opname-bulk-delete-form" method="POST" action="{{ route('stok-opname.hapus-massal') }}" data-confirm-message="Hapus stok opname yang dipilih? Stok akan dikembalikan ke kondisi sebelumnya." class="mt-4 hidden rounded-2xl border border-red-100 bg-red-50 px-4 py-3" data-bulk-delete-panel="stok-opname">
                @csrf
                @method('DELETE')
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm font-medium text-red-700">Centang stok opname yang ingin dihapus. Stok akan dikembalikan ke kondisi sebelumnya.</p>
                    <button type="submit" class="brand-btn-danger">Hapus Dipilih</button>
                </div>
            </form>
        @endif

        {{-- Datalists moved to the end of the section --}}
        @php($defaultBarangOptions = $daftarBarang->map(fn($barang) => ['id' => $barang->id, 'nama' => $barang->nama, 'meta' => $barang->meta, 'kategori_nama' => $barang->kategori_nama ?? null, 'kategori_id' => $barang->kategori_id ?? null])->values())
        <datalist id="daftar-kategori-stok-opname">
            @foreach ($daftarKategori as $kategori)
                <option value="{{ $kategori->nama }}" label="{{ $kategori->nama }} — {{ $kategori->meta }}"></option>
            @endforeach
        </datalist>
        <datalist id="daftar-rekomendasi-barang-stok-opname" data-default-options='@json($defaultBarangOptions, JSON_UNESCAPED_UNICODE)'>
            @foreach ($daftarBarang as $barang)
                <option value="{{ $barang->nama }}" label="{{ $barang->nama }} — {{ $barang->meta }}" data-barang-id="{{ $barang->id }}" data-kategori-id="{{ $barang->kategori_id ?? '' }}" data-kategori-nama="{{ $barang->kategori_nama ?? '' }}"></option>
            @endforeach
        </datalist>
    </section>
@endsection
