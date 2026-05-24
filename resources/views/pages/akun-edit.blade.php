@extends('layouts.app')

@section('content')
    <section class="brand-card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Log Modifikasi Akun</h2>
            </div>
            <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('akun.edit.export.docx', request()->query()) }}" class="brand-btn-secondary">Export DOCX</a>
                @endif
                @if (auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('akun.edit.export.pdf', request()->query()) }}" class="brand-btn-secondary">Export PDF</a>
                @endif
            </div>
        </div>

        @if (session('success'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
        @endif

        <form method="GET" action="{{ route('akun.edit') }}" class="mt-6 filter-panel" data-auto-filter-target="#akun-edit-history-table-area">
            <div class="grid grid-cols-1 gap-4">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Target Akun</span>
                        <div class="filter-search relative">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="akun-riwayat-target" type="text" name="target" value="{{ request('target') }}" data-rich-autocomplete="daftar-rekomendasi-akun-edit-target" class="filter-search__input pr-4" placeholder="Cari username target..." autocomplete="off">
                        </div>
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Pelaku</span>
                        <div class="filter-search relative">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="akun-riwayat-pelaku" type="text" name="pelaku" value="{{ request('pelaku') }}" data-rich-autocomplete="daftar-rekomendasi-akun-edit-pelaku" class="filter-search__input pr-4" placeholder="Cari username pelaku..." autocomplete="off">
                        </div>
                    </label>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Kolom</span>
                        <div class="filter-search relative">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="akun-riwayat-kolom" type="text" name="kolom" value="{{ request('kolom') }}" data-rich-autocomplete="daftar-rekomendasi-akun-edit-kolom" class="filter-search__input pr-4" placeholder="Cari kolom..." autocomplete="off">
                        </div>
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Data Lama</span>
                        <div class="filter-search relative">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="akun-riwayat-data-lama" type="text" name="data_lama" value="{{ request('data_lama') }}" data-rich-autocomplete="daftar-rekomendasi-data-lama" class="filter-search__input pr-4" placeholder="Cari data lama..." autocomplete="off">
                        </div>
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Data Baru</span>
                        <div class="filter-search relative">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="akun-riwayat-data-baru" type="text" name="data_baru" value="{{ request('data_baru') }}" data-rich-autocomplete="daftar-rekomendasi-data-baru" class="filter-search__input pr-4" placeholder="Cari data baru..." autocomplete="off">
                        </div>
                    </label>
                </div>

                <datalist id="daftar-rekomendasi-akun-edit-target">
                    @foreach ($daftarTarget as $target)
                        <option value="{{ $target }}"></option>
                    @endforeach
                </datalist>

                <datalist id="daftar-rekomendasi-akun-edit-kolom">
                    @foreach ($daftarKolom as $kolom)
                        <option value="{{ $kolom }}"></option>
                    @endforeach
                </datalist>

                <datalist id="daftar-rekomendasi-data-lama">
                    @foreach ($daftarDataLama as $data)
                        <option value="{{ $data }}"></option>
                    @endforeach
                </datalist>

                <datalist id="daftar-rekomendasi-data-baru">
                    @foreach ($daftarDataBaru as $data)
                        <option value="{{ $data }}"></option>
                    @endforeach
                </datalist>

                <datalist id="daftar-rekomendasi-akun-edit-pelaku">
                    @foreach ($daftarPelaku as $p)
                        <option value="{{ $p->username }}" label="{{ $p->username }} — {{ $p->role }}"></option>
                    @endforeach
                </datalist>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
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
                        <a href="{{ route('akun.edit') }}" class="brand-btn-reset">Reset</a>
                    </div>
                </div>
            </div>
        </form>

        <div id="akun-edit-history-table-area" class="mt-6">
            <div class="brand-table-wrap">
                <table class="brand-table">
                    <thead class="brand-thead">
                        <tr>
                            @if (auth()->user()->hasPermission('akun_log_modifikasi.view'))
                                <th class="hidden px-4 py-3" data-bulk-check-cell="akun-edit"><input type="checkbox" data-bulk-check-all="akun-edit"></th>
                            @endif
                            <th class="px-4 py-3">No</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Target</th>
                            <th class="px-4 py-3">User</th>
                            <th class="px-4 py-3">Kolom</th>
                            <th class="px-4 py-3">Data Lama</th>
                            <th class="px-4 py-3">Data Baru</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($auditLogs as $log)
                            <tr>
                                @if (auth()->user()->hasPermission('akun_log_modifikasi.view'))
                                    <td class="hidden px-4 py-3" data-bulk-check-cell="akun-edit"><input type="checkbox" name="ids[]" value="{{ $log->id }}" form="akun-edit-bulk-delete-form" data-bulk-check-item="akun-edit"></td>
                                @endif
                                <td class="px-4 py-3 text-slate-500">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ optional($log->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3 text-slate-700 font-medium">{{ $log->nama_data ?: '-' }}</td>
                                <td class="px-4 py-3 text-slate-700 font-medium">{{ $log->user?->username ?? '-' }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $log->kolom ?: '-' }}</td>
                                <td class="px-4 py-3">
                                    @if($log->kolom === 'Password' || $log->kolom === 'Google ID')
                                        <span class="inline-flex rounded-full bg-slate-50 px-3 py-1 text-slate-400">********</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-red-50 px-3 py-1 text-red-600">{{ $log->data_lama ?: '-' }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($log->kolom === 'Password' || $log->kolom === 'Google ID')
                                        <span class="inline-flex rounded-full bg-slate-50 px-3 py-1 text-slate-400">********</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-emerald-600">{{ $log->data_baru ?: '-' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ auth()->user()->hasPermission('akun_log_modifikasi.view') ? 8 : 7 }}" class="px-4 py-6 text-center text-slate-500">Belum ada log modifikasi akun.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if (auth()->user()->hasPermission('akun_log_modifikasi.view'))
                <div data-table-toolbar-extra>
                    <button type="button" class="table-truncate-toolbar__button table-truncate-toolbar__button--danger" data-bulk-toggle="akun-edit" data-bulk-open-text="Batal Hapus Massal" data-bulk-closed-text="Hapus Massal">Hapus Massal</button>
                </div>
                <form id="akun-edit-bulk-delete-form" method="POST" action="{{ route('akun.edit.hapus-massal') }}" class="mt-4 hidden rounded-2xl border border-red-100 bg-red-50 px-4 py-3" data-bulk-delete-panel="akun-edit" data-bulk-delete-confirm="Hapus log modifikasi akun yang dipilih?">
                    @csrf
                    @method('DELETE')
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="text-sm font-medium text-red-700">Centang log modifikasi yang ingin dihapus.</p>
                        <button type="submit" class="brand-btn-danger">Hapus Dipilih</button>
                    </div>
                </form>
            @endif
        </div>
    </section>
@endsection
