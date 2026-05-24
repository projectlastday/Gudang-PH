@extends('layouts.auth')

@section('content')
    <section class="auth-card auth-card--wide">
        <div class="auth-card__brand justify-center text-center">
            <div>
                <h1 class="auth-card__title">Login dengan OTP</h1>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.otp.send') }}" class="auth-form mt-8">
            @csrf

            <label class="auth-form__field">
                <span class="filter-field__label">Kirim OTP lewat Username</span>
                <input type="hidden" name="login_method" value="username">
                <input
                    type="text"
                    name="identifier"
                    value="{{ old('login_method') === 'username' ? old('identifier') : '' }}"
                    class="brand-input w-full bg-slate-50"
                    placeholder="Masukkan username"
                    autofocus
                >
                <button type="submit" class="brand-btn-primary mt-3 w-full">Kirim OTP pakai Username</button>
            </label>
        </form>

        <div class="my-6 text-center text-sm font-semibold uppercase tracking-[0.18em] text-slate-400">Atau</div>

        <form method="POST" action="{{ route('login.otp.send') }}" class="auth-form">
            @csrf

            <label class="auth-form__field">
                <span class="filter-field__label">Kirim OTP lewat Email</span>
                <input type="hidden" name="login_method" value="email">
                <input
                    type="email"
                    name="identifier"
                    value="{{ old('login_method') === 'email' ? old('identifier') : '' }}"
                    class="brand-input w-full bg-slate-50"
                    placeholder="Masukkan email"
                >
                <button type="submit" class="brand-btn-secondary mt-3 w-full">Kirim OTP pakai Email</button>
            </label>
        </form>

        <a href="{{ route('login') }}" class="mt-4 block text-center text-sm font-semibold text-[#E8711A]">Kembali ke Login</a>
    </section>
@endsection
