@extends('layouts.app')

@section('content')
    <section class="brand-card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Log Hapus Akun</h2>
            </div>
            <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('admin.akun.log-hapus.export.docx', request()->query()) }}" class="brand-btn-secondary">Export DOCX</a>
                @endif
                @if (auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('admin.akun.log-hapus.export.pdf', request()->query()) }}" class="brand-btn-secondary">Export PDF</a>
                @endif
                @if (auth()->user()->hasPermission('akun_log_hapus.manage'))
                    <form method="POST" action="{{ route('admin.akun.log-hapus.pulihkan-semua') }}">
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

        @if ($errors->has('akun'))
            <div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $errors->first('akun') }}</div>
        @endif

        <form method="GET" action="{{ route('admin.akun.log-hapus') }}" class="mt-6 filter-panel p-8" data-auto-filter-target="#admin-log-hapus-table-area">
            <div class="grid gap-6">
                <div class="grid gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Cari Akun</span>
                        <div class="filter-search relative">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="admin-log-hapus-akun-search" type="text" name="cari" value="{{ request('cari') }}" data-rich-autocomplete="daftar-rekomendasi-admin-log-hapus-akun" class="filter-search__input pr-4" placeholder="Cari username..." autocomplete="off">
                        </div>
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Cari Pelaku</span>
                        <div class="filter-search relative">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="admin-log-hapus-pelaku-search" type="text" name="pelaku" value="{{ request('pelaku') }}" data-rich-autocomplete="daftar-rekomendasi-admin-log-hapus-pelaku" class="filter-search__input pr-4" placeholder="Cari pelaku..." autocomplete="off">
                        </div>
                    </label>
                </div>

                <datalist id="daftar-rekomendasi-admin-log-hapus-akun">
                    @foreach ($daftarAkun as $a)
                        <option value="{{ $a->username }}" label="{{ $a->username }} — {{ $a->role }}"></option>
                    @endforeach
                </datalist>

                <datalist id="daftar-rekomendasi-admin-log-hapus-pelaku">
                    @foreach ($daftarPelaku as $p)
                        <option value="{{ $p->username }}" label="{{ $p->username }} — {{ $p->role }}"></option>
                    @endforeach
                </datalist>

                <div class="flex flex-col gap-3 w-full">
                    <span class="filter-field__label">Role Akun</span>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 w-full text-sm text-slate-700">
                        @foreach ($roles as $role)
                            <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                                <input type="checkbox" name="role_id[]" value="{{ $role->id }}" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ $roleDipilih->contains($role->id) ? 'checked' : '' }}>
                                <span>{{ $role->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="grid gap-6 md:grid-cols-2 border-t border-gray-200 pt-4">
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
                    <div class="filter-toolbar__actions w-full">
                        <a href="{{ route('admin.akun.log-hapus') }}" class="brand-btn-reset w-full">Reset</a>
                    </div>
                </div>
            </div>
        </form>

        <div id="admin-log-hapus-table-area" class="mt-6">
            <div class="brand-table-wrap">
                <table class="brand-table">
                <thead class="brand-thead">
                    <tr>
                        @if (auth()->user()->hasPermission('akun_log_hapus.manage'))
                            <th class="hidden" data-bulk-check-cell="admin-log-hapus"><input type="checkbox" data-bulk-check-all="admin-log-hapus"></th>
                        @endif
                        <th>No</th>
                        <th>Waktu</th>
                        <th>Akun</th>
                        <th>Role</th>
                        <th>Pelaku</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($data as $item)
                        <tr>
                            @if (auth()->user()->hasPermission('akun_log_hapus.manage'))
                                <td class="hidden" data-bulk-check-cell="admin-log-hapus"><input type="checkbox" name="ids[]" value="{{ $item->id }}" form="admin-log-hapus-bulk-delete-form" data-bulk-check-item="admin-log-hapus"></td>
                            @endif
                            <td>{{ $loop->iteration }}</td>
                            <td class="whitespace-nowrap text-slate-500">{{ optional($item->created_at)->format('d/m/Y H:i') }}</td>
                            <td class="font-medium text-slate-900">{{ $item->nama_data }}</td>
                            <td>{{ $item->target_role_label ?? '-' }}</td>
                            <td>{{ $item->user?->username ?? '-' }}</td>
                            <td>
                                <div class="table-actions">
                                    <form method="POST" action="{{ route('admin.akun.pulihkan', $item->data_id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="table-action table-action--primary">Pulihkan</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.akun.hapus-permanen', $item->data_id) }}" data-confirm-message="Hapus permanen akun ini? Data tidak bisa dipulihkan lagi.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="table-action table-action--danger">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ auth()->user()->hasPermission('akun_log_hapus.manage') ? 7 : 6 }}" class="px-4 py-6 text-center text-slate-500">Belum ada log hapus akun.</td></tr>
                    @endforelse
                </tbody>
                </table>
            </div>
        @if (auth()->user()->hasPermission('akun_log_hapus.manage'))
            <div data-table-toolbar-extra class="flex gap-2">
                <button type="button" class="table-truncate-toolbar__button" data-bulk-action-toggle="admin-log-hapus" data-bulk-action-target="#admin-log-hapus-bulk-restore-panel" data-bulk-action-open-text="Batal Pulihkan Massal" data-bulk-action-closed-text="Pulihkan Massal">Pulihkan Massal</button>
                <button type="button" class="table-truncate-toolbar__button table-truncate-toolbar__button--danger" data-bulk-action-toggle="admin-log-hapus" data-bulk-action-target="#admin-log-hapus-bulk-delete-panel" data-bulk-action-open-text="Batal Hapus Massal" data-bulk-action-closed-text="Hapus Massal">Hapus Massal</button>
            </div>
            <div id="admin-log-hapus-bulk-restore-panel" class="mt-4 hidden rounded-2xl border border-emerald-100 bg-emerald-50 px-4 py-3" data-bulk-action-panel="admin-log-hapus">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm font-medium text-emerald-700">Centang log hapus akun yang ingin dipulihkan. Ini akan mengembalikan akun jika masih bisa dipulihkan.</p>
                    <form method="POST" action="{{ route('admin.akun.log-hapus.pulihkan-massal') }}" onsubmit="return window.submitBulkCheckedIds?.(this, 'admin-log-hapus');">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="brand-btn-primary">Pulihkan Dipilih</button>
                    </form>
                </div>
            </div>
            <div id="admin-log-hapus-bulk-delete-panel" class="mt-4 hidden rounded-2xl border border-red-100 bg-red-50 px-4 py-3" data-bulk-action-panel="admin-log-hapus">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm font-medium text-red-700">Centang log hapus akun yang ingin dihapus.</p>
                    <form id="admin-log-hapus-bulk-delete-form" method="POST" action="{{ route('admin.akun.log-hapus.hapus-massal') }}" data-bulk-delete-confirm="Hapus log hapus akun yang dipilih? Ini hanya menghapus catatan log, bukan akun.">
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
            const area = document.getElementById('admin-log-hapus-table-area');
            if (!area) return;

            const isVisible = (checkbox) => {
                const row = checkbox.closest('tr');
                return !row || row.style.display !== 'none';
            };

            const attachVisibleIds = (form) => {
                form.querySelectorAll('input[name="visible_ids[]"]').forEach((input) => input.remove());
                area.querySelectorAll('[data-bulk-check-item="admin-log-hapus"]').forEach((checkbox) => {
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

            document.querySelectorAll('#admin-log-hapus-bulk-restore-panel form, #admin-log-hapus-bulk-delete-panel form').forEach((form) => {
                form.addEventListener('submit', function () {
                    attachVisibleIds(form);
                });
            });
        });
    </script>
@endsection
