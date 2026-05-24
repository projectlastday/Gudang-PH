@extends('layouts.app')

@section('content')
    @php($showRuanganDetail = filled($detailRuangan ?? null))
    @php($hasRuanganFormErrors = (! $showRuanganDetail) && (request()->boolean('open_form') || $errors->has('nama_ruangan') || $errors->has('tipe_ruangan') || $errors->has('pic_user_id') || $errors->has('tanggal')))
    @php($canBulkDeleteRuangan = auth()->user()->hasPermission('ruangan.bulk_delete'))
    <section class="brand-card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div><h2 class="text-lg font-semibold">Data Ruangan</h2></div>
            <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('ruangan.export.docx', request()->all()) }}" class="brand-btn-secondary">Export DOCX</a>
                @endif
                @if (auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('ruangan.export.pdf', request()->all()) }}" class="brand-btn-secondary">Export PDF</a>
                @endif
                @if (auth()->user()->hasPermission('ruangan.manage'))
                    @if ($showRuanganDetail)
                        <a href="{{ route('ruangan', array_merge(request()->except(['detail', 'open_form']), ['open_form' => 1])) }}" class="brand-btn-primary">Tambah Ruangan</a>
                    @else
                        <button type="button" class="brand-btn-primary" data-toggle-target="#ruangan-form-inline" data-toggle-open-text="Tutup Form Ruangan" data-toggle-closed-text="Tambah Ruangan" aria-expanded="{{ $hasRuanganFormErrors ? 'true' : 'false' }}" aria-controls="ruangan-form-inline">Tambah Ruangan</button>
                    @endif
                @endif
            </div>
        </div>

        @if (session('success'))<div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ session('error') }}</div>@endif

        @if (auth()->user()->hasPermission('ruangan.manage') && ! $showRuanganDetail)
            <div id="ruangan-form-inline" class="mt-6 {{ $hasRuanganFormErrors ? '' : 'hidden' }}" data-toggle-panel>
                @include('pages.partials.ruangan-form', ['wrapperClass' => 'w-full max-w-none brand-card-soft-accent', 'isInline' => true])
            </div>
        @endif

        @if ($detailRuangan && auth()->user()->hasPermission('ruangan.manage'))
            <div class="mt-6" id="ruangan-detail-inline">
                <div class="mb-3 flex justify-end">
                    <a href="{{ route('ruangan', request()->except(['detail', 'open_form'])) }}" class="brand-btn-secondary">Tutup Detail</a>
                </div>
                @include('pages.partials.ruangan-detail-content', ['isInline' => true, 'wrapperClass' => 'grid gap-6 xl:grid-cols-3'])
            </div>
        @endif

        <form method="GET" action="{{ route('ruangan') }}" class="mt-6 filter-panel" data-auto-filter-target="#ruangan-table-area">
            <div class="grid grid-cols-1 gap-6">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Nama Ruangan</span>
                        <div class="relative">
                            <input type="text" name="cari" value="{{ request('cari') }}" data-rich-autocomplete="daftar-ruangan-filter" autocomplete="off" class="brand-input w-full bg-white" placeholder="Cari ruangan...">
                        </div>
                    </label>
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Cari PIC</span>
                        <div class="relative">
                            <input type="text" name="pic" value="{{ request('pic') }}" data-rich-autocomplete="daftar-pic-filter" autocomplete="off" class="brand-input w-full bg-white" placeholder="Cari PIC...">
                        </div>
                    </label>
                </div>
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Cari Kategori</span>
                        <div class="relative">
                            <input type="text" name="kategori" value="{{ request('kategori') }}" data-rich-autocomplete="daftar-kategori-filter" class="brand-input w-full bg-white" placeholder="Cari kategori barang..." autocomplete="off">
                        </div>
                    </label>
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Cari Barang</span>
                        <div class="relative">
                            <input type="text" name="barang" value="{{ request('barang') }}" data-rich-autocomplete="daftar-barang-filter" class="brand-input w-full bg-white" placeholder="Cari barang di ruangan..." autocomplete="off">
                        </div>
                    </label>
                </div>
                <datalist id="daftar-ruangan-filter">
                    @foreach ($daftarRuangan as $ruanganOption)
                        <option value="{{ $ruanganOption->nama }}" label="{{ $ruanganOption->nama }} — {{ $ruanganOption->meta }}"></option>
                    @endforeach
                </datalist>
                <datalist id="daftar-pic-filter">
                    @foreach ($daftarPic as $picOption)
                        <option value="{{ $picOption->username }}" label="{{ $picOption->username }} — {{ $picOption->meta }}"></option>
                    @endforeach
                </datalist>
                @php($defaultBarangOptions = collect($daftarBarang)->map(fn($barang) => ['id' => $barang->id ?? '', 'nama' => $barang->nama_barang, 'meta' => 'B:' . ($barang->stok_baik ?? 0) . ' · KB:' . ($barang->stok_kurang_baik ?? 0) . ' · R:' . ($barang->stok_rusak ?? 0), 'kategori_nama' => $barang->kategori_nama ?? null, 'kategori_id' => $barang->kategori_id ?? null])->values())
                <datalist id="daftar-barang-filter" data-default-options='@json($defaultBarangOptions, JSON_UNESCAPED_UNICODE)'>
                    @foreach ($daftarBarang as $barang)
                        <option value="{{ $barang->nama_barang }}" label="{{ $barang->nama_barang }} — B:{{ $barang->stok_baik }} · KB:{{ $barang->stok_kurang_baik }} · R:{{ $barang->stok_rusak }}" data-barang-id="{{ $barang->id }}" data-kategori-id="{{ $barang->kategori_id ?? '' }}" data-kategori-nama="{{ $barang->kategori_nama ?? '' }}"></option>
                    @endforeach
                </datalist>
                <datalist id="daftar-kategori-filter">
                    @foreach ($daftarKategori as $kategori)
                        <option value="{{ $kategori->nama }}" label="{{ $kategori->nama }} — {{ $kategori->meta }}"></option>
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
                                <option value="tanggal" {{ request('urutan', 'tanggal') === 'tanggal' ? 'selected' : '' }}>Tanggal</option>
                                <option value="nama_ruangan" {{ request('urutan') === 'nama_ruangan' ? 'selected' : '' }}>Nama Ruangan</option>
                                <option value="jumlah" {{ request('urutan') === 'jumlah' ? 'selected' : '' }}>Jumlah</option>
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
                        <a href="{{ route('ruangan') }}" class="brand-btn-reset w-full">Reset</a>
                    </div>
                </div>
            </div>
        </form>

        <div id="ruangan-table-area" class="mt-6">
            <div class="brand-table-wrap">
                <table class="brand-table">
                    <thead class="brand-thead"><tr>@if ($canBulkDeleteRuangan)<th class="hidden" data-bulk-check-cell="ruangan"><input type="checkbox" data-bulk-check-all="ruangan"></th>@endif<th class="px-4 py-3">No</th><th class="px-4 py-3">Nama Ruangan</th><th class="px-4 py-3">PIC Utama</th><th class="px-4 py-3">Secondary</th><th class="px-4 py-3">Jumlah Barang</th><th class="px-4 py-3">Aksi</th></tr></thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($data as $item)
                            <tr>
                                @if ($canBulkDeleteRuangan)
                                    <td class="hidden" data-bulk-check-cell="ruangan"><input type="checkbox" name="ids[]" value="{{ $item->id }}" form="ruangan-bulk-delete-form" data-bulk-check-item="ruangan"></td>
                                @endif
                                <td class="px-4 py-3 text-slate-500">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $item->nama_ruangan }}</td>
                                <td class="px-4 py-3">
                                    @if ($item->pic)
                                        <span class="font-semibold text-slate-800">{{ $item->pic->username }}</span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @php($secondaryUsers = $item->guruLinks->reject(fn ($guruLink) => (bool) ($guruLink->pivot->utama ?? false)))
                                    @if ($secondaryUsers->isNotEmpty())
                                        <div class="flex flex-wrap gap-1">
                                            @foreach ($secondaryUsers->take(3) as $guruLink)
                                                <span class="text-sm text-slate-700">{{ $guruLink->username }}</span>
                                            @endforeach
                                            @if ($secondaryUsers->count() > 3)
                                                <span class="text-sm text-slate-500">+{{ $secondaryUsers->count() - 3 }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">{{ $item->stok_count }}</td>
                                <td class="px-4 py-3">
                                    @if (auth()->user()->hasPermission('ruangan.manage'))
                                        <div class="table-actions"><a href="{{ ($detailId ?? 0) === $item->id ? route('ruangan', request()->except(['detail', 'open_form'])) : route('ruangan', array_merge(request()->except(['detail', 'open_form']), ['detail' => $item->id])) }}" class="table-action table-action--neutral">{{ ($detailId ?? 0) === $item->id ? 'Tutup' : 'Detail' }}</a></div>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ 6 + ($canBulkDeleteRuangan ? 1 : 0) }}" class="px-4 py-6 text-center text-slate-500">Belum ada ruangan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($canBulkDeleteRuangan)
                <div data-table-toolbar-extra>
                    <button type="button" class="table-truncate-toolbar__button table-truncate-toolbar__button--danger" data-bulk-toggle="ruangan" data-bulk-open-text="Batal Hapus Massal" data-bulk-closed-text="Hapus Massal">Hapus Massal</button>
                </div>
            @endif
        </div>
        @if ($canBulkDeleteRuangan)
            <form id="ruangan-bulk-delete-form" method="POST" action="{{ route('ruangan.hapus-massal') }}" data-bulk-delete-confirm="Hapus ruangan yang dipilih?" class="mt-4 hidden rounded-2xl border border-red-100 bg-red-50 px-4 py-3" data-bulk-delete-panel="ruangan">
                @csrf
                @method('DELETE')
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="grid gap-2 text-sm text-red-700">
                        <p class="font-medium">Centang ruangan yang ingin dihapus.</p>
                        <label class="inline-flex items-center gap-2"><input type="radio" name="restore_stock" value="1" checked> Kembalikan stok ruangan ke gudang</label>
                        <label class="inline-flex items-center gap-2"><input type="radio" name="restore_stock" value="0"> Tidak kembalikan stok</label>
                    </div>
                    <button type="submit" class="brand-btn-danger">Hapus Dipilih</button>
                </div>
            </form>
        @endif
    </section>
@endsection
