@extends('layouts.app')

@section('content')
    <section class="grid gap-6">


        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <h2 class="text-xl font-bold text-slate-900">Pengaturan Website</h2>
            <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('admin.website-settings.export.docx') }}" class="brand-btn-secondary">Export Hak Akses DOCX</a>
                @endif
                @if (auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('admin.website-settings.export.pdf') }}" class="brand-btn-secondary">Export Hak Akses PDF</a>
                @endif
            </div>
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        @if (session('info'))
            <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm font-medium text-blue-700">
                {{ session('info') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <div class="brand-card">
                <div class="flex flex-col gap-2">
                    <h3 class="text-lg font-semibold text-slate-900">Identitas Sistem</h3>
                </div>

                <form method="POST" action="{{ route('admin.website-settings.identity.update') }}" class="mt-6 grid grid-cols-1 gap-4">
                    @csrf

                    <label class="grid grid-cols-1 gap-2">
                        <span class="filter-field__label">Nama Sistem</span>
                        <input type="text" name="nama_sistem" value="{{ old('nama_sistem', $setting->nama_sistem ?: 'Gudang PH') }}" class="brand-input w-full bg-slate-50">
                    </label>

                    <label class="grid grid-cols-1 gap-2">
                        <span class="filter-field__label">Nama Sekolah / Unit</span>
                        <input type="text" name="nama_sekolah" value="{{ old('nama_sekolah', $setting->nama_sekolah ?: 'Sekolah Permata Harapan') }}" class="brand-input w-full bg-slate-50">
                    </label>

                    <div class="flex">
                        <button type="submit" class="brand-btn-primary w-full justify-center">Simpan Identitas</button>
                    </div>
                </form>
            </div>

            <div class="brand-card">
                <div class="flex flex-col gap-2">
                    <h3 class="text-lg font-semibold text-slate-900">Logo Sistem</h3>
                </div>

                <form method="POST" action="{{ route('admin.website-settings.logo.update') }}" enctype="multipart/form-data" class="mt-6 grid grid-cols-1 gap-6" data-logo-crop-form>
                    @csrf
                    <input type="hidden" name="cropped_logo_data" data-logo-crop-data>

                    <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-6">
                        <span class="mb-3 block text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Preview Logo Saat Ini</span>
                        <div class="website-settings-logo-preview">
                            <img src="{{ $logoUrl }}" alt="Logo sistem saat ini" class="website-settings-logo-preview__image">
                        </div>
                    </div>

                    <label class="grid grid-cols-1 gap-2">
                        <span class="filter-field__label">Upload Logo Baru</span>
                        <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="brand-input brand-input-file w-full bg-slate-50" data-logo-crop-input>
                        <span class="text-xs text-slate-500">Format: JPG, JPEG, PNG, WebP. Maksimal 2 MB. Setelah memilih gambar, potong logo agar rapi di login dan navbar.</span>
                    </label>

                    <div class="hidden rounded-2xl border border-emerald-200 bg-emerald-50 p-4" data-logo-crop-result>
                        <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">Preview Hasil Crop</span>
                        <img alt="Preview logo yang sudah dipotong" class="website-settings-logo-crop__result">
                    </div>

                    <div class="flex">
                        <button type="submit" class="brand-btn-primary w-full justify-center">Simpan Logo</button>
                    </div>

                    <div class="logo-crop-modal hidden" data-logo-crop-modal aria-hidden="true">
                        <div class="logo-crop-modal__backdrop" data-logo-crop-cancel></div>
                        <div class="logo-crop-modal__panel" role="dialog" aria-modal="true" aria-label="Potong Logo">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <h4 class="text-lg font-semibold text-slate-900">Potong Logo</h4>
                                    <p class="text-sm text-slate-500">Geser gambar dan atur zoom. Area persegi panjang akan dipakai untuk logo navbar/login.</p>
                                </div>
                                <button type="button" class="logo-crop-modal__close" data-logo-crop-cancel aria-label="Tutup">×</button>
                            </div>
                            <canvas width="420" height="420" class="logo-crop-canvas" data-logo-crop-canvas></canvas>
                            <label class="grid gap-2 text-sm font-semibold text-slate-700">
                                Lebar Area Crop
                                <input type="range" min="0.45" max="0.9" step="0.01" value="0.9" data-logo-crop-width>
                            </label>
                            <label class="grid gap-2 text-sm font-semibold text-slate-700">
                                Zoom
                                <input type="range" min="1" max="3" step="0.01" value="1" data-logo-crop-zoom>
                            </label>
                            <div class="grid grid-cols-2 gap-3">
                                <button type="button" class="brand-btn-secondary justify-center" data-logo-crop-cancel>Batal</button>
                                <button type="button" class="brand-btn-primary justify-center" data-logo-crop-apply>Gunakan Crop</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="grid grid-cols-1 items-start gap-6 md:grid-cols-2">
            <div class="brand-card">
                <div class="flex flex-col gap-2">
                    <h3 class="text-lg font-semibold text-slate-900">Fitur Sistem</h3>
                </div>

                <form method="POST" action="{{ route('admin.website-settings.features.update') }}" class="mt-6 grid grid-cols-1 gap-4">
                    @csrf

                    <label class="flex items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                        <div>
                            <div class="text-sm font-semibold text-slate-900">AI Chat</div>
                            <div class="text-xs text-slate-500">Tampilkan tombol dan fitur chat AI inventaris.</div>
                        </div>
                        <input type="checkbox" name="ai_chat_enabled" value="1" {{ old('ai_chat_enabled', $setting->ai_chat_enabled) ? 'checked' : '' }}>
                    </label>

                    <label class="flex items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                        <div>
                            <div class="text-sm font-semibold text-slate-900">Google Login</div>
                            <div class="text-xs text-slate-500">Aktifkan login dan hubungkan akun Google.</div>
                        </div>
                        <input type="checkbox" name="google_login_enabled" value="1" {{ old('google_login_enabled', $setting->google_login_enabled) ? 'checked' : '' }}>
                    </label>

                    <label class="flex items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                        <div>
                            <div class="text-sm font-semibold text-slate-900">Login dengan OTP</div>
                            <div class="text-xs text-slate-500">Aktifkan tombol dan alur login OTP.</div>
                        </div>
                        <input type="checkbox" name="otp_login_enabled" value="1" {{ old('otp_login_enabled', $setting->otp_login_enabled ?? true) ? 'checked' : '' }}>
                    </label>

                    <div class="flex">
                        <button type="submit" class="brand-btn-primary w-full justify-center">Simpan Fitur</button>
                    </div>
                </form>
            </div>

            <div class="grid grid-cols-1 gap-6">
                <div class="brand-card self-start">
                    <div class="flex flex-col items-center justify-center gap-4 text-center">
                        <h3 class="text-lg font-semibold text-slate-900">Backup Database</h3>

                        <div class="flex justify-center">
                            <a href="{{ route('admin.database.backup') }}" class="brand-btn-secondary">Backup Database</a>
                        </div>
                    </div>
                </div>

                @if (auth()->user()->hasPermission('data_import.docx'))
                    <div class="brand-card">
                        <div class="flex flex-col gap-2">
                            <h3 class="text-lg font-semibold text-slate-900">Import Data DOCX</h3>
                        </div>

                        <form method="POST" action="{{ route('admin.website-settings.import.preview') }}" enctype="multipart/form-data" class="mt-6 grid grid-cols-1 gap-4">
                            @csrf

                            <label class="grid grid-cols-1 gap-2">
                                <input type="file" name="docx_file" accept=".docx" class="brand-input brand-input-file w-full bg-slate-50">
                                <span class="text-xs text-slate-500">Pilih file DOCX hasil export dari halaman Kategori atau Barang.</span>
                            </label>

                            <label class="grid grid-cols-1 gap-2">
                                <select name="import_type" class="brand-input w-full bg-slate-50" required>
                                    <option value="kategori">Kategori (format export /kategori)</option>
                                    <option value="barang">Barang (format export /barang)</option>
                                </select>
                                <span class="text-xs text-slate-500">Pilih sesuai asal file.</span>
                            </label>

                            <div class="flex">
                                <button type="submit" class="brand-btn-primary w-full justify-center">Preview Import</button>
                            </div>
                        </form>
                    </div>
                @endif

            </div>
        </div>

        <div class="brand-card">
            @php
                $showRoleCreatePanel = $errors->has('name');
            @endphp
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div class="flex flex-col gap-2">
                    <h3 class="text-lg font-semibold text-slate-900">Hak Akses</h3>
                </div>
                <button type="button" class="brand-btn-primary w-full justify-center lg:w-full" data-toggle-target="#role-create-panel" data-toggle-open-text="Tutup Form Role" data-toggle-closed-text="Tambah Role" aria-expanded="{{ $showRoleCreatePanel ? 'true' : 'false' }}" aria-controls="role-create-panel">
                    {{ $showRoleCreatePanel ? 'Tutup Form Role' : 'Tambah Role' }}
                </button>
            </div>

            <div id="role-create-panel" class="mt-6 rounded-xl brand-card-soft-accent p-4 sm:p-6 {{ $showRoleCreatePanel ? '' : 'hidden' }}" data-toggle-panel>
                <form method="POST" action="{{ route('admin.website-settings.roles.create') }}" class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_auto]">
                    @csrf

                    <label class="grid grid-cols-1 gap-2">
                        <span class="filter-field__label">Nama Role</span>
                        <input type="text" name="name" value="{{ old('name') }}" class="brand-input w-full bg-white" placeholder="Contoh: Staff Gudang">
                    </label>

                    <div class="flex items-end gap-2 w-full lg:w-full">
                        <button type="submit" class="brand-btn-primary w-full justify-center">Simpan Role</button>
                    </div>
                </form>

                @if ($roleList->isNotEmpty())
                    <div class="mt-6 pt-4 border-t border-orange-100">
                        <h4 class="text-sm font-semibold text-slate-700 mb-3">Roles Tersedia (Klik untuk Edit):</h4>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($roleList as $role)
                                <button
                                    type="button"
                                    class="flex items-center gap-2 rounded-full border border-orange-200 bg-white px-4 py-2 text-sm font-medium text-orange-700 shadow-sm transition hover:bg-orange-50 hover:border-orange-300 focus:outline-none focus:ring-2 focus:ring-orange-200"
                                    data-role-edit-trigger
                                    data-role-id="{{ $role->id }}"
                                    data-role-name="{{ $role->name }}"
                                    data-role-key="{{ $role->role_key }}"
                                    data-role-protected="{{ $role->protected_role ? '1' : '0' }}"
                                    data-role-akun-count="{{ $role->akun_count }}"
                                    data-role-update-url="{{ route('admin.website-settings.roles.update', $role->id) }}"
                                    data-role-delete-url="{{ route('admin.website-settings.roles.delete', $role->id) }}"
                                >
                                    {{ $role->name }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div id="role-edit-panel" class="mt-6 hidden rounded-xl border border-orange-200 bg-orange-50/50 p-4 sm:p-6" data-toggle-panel>
                        <div class="mb-4 flex items-center justify-between">
                            <h4 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Edit Role: <span id="edit-role-name-title"></span></h4>
                            <button type="button" class="text-slate-400 hover:text-slate-600" data-role-edit-close>
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        </div>

                        <form id="role-edit-form" method="POST" action="" class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_auto_auto]">
                            @csrf
                            @method('PUT')

                            <label class="grid grid-cols-1 gap-2">
                                <span class="filter-field__label">Nama Role</span>
                                <input type="text" id="edit-role-name-input" name="name" value="" class="brand-input w-full bg-white" placeholder="Nama role baru...">
                            </label>

                            <div class="flex items-end gap-2 w-full lg:w-full">
                                <button type="submit" class="brand-btn-primary w-full justify-center">Simpan Perubahan</button>
                            </div>
                        </form>

                        <div id="role-delete-container" class="mt-4 pt-4 border-t border-orange-100 flex justify-end">
                            <form id="role-delete-form" method="POST" action="" data-confirm-message="Hapus role ini?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" id="role-delete-btn" class="brand-btn-danger">Hapus Role</button>
                            </form>
                        </div>
                    </div>
                @endif
            </div>

            <form method="POST" action="{{ route('admin.website-settings.permissions.update') }}" class="mt-6 grid gap-5">
                @csrf

                <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-slate-700">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">Hak Akses</th>
                                @foreach ($roles as $roleId => $roleLabel)
                                    <th class="px-4 py-3 text-center font-semibold">{{ $roleLabel }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($permissions as $permissionKey => $permission)
                                <tr class="border-t border-slate-100">
                                    <td class="px-4 py-3 font-medium text-slate-800">{{ $permission['label'] }}</td>
                                    @foreach ($roles as $roleId => $roleLabel)
                                        @php
                                            $roleKey = \App\Support\SystemRoleRegistry::keyForName($roleLabel);
                                            $checked = $permissionMatrix[$roleId][$permissionKey] ?? false;
                                            $locked = $roleKey === 'admin' || \App\Support\SystemPermissionRegistry::isLocked($roleKey, $permissionKey);
                                        @endphp
                                        <td class="px-4 py-3 text-center">
                                            <input
                                                type="checkbox"
                                                name="permissions[{{ $roleId }}][]"
                                                value="{{ $permissionKey }}"
                                                {{ $checked ? 'checked' : '' }}
                                                {{ $locked ? 'disabled' : '' }}
                                            >
                                            @if ($locked)
                                                <input type="hidden" name="permissions[{{ $roleId }}][]" value="{{ $permissionKey }}">
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="brand-btn-primary">Simpan Hak Akses</button>
                </div>
            </form>
        </div>

        @include('pages.partials.import-data-preview')
    </section>
@endsection
