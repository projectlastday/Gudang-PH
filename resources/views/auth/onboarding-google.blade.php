@extends('layouts.auth')

@section('content')
    <section class="auth-card auth-card--wide">
        <div class="auth-card__brand">
            <div>
                <h1 class="auth-card__title">Hubungkan Google</h1>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        @if ($googleReady)
            <a href="{{ route('onboarding.google.redirect') }}" class="brand-btn-primary w-full">Hubungkan dengan Google</a>
        @else
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800">
                Google login sedang dinonaktifkan atau belum dikonfigurasi.
            </div>
        @endif

        <form method="POST" action="{{ route('onboarding.google.skip') }}" class="mt-4">
            @csrf
            <button type="submit" class="brand-btn-secondary w-full">Lewati Sekarang</button>
        </form>
    </section>
@endsection
