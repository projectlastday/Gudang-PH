<div class="brand-card {{ $wrapperClass ?? '' }}">
    <div class="mb-6 flex items-center justify-between gap-4">
        <h2 class="text-lg font-semibold text-slate-900">Tambah Akun Baru</h2>
        <div class="flex items-center gap-2">
            @if (!($isInline ?? false))
                <a href="{{ route('admin.akun.index') }}" class="brand-btn-secondary">Kembali</a>
            @endif
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.akun.simpan') }}" method="POST" class="space-y-6">
        @csrf

        <div class="mb-6 rounded-xl border border-blue-200 bg-blue-50 px-4 py-4 flex items-start gap-3">
            <svg class="h-5 w-5 text-blue-500 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div class="text-sm text-blue-800">
                <p class="font-bold">Info Aktivasi:</p>
                <p class="mt-1">Password default akun baru sama dengan <b>username</b>.</p>
            </div>
        </div>

        <div class="grid gap-6">
            <div class="grid gap-6 md:grid-cols-2">
                <label class="flex flex-col gap-[6px]">
                    <span class="filter-field__label">Username</span>
                    <input
                        type="text"
                        name="username"
                        value="{{ old('username') }}"
                        class="brand-input w-full bg-slate-50"
                        placeholder="Masukkan username..."
                        required
                        autofocus
                    >
                </label>

                <label class="flex flex-col gap-[6px]">
                    <span class="filter-field__label">Role</span>
                    <select name="role_id" class="brand-input w-full bg-slate-50" required>
                        <option value="" disabled {{ old('role_id') ? '' : 'selected' }}>Pilih Role...</option>
                        @foreach (($selectableRoles ?? $roles) as $role)
                            <option value="{{ $role->id }}" {{ (string) old('role_id') === (string) $role->id ? 'selected' : '' }}>{{ $role->name }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <label class="flex flex-col gap-[6px]">
                    <span class="filter-field__label">Ruangan Utama</span>
                    <select name="ruangan_utama_id" class="brand-input w-full bg-slate-50" data-ruangan-primary-select>
                        <option value="">Belum dipilih</option>
                        @foreach (($ruanganUtamaList ?? $ruanganList ?? collect()) as $ruangan)
                            <option value="{{ $ruangan->id }}" {{ (string) old('ruangan_utama_id', $ruanganTerpilih->id ?? '') === (string) $ruangan->id ? 'selected' : '' }}>{{ $ruangan->nama_ruangan }}</option>
                        @endforeach
                    </select>
                </label>

                <div class="flex flex-col gap-[6px]" data-ruangan-secondary-picker>
                    <span class="filter-field__label">Ruangan Secondary</span>
                    <div class="secondary-room-selected" data-ruangan-secondary-summary>Pilih ruangan secondary...</div>
                    <div class="secondary-room-picker">
                        @foreach (($ruanganList ?? collect()) as $ruangan)
                            @php($secondaryChecked = in_array((string) $ruangan->id, array_map('strval', old('ruangan_secondary_ids', [])), true))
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
            </div>
        </div>

        <div class="grid grid-cols-1 gap-2 border-t border-gray-100 pt-4 sm:grid-cols-2">
            <button type="submit" class="brand-btn-primary w-full">Simpan Akun</button>
            <button type="submit" name="aksi_lanjut" value="tambah_ruangan" class="brand-btn-continue w-full">Simpan + Tambah Ruangan</button>
        </div>
    </form>
</div>
