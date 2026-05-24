@extends('layouts.auth')

@section('content')
    <section class="auth-card auth-card--wide">
        <div class="auth-login-logo-wrap">
            <img
                src="{{ $websiteLogoUrl }}"
                alt="Logo Website"
                class="auth-login-logo auth-login-logo--hero"
            >
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}" class="auth-form mt-8">
            @csrf
            <label class="auth-form__field">
                <span class="filter-field__label">Username</span>
                <input
                    type="text"
                    name="login"
                    value="{{ old('login') }}"
                    class="brand-input w-full bg-slate-50"
                    placeholder="Masukkan username"
                    autofocus
                >
            </label>

            <label class="auth-form__field">
                <span class="filter-field__label">Password</span>
                <input
                    type="password"
                    name="password"
                    class="brand-input w-full bg-slate-50"
                    placeholder="Masukkan password"
                >
            </label>

            <button type="submit" class="brand-btn-primary w-full">Login</button>
        </form>

        @if ($otpLoginEnabled || $googleReady)
            <div class="mt-6 flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">
                <span class="h-px flex-1 bg-slate-200"></span>
                <span>Atau masuk dengan</span>
                <span class="h-px flex-1 bg-slate-200"></span>
            </div>
        @endif

        <div class="mt-4 grid gap-3">
            @if ($otpLoginEnabled)
                <a href="{{ route('login.otp.request') }}" class="brand-btn-secondary w-full text-center">
                    Login dengan OTP
                </a>
            @endif

            @if ($googleReady)
                <a href="{{ route('google.login') }}" class="brand-btn-secondary w-full text-center">
                    Login dengan Google
                </a>
            @else
                <button type="button" class="brand-btn-secondary w-full opacity-70" disabled>
                    Login Google tidak tersedia
                </button>
            @endif
        </div>

    </section>
@endsection
