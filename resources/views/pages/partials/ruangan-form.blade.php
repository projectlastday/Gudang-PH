<div class="brand-card {{ $wrapperClass ?? '' }}">
    <div class="mb-6 flex items-center justify-between gap-4">
        <h2 class="text-lg font-semibold text-slate-900">Tambah Ruangan</h2>
        <div class="flex items-center gap-2">
            @if (!($isInline ?? false))
                <a href="{{ route('ruangan') }}" class="brand-btn-secondary">Kembali</a>
            @endif
        </div>
    </div>

    <form action="{{ route('ruangan.simpan') }}" method="POST" class="grid gap-6">
        @csrf

        <div class="grid gap-6 md:grid-cols-2">
            <label class="flex flex-col gap-[6px] md:col-span-2">
                <span class="filter-field__label">Nama Ruangan</span>
                <input type="text" name="nama_ruangan" value="{{ old('nama_ruangan') }}" class="brand-input w-full bg-slate-50" placeholder="Contoh: Lab Komputer / Kelas 10" required>
                @error('nama_ruangan')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            </label>

            <label class="flex flex-col gap-[6px]">
                <span class="filter-field__label">Tipe Ruangan</span>
                <select name="tipe_ruangan" class="brand-input w-full bg-slate-50" required>
                    <option value="" disabled {{ old('tipe_ruangan') ? '' : 'selected' }}>Pilih tipe...</option>
                    @foreach ($tipeOptions as $value => $label)
                        <option value="{{ $value }}" {{ old('tipe_ruangan') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @error('tipe_ruangan')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            </label>

            <label class="flex flex-col gap-[6px]">
                <span class="filter-field__label">PIC Utama</span>
                <div class="relative">
                    <input type="text"
                           name="pic_user_name_display"
                           id="pic_user_name_display"
                           data-rich-autocomplete="pic_user_id_list"
                           data-empty-message="Akun tidak ditemukan."
                           data-ruangan-pic-display
                           class="brand-input w-full bg-slate-50"
                           placeholder="Belum dipilih"
                           value="{{ old('pic_user_name_display', $picTerpilih->username ?? '') }}"
                           autocomplete="off">
                    <input type="hidden" name="pic_user_id" id="pic_user_id_hidden" data-ruangan-pic-hidden data-ruangan-primary-select value="{{ old('pic_user_id', $picTerpilih->id ?? '') }}">
                    <datalist id="pic_user_id_list" data-ruangan-pic-list>
                        <option value="">Belum dipilih</option>
                        @foreach ($picList as $pic)
                            <option value="{{ $pic->username }}" data-id="{{ $pic->id }}" label="{{ $pic->username }} — {{ $pic->roleLabel() }}"></option>
                        @endforeach
                    </datalist>
                </div>
                @error('pic_user_id')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            </label>

            <div class="flex flex-col gap-[6px] md:col-span-2" data-ruangan-secondary-picker>
                <span class="filter-field__label">PIC Secondary</span>
                <div class="secondary-room-selected" data-ruangan-secondary-summary>Pilih PIC secondary...</div>
                <div class="secondary-room-picker">
                    @php($oldSecondaryPic = array_map('strval', old('secondary_user_ids', [])))
                    @foreach (($picSecondaryList ?? collect()) as $pic)
                        @php($secondaryChecked = in_array((string) $pic->id, $oldSecondaryPic, true))
                        <label class="secondary-room-option">
                            <input type="checkbox" name="secondary_user_ids[]" value="{{ $pic->id }}" data-ruangan-secondary-option {{ $secondaryChecked ? 'checked' : '' }}>
                            <span class="secondary-room-option__body">
                                <span class="secondary-room-option__check">✓</span>
                                <span class="secondary-room-option__text">
                                    <span class="secondary-room-option__name" data-ruangan-secondary-name>{{ $pic->username }}</span>
                                    <span class="secondary-room-option__meta">{{ $pic->roleLabel() }}</span>
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('secondary_user_ids')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                @error('secondary_user_ids.*')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <label class="flex flex-col gap-[6px] md:col-span-2">
                <span class="filter-field__label">Tanggal</span>
                <input type="text" name="tanggal" value="{{ old('tanggal', now()->timezone(config('app.timezone'))->format('Y-m-d H:i')) }}" class="brand-input w-full bg-slate-50" placeholder="YYYY-MM-DD HH:MM" required>
                @error('tanggal')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            </label>
        </div>

        <div class="mt-4 grid grid-cols-2 gap-2 border-t border-gray-100 pt-4">
            <button type="submit" class="brand-btn-primary w-full">Simpan Ruangan</button>
            <button type="submit" name="aksi_lanjut" value="tambah_akun" class="brand-btn-continue w-full">Simpan + Tambah Akun</button>
        </div>
    </form>
</div>
