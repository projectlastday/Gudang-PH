@extends('layouts.app')

@section('content')
    <section class="brand-card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold">Log Hapus</h2>
            </div>
            <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('log-hapus.export.docx', request()->query()) }}" class="brand-btn-secondary">Export DOCX</a>
                @endif
                @if (auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('log-hapus.export.pdf', request()->query()) }}" class="brand-btn-secondary">Export PDF</a>
                @endif
                @if (auth()->user()->hasPermission('log_hapus.manage'))
                    <form method="POST" action="{{ route('log-hapus.pulihkan-semua') }}" data-confirm-message="Pulihkan semua data yang bisa dipulihkan? Stok akan disesuaikan kembali jika diperlukan.">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="brand-btn-primary">Pulihkan Semua</button>
                    </form>
                @endif
            </div>
        </div>

        @if (session('success'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
        @endif

        @if (!empty($detailLog))
            <div class="mt-6 flex justify-end">
                <a href="{{ route('log-hapus', request()->except('detail_log')) }}" class="brand-btn-secondary">Tutup Detail</a>
            </div>
            <div class="log-hapus-detail-wrap">
                @include('pages.partials.log-hapus-detail-content', [
                    'detailLog' => $detailLog,
                    'detailPayload' => $detailPayload ?? [],
                ])
            </div>
        @endif

        <form method="GET" action="{{ route('log-hapus') }}" class="mt-6 filter-panel" data-auto-filter-target="#log-hapus-table-area">
            <div class="grid grid-cols-1 gap-6">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Cari Data</span>
                        <div class="relative">
                            <div class="filter-search">
                                <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7"></circle>
                                    <path d="M20 20l-3.5-3.5"></path>
                                </svg>
                                <input id="filter-data" type="text" name="data" value="{{ request('data') }}" data-rich-autocomplete="daftar-rekomendasi-data" class="filter-search__input pr-4" placeholder="Cari data..." autocomplete="off">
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

                <div class="grid grid-cols-1 gap-6">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Cari Catatan</span>
                        <div class="relative">
                            <div class="filter-search">
                                <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7"></circle>
                                    <path d="M20 20l-3.5-3.5"></path>
                                </svg>
                                <input id="filter-catatan" type="text" name="catatan" value="{{ request('catatan') }}" data-rich-autocomplete="daftar-rekomendasi-catatan" class="filter-search__input pr-4" placeholder="Cari catatan..." autocomplete="off">
                            </div>
                        </div>
                    </label>
                </div>

                <datalist id="daftar-rekomendasi-data">
                    @foreach ($daftarData as $item)
                        <option value="{{ $item['nama'] }}" label="{{ $item['nama'] }} — {{ $item['tipe'] }}"></option>
                    @endforeach
                </datalist>

                <datalist id="daftar-rekomendasi-catatan">
                    @foreach ($daftarCatatan as $catatan)
                        <option value="{{ $catatan }}"></option>
                    @endforeach
                </datalist>

                <datalist id="daftar-rekomendasi-pelaku">
                    @foreach ($daftarPelaku as $pelaku)
                        <option value="{{ $pelaku['username'] }}" label="{{ $pelaku['username'] }} — {{ $pelaku['role'] }}"></option>
                    @endforeach
                </datalist>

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
                    <div class="filter-toolbar__sort">
                        <div class="grid gap-1">
                            <span class="filter-field__label">Urutkan</span>
                            <div class="flex flex-wrap gap-2">
                                <button type="submit" name="arah" value="desc" class="table-action {{ request('arah', 'desc') === 'desc' ? 'table-action--primary' : 'table-action--neutral' }}">Terbaru</button>
                                <button type="submit" name="arah" value="asc" class="table-action {{ request('arah') === 'asc' ? 'table-action--primary' : 'table-action--neutral' }}">Terlama</button>
                            </div>
                        </div>
                    </div>
                    <div class="filter-toolbar__actions">
                        <a href="{{ route('log-hapus') }}" class="brand-btn-reset">Reset</a>
                    </div>
                </div>
            </div>
        </form>

        <div id="log-hapus-table-area" class="mt-6">
            <div class="brand-table-wrap">
            <table class="brand-table">
                <thead class="brand-thead">
                    <tr>
                        @if (auth()->user()->hasPermission('log_hapus.manage'))
                            <th class="hidden px-4 py-3" data-bulk-check-cell="log-hapus"><input type="checkbox" data-bulk-check-all="log-hapus"></th>
                        @endif
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Pelaku</th>
                        <th class="px-4 py-3">Tipe</th>
                        <th class="px-4 py-3">Data</th>
                        <th class="px-4 py-3">Catatan</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($data as $item)
                        <tr>
                            @if (auth()->user()->hasPermission('log_hapus.manage'))
                                <td class="hidden px-4 py-3" data-bulk-check-cell="log-hapus"><input type="checkbox" name="ids[]" value="{{ $item->id }}" form="log-hapus-bulk-delete-form" data-bulk-check-item="log-hapus"></td>
                            @endif
                            <td class="px-4 py-3 text-slate-500">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ optional($item->created_at)->format('Y-m-d H:i') }}</td>
                            <td class="px-4 py-3 text-slate-700 font-medium">{{ $item->user?->username ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ str($item->nama_tabel)->replace('_', ' ')->title() }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $item->nama_data }}</td>
                            <td class="px-4 py-3 text-sm text-slate-600">{{ $item->catatan ?: '-' }}</td>
                            <td class="px-4 py-3">
                                @if (($detailLogId ?? 0) === $item->id)
                                    <a href="{{ route('log-hapus', request()->except('detail_log')) }}" class="table-action table-action--neutral">Tutup</a>
                                @else
                                    <a href="{{ route('log-hapus', array_merge(request()->query(), ['detail_log' => $item->id])) }}" class="table-action table-action--neutral">Detail</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ auth()->user()->hasPermission('log_hapus.manage') ? 8 : 7 }}" class="px-4 py-6 text-center text-slate-500">Belum ada log hapus.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        @if (auth()->user()->hasPermission('log_hapus.manage'))
            <div data-table-toolbar-extra class="flex gap-2">
                <button type="button" class="table-truncate-toolbar__button" data-bulk-action-toggle="log-hapus" data-bulk-action-target="#log-hapus-bulk-restore-panel" data-bulk-action-open-text="Batal Pulihkan Massal" data-bulk-action-closed-text="Pulihkan Massal">Pulihkan Massal</button>
                <button type="button" class="table-truncate-toolbar__button table-truncate-toolbar__button--danger" data-bulk-action-toggle="log-hapus" data-bulk-action-target="#log-hapus-bulk-delete-panel" data-bulk-action-open-text="Batal Hapus Massal" data-bulk-action-closed-text="Hapus Massal">Hapus Massal</button>
            </div>
            <div id="log-hapus-bulk-restore-panel" class="mt-4 hidden rounded-2xl border border-emerald-100 bg-emerald-50 px-4 py-3" data-bulk-action-panel="log-hapus">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm font-medium text-emerald-700">Centang log hapus yang ingin dipulihkan. Ini akan mengembalikan data jika masih bisa dipulihkan.</p>
                    <form method="POST" action="{{ route('log-hapus.pulihkan-massal') }}" onsubmit="return window.submitBulkCheckedIds?.(this, 'log-hapus');">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="brand-btn-primary">Pulihkan Dipilih</button>
                    </form>
                </div>
            </div>
            <div id="log-hapus-bulk-delete-panel" class="mt-4 hidden rounded-2xl border border-red-100 bg-red-50 px-4 py-3" data-bulk-action-panel="log-hapus">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm font-medium text-red-700">Centang log hapus yang ingin dihapus.</p>
                    <form id="log-hapus-bulk-delete-form" method="POST" action="{{ route('log-hapus.hapus-log-massal') }}" data-bulk-delete-confirm="Hapus permanen data yang dipilih dari Log Hapus? Ini akan menghapus data asli jika masih ada, bukan hanya catatan log.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="brand-btn-danger">Hapus Dipilih</button>
                    </form>
                </div>
            </div>
        @endif
        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const area = document.getElementById('log-hapus-table-area');
            if (!area) return;

            const isVisible = (checkbox) => {
                const row = checkbox.closest('tr');
                return !row || row.style.display !== 'none';
            };

            const attachVisibleIds = (form) => {
                form.querySelectorAll('input[name="visible_ids[]"]').forEach((input) => input.remove());
                area.querySelectorAll('[data-bulk-check-item="log-hapus"]').forEach((checkbox) => {
                    if (!isVisible(checkbox)) checkbox.checked = false;
                    if (isVisible(checkbox) && !checkbox.disabled) {
                        const hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.name = 'visible_ids[]';
                        hidden.value = checkbox.value;
                        form.appendChild(hidden);
                    }
                });
            };

            document.querySelectorAll('#log-hapus-bulk-restore-panel form, #log-hapus-bulk-delete-panel form').forEach((form) => {
                form.addEventListener('submit', function () {
                    attachVisibleIds(form);
                });
            });
        });
    </script>
@endsection
