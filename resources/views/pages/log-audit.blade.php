@extends('layouts.app')

@section('content')
    <section class="brand-card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold">Log Edit</h2>
            </div>
            <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('log-edit.export.docx', request()->query()) }}" class="brand-btn-secondary">Export DOCX</a>
                @endif
                @if (auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('log-edit.export.pdf', request()->query()) }}" class="brand-btn-secondary">Export PDF</a>
                @endif
            </div>
        </div>

        <form method="GET" action="{{ route('log-edit') }}" class="mt-6 filter-panel p-8" data-auto-filter-target="#log-edit-table-area">
            <div class="grid grid-cols-1 gap-6">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Cari Kolum</span>
                        <div class="relative">
                            <div class="filter-search">
                                <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7"></circle>
                                    <path d="M20 20l-3.5-3.5"></path>
                                </svg>
                                <input id="filter-data" type="text" name="kolom" value="{{ request('kolom', request('data')) }}" data-rich-autocomplete="daftar-rekomendasi-kolom" class="filter-search__input pr-4" placeholder="Cari kolum..." autocomplete="off">
                            </div>
                        </div>
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Pelaku</span>
                        <div class="relative">
                            <div class="filter-search">
                                <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7"></circle>
                                    <path d="M20 20l-3.5-3.5"></path>
                                </svg>
                                <input id="filter-pelaku" type="text" name="pelaku" value="{{ request('pelaku') }}" data-rich-autocomplete="daftar-rekomendasi-pelaku" class="filter-search__input pr-4" placeholder="Cari username pelaku..." autocomplete="off">
                            </div>
                        </div>
                    </label>
                </div>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Data Lama</span>
                        <div class="relative">
                            <div class="filter-search">
                                <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7"></circle>
                                    <path d="M20 20l-3.5-3.5"></path>
                                </svg>
                                <input id="filter-data-lama" type="text" name="data_lama" value="{{ request('data_lama') }}" data-rich-autocomplete="daftar-rekomendasi-data-lama" class="filter-search__input pr-4" placeholder="Cari data lama..." autocomplete="off">
                            </div>
                        </div>
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Data Baru</span>
                        <div class="relative">
                            <div class="filter-search">
                                <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7"></circle>
                                    <path d="M20 20l-3.5-3.5"></path>
                                </svg>
                                <input id="filter-data-baru" type="text" name="data_baru" value="{{ request('data_baru') }}" data-rich-autocomplete="daftar-rekomendasi-data-baru" class="filter-search__input pr-4" placeholder="Cari data baru..." autocomplete="off">
                            </div>
                        </div>
                    </label>
                </div>

                <div class="flex flex-col gap-3 w-full">
                    <span class="filter-field__label">Tampilkan</span>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 w-full text-sm text-slate-700">
                        <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                            <input type="checkbox" name="tipe[]" value="barang" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ ($tipeDipilih ?? collect())->contains('barang') ? 'checked' : '' }}>
                            <span>Barang</span>
                        </label>
                        <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                            <input type="checkbox" name="tipe[]" value="barang_masuk" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ ($tipeDipilih ?? collect())->contains('barang_masuk') ? 'checked' : '' }}>
                            <span>Barang Masuk</span>
                        </label>
                        <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                            <input type="checkbox" name="tipe[]" value="barang_keluar" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ ($tipeDipilih ?? collect())->contains('barang_keluar') ? 'checked' : '' }}>
                            <span>Barang Keluar</span>
                        </label>
                        <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                            <input type="checkbox" name="tipe[]" value="stok_opname" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ ($tipeDipilih ?? collect())->contains('stok_opname') ? 'checked' : '' }}>
                            <span>Stok Opname</span>
                        </label>
                        <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                            <input type="checkbox" name="tipe[]" value="kategori" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ ($tipeDipilih ?? collect())->contains('kategori') ? 'checked' : '' }}>
                            <span>Kategori</span>
                        </label>
                        <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                            <input type="checkbox" name="tipe[]" value="ruangan" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ ($tipeDipilih ?? collect())->contains('ruangan') ? 'checked' : '' }}>
                            <span>Ruangan</span>
                        </label>
                        <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                            <input type="checkbox" name="tipe[]" value="pindah_barang" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ ($tipeDipilih ?? collect())->contains('pindah_barang') ? 'checked' : '' }}>
                            <span>Pindah Barang</span>
                        </label>
                        @if ($isSuperAdmin ?? false)
                            <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                                <input type="checkbox" name="tipe[]" value="pengaturan_website" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ ($tipeDipilih ?? collect())->contains('pengaturan_website') ? 'checked' : '' }}>
                                <span>Pengaturan Website</span>
                            </label>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 w-full">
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
                    <div class="filter-toolbar__actions">
                        <a href="{{ route('log-edit') }}" class="brand-btn-reset">Reset</a>
                    </div>
                </div>
            </div>
        </form>

        <div id="log-edit-table-area" class="mt-6">
            <div class="brand-table-wrap">
            <table class="brand-table">
                <thead class="brand-thead">
                    <tr>
                        @if (auth()->user()->hasPermission('log_edit.manage'))
                            <th class="hidden px-4 py-3" data-bulk-check-cell="log-edit"><input type="checkbox" data-bulk-check-all="log-edit"></th>
                        @endif
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Pelaku</th>
                        <th class="px-4 py-3">Tipe</th>
                        <th class="px-4 py-3">Data</th>
                        <th class="px-4 py-3">Kolum</th>
                        <th class="px-4 py-3">Data Lama</th>
                        <th class="px-4 py-3">Data Baru</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($data as $item)
                        <tr>
                            @if (auth()->user()->hasPermission('log_edit.manage'))
                                <td class="hidden px-4 py-3" data-bulk-check-cell="log-edit"><input type="checkbox" name="ids[]" value="{{ $item->id }}" form="log-edit-bulk-delete-form" data-bulk-check-item="log-edit"></td>
                            @endif
                            <td class="px-4 py-3 text-slate-500">{{ ($data->firstItem() ?? 1) + $loop->index }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ optional($item->created_at)->format('Y-m-d H:i') }}</td>
                            <td class="px-4 py-3 text-slate-700 font-medium">{{ $item->user?->username ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ str($item->nama_tabel)->replace('_', ' ')->title() }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $item->nama_data }}</td>
                            <td class="px-4 py-3 font-medium text-slate-700">{{ $item->kolom }}</td>
                            <td class="px-4 py-3"><span class="inline-flex max-w-[320px] break-all rounded-lg bg-red-50 px-3 py-1 text-red-600">{{ $item->data_lama ?? '-' }}</span></td>
                            <td class="px-4 py-3"><span class="inline-flex max-w-[320px] break-all rounded-lg bg-emerald-50 px-3 py-1 text-emerald-600">{{ $item->data_baru ?? '-' }}</span></td>
                            <td class="px-4 py-3">
                                <button type="button" class="table-action table-action--neutral" data-log-edit-detail-toggle="log-edit-detail-{{ $item->id }}" data-open-text="Detail" data-close-text="Tutup">Detail</button>
                            </td>
                        </tr>
                        <tr id="log-edit-detail-{{ $item->id }}" class="hidden bg-slate-50" data-log-edit-detail-row>
                            <td colspan="{{ auth()->user()->hasPermission('log_edit.manage') ? 10 : 9 }}" class="px-4 py-4">
                                <div class="log-edit-detail-panel">
                                    <div class="log-edit-detail-panel__header">
                                        <div>
                                            <h3 class="text-base font-semibold text-slate-900">Detail Log Edit</h3>
                                            <p class="text-sm text-slate-500">Konten lengkap perubahan data.</p>
                                        </div>
                                        <button type="button" class="table-action table-action--neutral" data-log-edit-detail-toggle="log-edit-detail-{{ $item->id }}" data-open-text="Detail" data-close-text="Tutup">Tutup</button>
                                    </div>

                                    <div class="log-edit-detail-grid">
                                        <label class="log-edit-detail-field">
                                            <span>Tanggal</span>
                                            <input type="text" readonly value="{{ optional($item->created_at)->format('Y-m-d H:i:s') }}">
                                        </label>
                                        <label class="log-edit-detail-field">
                                            <span>Pelaku</span>
                                            <input type="text" readonly value="{{ $item->user?->username ?? '-' }}">
                                        </label>
                                        <label class="log-edit-detail-field">
                                            <span>Tipe</span>
                                            <input type="text" readonly value="{{ str($item->nama_tabel)->replace('_', ' ')->title() }}">
                                        </label>
                                        <label class="log-edit-detail-field">
                                            <span>Data</span>
                                            <input type="text" readonly value="{{ $item->nama_data ?? '-' }}">
                                        </label>
                                        <label class="log-edit-detail-field log-edit-detail-field--full">
                                            <span>Kolom</span>
                                            <input type="text" readonly value="{{ $item->kolom ?? '-' }}">
                                        </label>
                                        <label class="log-edit-detail-field log-edit-detail-field--full">
                                            <span>Data Lama</span>
                                            <textarea readonly rows="5">{{ $item->data_lama ?? '-' }}</textarea>
                                        </label>
                                        <label class="log-edit-detail-field log-edit-detail-field--full">
                                            <span>Data Baru</span>
                                            <textarea readonly rows="5">{{ $item->data_baru ?? '-' }}</textarea>
                                        </label>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ auth()->user()->hasPermission('log_edit.manage') ? 10 : 9 }}" class="px-4 py-6 text-center text-slate-500">Belum ada log edit.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        @if (auth()->user()->hasPermission('log_edit.manage'))
            <div data-table-toolbar-extra>
                <button type="button" class="table-truncate-toolbar__button table-truncate-toolbar__button--danger" data-bulk-toggle="log-edit" data-bulk-open-text="Batal Hapus Massal" data-bulk-closed-text="Hapus Massal">Hapus Massal</button>
            </div>
            <form id="log-edit-bulk-delete-form" method="POST" action="{{ route('log-edit.hapus-massal') }}" class="mt-4 hidden rounded-2xl border border-red-100 bg-red-50 px-4 py-3" data-bulk-delete-panel="log-edit" data-bulk-delete-confirm="Hapus log edit yang dipilih?">
                @csrf
                @method('DELETE')
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm font-medium text-red-700">Centang log edit yang ingin dihapus.</p>
                    <button type="submit" class="brand-btn-danger">Hapus Dipilih</button>
                </div>
            </form>
        @endif
        </div>

        {{-- Datalists moved to the end of the section --}}
        <datalist id="daftar-rekomendasi-kolom">
            @foreach ($daftarKolom as $kolom)
                <option value="{{ $kolom }}"></option>
            @endforeach
        </datalist>

        <datalist id="daftar-rekomendasi-pelaku">
            @foreach ($daftarPelaku as $pelaku)
                <option value="{{ $pelaku['username'] }}" label="{{ $pelaku['username'] }} — {{ $pelaku['role'] }}"></option>
            @endforeach
        </datalist>

        <datalist id="daftar-rekomendasi-data-lama">
            @foreach ($daftarDataLama as $item)
                <option value="{{ $item }}"></option>
            @endforeach
        </datalist>

        <datalist id="daftar-rekomendasi-data-baru">
            @foreach ($daftarDataBaru as $item)
                <option value="{{ $item }}"></option>
            @endforeach
        </datalist>
    </section>
@endsection
