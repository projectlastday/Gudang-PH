@extends('layouts.app')

@section('content')
    <section class="brand-card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Manajemen Akun</h2>
            </div>
            <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('admin.akun.export.docx', request()->query()) }}" class="brand-btn-secondary">Export DOCX</a>
                @endif
                @if (auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('admin.akun.export.pdf', request()->query()) }}" class="brand-btn-secondary">Export PDF</a>
                @endif
                @php($hasAdminAkunFormErrors = request()->boolean('open_form') || $errors->has('username') || $errors->has('role_id') || $errors->has('ruangan_id'))
                <button type="button" class="brand-btn-primary" data-toggle-target="#admin-akun-form-inline" data-toggle-open-text="Tutup Form Akun" data-toggle-closed-text="Tambah Akun" aria-expanded="{{ $hasAdminAkunFormErrors ? 'true' : 'false' }}" aria-controls="admin-akun-form-inline">Tambah Akun</button>
            </div>
        </div>

        @if (session('success'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
        @endif

        @if ($errors->has('akun'))
            <div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $errors->first('akun') }}</div>
        @endif

        <div id="admin-akun-form-inline" class="mt-6 {{ $hasAdminAkunFormErrors ? '' : 'hidden' }}" data-toggle-panel>
            @include('pages.partials.admin-akun-form', [
                'wrapperClass' => 'w-full max-w-none brand-card-soft-accent',
                'isInline' => true,
            ])
        </div>

        <form method="GET" action="{{ route('admin.akun.index') }}" class="mt-6 filter-panel" data-auto-filter-target="#admin-akun-table-area">
            <div class="grid grid-cols-1 gap-6">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Username</span>
                        <div class="filter-search relative">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="admin-akun-username-search" type="text" name="username" value="{{ request('username') }}" data-rich-autocomplete="daftar-rekomendasi-admin-akun-username" class="filter-search__input" placeholder="Cari username..." autocomplete="off">
                        </div>
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Pelaku</span>
                        <div class="filter-search relative">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="admin-akun-pelaku-search" type="text" name="pelaku" value="{{ request('pelaku') }}" data-rich-autocomplete="daftar-rekomendasi-admin-akun-pelaku" class="filter-search__input" placeholder="Cari pelaku..." autocomplete="off">
                        </div>
                    </label>
                </div>

                <div class="grid grid-cols-1 gap-6">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Email</span>
                        <div class="filter-search relative">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="admin-akun-email-search" type="text" name="email" value="{{ request('email') }}" data-rich-autocomplete="daftar-rekomendasi-admin-akun-email" class="filter-search__input" placeholder="Cari email..." autocomplete="off">
                        </div>
                    </label>
                </div>

                <datalist id="daftar-rekomendasi-admin-akun-username">
                    @foreach ($daftarUsername as $u)
                        <option value="{{ $u->username }}" label="{{ $u->username }} — {{ $u->role }}"></option>
                    @endforeach
                </datalist>

                <datalist id="daftar-rekomendasi-admin-akun-email">
                    @foreach ($daftarEmail as $email)
                        <option value="{{ $email }}"></option>
                    @endforeach
                </datalist>

                <datalist id="daftar-rekomendasi-admin-akun-pelaku">
                    @foreach ($daftarPelaku as $pelaku)
                        <option value="{{ $pelaku->username }}" label="{{ $pelaku->username }} — {{ $pelaku->role }}"></option>
                    @endforeach
                </datalist>

                <div class="flex flex-col gap-3 w-full">
                    <span class="filter-field__label">Role</span>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 w-full text-sm text-slate-700">
                        @foreach ($roles as $role)
                            <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                                <input type="checkbox" name="role_id[]" value="{{ $role->id }}" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ $roleDipilih->contains($role->id) ? 'checked' : '' }}>
                                <span>{{ $role->name }}</span>
                            </label>
                        @endforeach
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
                    <div class="filter-toolbar__actions w-full">
                        <a href="{{ route('admin.akun.index') }}" class="brand-btn-reset w-full">Reset</a>
                    </div>
                </div>
            </div>
        </form>

        <div id="admin-akun-table-area" class="mt-6">
            <div class="brand-table-wrap">
            <table class="brand-table">
                <thead class="brand-thead">
                    <tr>
                        <th class="hidden" data-bulk-check-cell="admin-akun"><input type="checkbox" data-bulk-check-all="admin-akun"></th>
                        <th>No</th>
                        <th>Dibuat</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Pelaku</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($akunList as $akun)
                        <tr>
                            <td class="hidden" data-bulk-check-cell="admin-akun"><input type="checkbox" name="ids[]" value="{{ $akun->id }}" form="admin-akun-bulk-delete-form" data-bulk-check-item="admin-akun" {{ $akun->id === auth()->id() ? 'disabled' : '' }}></td>
                            <td>{{ $loop->iteration }}</td>
                            <td class="whitespace-nowrap text-slate-500">{{ optional($akun->created_at)->format('d/m/Y H:i') }}</td>
                            <td class="font-medium text-slate-900">{{ $akun->username }}</td>
                            <td>{{ str_ends_with((string) $akun->email, '@pending.local') ? '-' : $akun->email }}</td>
                            <td>{{ $akun->roleLabel() }}</td>
                            <td class="text-slate-500">{{ $akun->creator?->username ?? '-' }}</td>
                            <td>
                                <a href="{{ route('admin.akun.detail', $akun->id) }}" class="table-action table-action--primary">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-6 text-center text-slate-500">Belum ada akun.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
            <div data-table-toolbar-extra>
                <button type="button" class="table-truncate-toolbar__button table-truncate-toolbar__button--danger" data-bulk-toggle="admin-akun" data-bulk-open-text="Batal Hapus Massal" data-bulk-closed-text="Hapus Massal">Hapus Massal</button>
            </div>
        </div>
        <form id="admin-akun-bulk-delete-form" method="POST" action="{{ route('admin.akun.hapus-massal') }}" class="mt-4 hidden rounded-2xl border border-red-100 bg-red-50 px-4 py-3" data-bulk-delete-panel="admin-akun" data-bulk-delete-confirm="Hapus akun yang dipilih? Akun aktif akan masuk ke Log Hapus Akun dan bisa dipulihkan.">
            @csrf
            @method('DELETE')
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm font-medium text-red-700">Centang akun yang ingin dihapus. Akun sendiri tidak bisa dipilih.</p>
                <button type="submit" class="brand-btn-danger">Hapus Dipilih</button>
            </div>
        </form>
    </section>
@endsection
