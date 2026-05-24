@extends('layouts.auth')

@section('content')
    <section class="auth-card auth-card--wide">
        @if (session('success'))
            <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        <div class="auth-card__brand">
            <div>
                <h1 class="auth-card__title">Cek Email Anda</h1>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('onboarding.verify.submit') }}" class="auth-form">
            @csrf
            <label class="auth-form__field">
                <span class="filter-field__label">Kode OTP</span>
                <input type="text" name="otp_code" value="{{ old('otp_code') }}" class="brand-input w-full bg-slate-50 text-center tracking-[0.35em]" placeholder="123456" maxlength="6" inputmode="numeric">
            </label>

            <button type="submit" class="brand-btn-primary w-full">Verifikasi OTP</button>
        </form>

        <div class="mt-3 flex items-center justify-between gap-4">
            <form method="POST" action="{{ route('onboarding.resend') }}">
                @csrf
                <button type="submit" class="auth-link-button">Kirim Ulang OTP</button>
            </form>

            <a href="{{ route('onboarding.start') }}" class="auth-link-button inline-flex">Ganti Email/Password</a>
        </div>
    </section>
@endsection
