@extends('layouts.app')

@section('content')
    <section class="mx-auto grid max-w-3xl gap-5">
        <div class="brand-card">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Detail Akun</h2>
                </div>
                <a href="{{ route('admin.akun.index') }}" class="brand-btn-secondary">Kembali</a>
            </div>

            @if (session('success'))
                <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
            @endif

            @if ($errors->any())
                <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $errors->first() }}</div>
            @endif

            <div class="mt-6 grid gap-5">
                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-5 py-4">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Akun</p>
                            <h3 class="mt-1 text-xl font-semibold text-slate-900">{{ $akun->username }}</h3>
                            <p class="mt-1 text-sm text-slate-500">Role {{ $akun->roleLabel() }}</p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <span class="inline-flex items-center rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700">
                                {{ $akun->google_id ? 'Google Terhubung' : 'Google Belum Terhubung' }}
                            </span>
                            <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold {{ $akun->needsOnboarding() ? 'border-amber-200 bg-amber-50 text-amber-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700' }}">
                                {{ $akun->needsOnboarding() ? 'Perlu Aktivasi' : 'Sudah Aktif' }}
                            </span>
                        </div>
                    </div>
                </div>

                <dl class="grid gap-4 md:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Username</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $akun->username }}</dd>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Role</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $akun->roleLabel() }}</dd>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Email</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ str_ends_with((string) $akun->email, '@pending.local') ? '-' : $akun->email }}</dd>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ruangan Utama</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $akun->ruangan?->nama_ruangan ?? '-' }}</dd>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 md:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ruangan Secondary</dt>
                        @php($secondaryRuangan = $akun->ruanganLinks->reject(fn ($ruanganLink) => (bool) ($ruanganLink->pivot->utama ?? false)))
                        @forelse ($secondaryRuangan as $ruanganLink)
                            <dd class="mt-1 font-medium text-slate-900">
                                {{ $ruanganLink->nama_ruangan }}
                                <span class="ml-2 inline-flex items-center rounded-full border border-slate-200 bg-white px-2 py-0.5 text-xs font-medium text-slate-600">Secondary</span>
                            </dd>
                        @empty
                            <dd class="mt-1 font-medium text-slate-500">Tidak ada ruangan secondary.</dd>
                        @endforelse
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status Aktivasi</dt>
                        <dd class="mt-1 font-medium {{ $akun->needsOnboarding() ? 'text-amber-700' : 'text-emerald-700' }}">{{ $akun->needsOnboarding() ? 'Belum selesai aktivasi' : 'Aktif' }}</dd>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Dibuat</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ optional($akun->created_at)->format('d/m/Y H:i') }}</dd>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pelaku (Pembuat)</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $akun->creator?->username ?? '-' }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        @if ($canEditRole)
        <div class="brand-card">
            <h3 class="text-base font-semibold text-slate-900">Ubah Role Akun</h3>

            <form method="POST" action="{{ route('admin.akun.role.update', $akun->id) }}" class="mt-5 grid gap-4 md:grid-cols-[minmax(0,1fr)_auto] md:items-end">
                @csrf
                @method('PATCH')
                <label class="flex flex-col gap-[6px] min-w-0">
                    <span class="filter-field__label">Pilih Role Baru</span>
                    <select name="role_id" class="brand-input w-full bg-slate-50" required>
                        <option value="" disabled>Pilih Role...</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}" {{ (string) old('role_id', $akun->id_role) === (string) $role->id ? 'selected' : '' }}>{{ $role->name }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="brand-btn-primary h-[42px] w-full md:w-auto">Simpan Role</button>
            </form>
        </div>
        @endif

        <div class="brand-card">
            <h3 class="text-base font-semibold text-slate-900">Ubah Ruangan Akun</h3>

            <form method="POST" action="{{ route('admin.akun.ruangan.update', $akun->id) }}" class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)] lg:items-start">
                @csrf
                @method('PATCH')
                <label class="flex flex-col gap-[6px] lg:sticky lg:top-0">
                    <span class="filter-field__label">Ruangan Utama</span>
                    <select name="ruangan_utama_id" class="brand-input w-full bg-slate-50" data-ruangan-primary-select>
                        <option value="">Belum dipilih</option>
                        @foreach (($ruanganUtamaList ?? $ruanganList ?? collect()) as $ruangan)
                            <option value="{{ $ruangan->id }}" {{ (string) old('ruangan_utama_id', $akun->primaryRuanganLink()?->id) === (string) $ruangan->id ? 'selected' : '' }}>{{ $ruangan->nama_ruangan }}</option>
                        @endforeach
                    </select>
                </label>

                <div class="flex flex-col gap-[6px]" data-ruangan-secondary-picker>
                    <span class="filter-field__label">Ruangan Secondary</span>
                    @php($secondaryIds = old('ruangan_secondary_ids', $akun->ruanganLinks->reject(fn ($ruanganLink) => (bool) ($ruanganLink->pivot->utama ?? false))->pluck('id')->all()))
                    <div class="secondary-room-selected" data-ruangan-secondary-summary>Pilih ruangan secondary...</div>
                    <div class="secondary-room-picker secondary-room-picker--compact">
                        @foreach (($ruanganList ?? collect()) as $ruangan)
                            @php($secondaryChecked = in_array((string) $ruangan->id, array_map('strval', $secondaryIds), true))
                            <label class="secondary-room-option">
                                <input type="checkbox" name="ruangan_secondary_ids[]" value="{{ $ruangan->id }}" data-ruangan-secondary-option {{ $secondaryChecked ? 'checked' : '' }}>
                                <span class="secondary-room-option__body">
                                    <span class="secondary-room-option__check">✓</span>
                                    <span class="secondary-room-option__text">
                                        <span class="secondary-room-option__name" data-ruangan-secondary-name>{{ $ruangan->nama_ruangan }}</span>
                                        <span class="secondary-room-option__meta">Secondary</span>
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="lg:col-span-2">
                    <button type="submit" class="brand-btn-primary w-full">Simpan Ruangan</button>
                </div>
            </form>
        </div>

        <div class="brand-card">
            <h3 class="text-base font-semibold text-slate-900">Reset Credential</h3>
            <p class="mt-1 text-sm text-slate-500">Reset akan mempertahankan username dan role. Password baru menjadi <strong>username</strong>, email direset, status menjadi <strong>Perlu Aktivasi</strong>, dan koneksi Google dihapus.</p>

            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                <form method="POST" action="{{ route('admin.akun.reset', $akun->id) }}" data-confirm-message="Reset credential akun ini?" class="w-full">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="brand-btn-primary w-full">Reset Credential</button>
                </form>

                <form method="POST" action="{{ route('admin.akun.hapus', $akun->id) }}" data-confirm-message="Hapus akun ini?" class="w-full">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="brand-btn-danger w-full">Hapus Akun</button>
                </form>
            </div>
        </div>
    </section>
@endsection
