@extends('layouts.app')

@section('content')
    <section class="mx-auto w-full max-w-5xl space-y-6">
        <div class="brand-card">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Pengaturan Akun</h2>
                </div>
                @if (auth()->user()->hasPermission('akun_log_modifikasi.view'))
                @endif
            </div>

            @if (session('success'))
                <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('akun.pengaturan.update') }}" class="mt-8 grid gap-8">
                @csrf
                @method('PUT')

                <div class="grid gap-6 md:grid-cols-2">
                    <label class="grid gap-2">
                        <span class="filter-field__label">Username</span>
                        <input type="text" name="username" value="{{ old('username', $user->username) }}" class="brand-input w-full bg-slate-50" placeholder="Masukkan username">
                    </label>

                    <label class="grid gap-2">
                        <span class="filter-field__label">Role</span>
                        <input type="text" value="{{ $user->roleLabel() }}" class="brand-input w-full bg-slate-100 text-slate-500" readonly>
                    </label>

                    <label class="grid gap-2">
                        <span class="filter-field__label">Email</span>
                        <input type="email" name="email" value="{{ old('email', str_ends_with((string) $user->email, '@pending.local') ? '' : $user->email) }}" class="brand-input w-full bg-slate-50" placeholder="nama@domain.com">
                    </label>

                    <label class="grid gap-2">
                        <span class="filter-field__label">Password Baru</span>
                        <input type="password" name="password" class="brand-input w-full bg-slate-50" placeholder="Kosongkan jika tidak diubah">
                    </label>

                    <label class="grid gap-2">
                        <span class="filter-field__label">Konfirmasi Password Baru</span>
                        <input type="password" name="password_confirmation" class="brand-input w-full bg-slate-50" placeholder="Ulangi password baru">
                    </label>
                </div>

                <div class="grid grid-cols-2 gap-3 border-t border-slate-100 pt-6">
                    <button type="submit" class="brand-btn-primary w-full">Simpan</button>
                    <a href="{{ route('dasbor') }}" class="brand-btn-secondary flex w-full items-center justify-center text-center">Batal</a>
                </div>
            </form>
        </div>

        <div class="brand-card">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Google Sign In</h3>
                    <p class="mt-1 text-sm text-slate-500">Hubungkan akun Google untuk login lebih cepat.</p>
                </div>

                @if ($user->google_id)
                    <span class="status-badge status-badge--approved">Terhubung</span>
                @else
                    <span class="status-badge status-badge--pending">Belum Terhubung</span>
                @endif
            </div>

            <div class="mt-5 border-t border-slate-100 pt-4">
                @if ($googleReady)
                    @if ($user->google_id)
                        <form method="POST" action="{{ route('akun.google.putuskan') }}" class="w-full">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="brand-btn-danger w-full">Putuskan Google</button>
                        </form>
                    @else
                        <a href="{{ route('onboarding.google.redirect', ['source' => 'akun']) }}" class="brand-btn-primary w-full">Hubungkan Google</a>
                    @endif
                @else
                    <button type="button" class="brand-btn-secondary w-full opacity-70" disabled>Google tidak tersedia</button>
                @endif
            </div>
        </div>
    </section>
@endsection
