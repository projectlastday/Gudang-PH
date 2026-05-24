@extends('layouts.auth')

@section('content')
    <section class="auth-card auth-card--wide">
        <div class="auth-card__brand">
            <div>
                <h1 class="auth-card__title">Verifikasi OTP</h1>
                <p class="auth-card__subtitle">Akun: {{ $username }} · OTP dikirim ke {{ $emailMasked }}</p>
            </div>
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.otp.verify') }}" class="auth-form mt-8">
            @csrf
            <label class="auth-form__field">
                <span class="filter-field__label">Kode OTP</span>
                <input
                    type="text"
                    name="otp_code"
                    value="{{ old('otp_code') }}"
                    class="brand-input w-full bg-slate-50 text-center tracking-[0.35em]"
                    placeholder="123456"
                    maxlength="6"
                    inputmode="numeric"
                    autofocus
                >
            </label>

            <button type="submit" class="brand-btn-primary w-full">Verifikasi OTP</button>
        </form>

        <a href="{{ route('login') }}" class="mt-4 block text-center text-sm font-semibold text-[#E8711A]">Kembali ke Login</a>
    </section>
@endsection
