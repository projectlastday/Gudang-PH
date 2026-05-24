@extends('layouts.auth')

@section('content')
    <section class="w-full max-w-xl rounded-[28px] bg-white p-8 shadow-xl shadow-slate-200/70 sm:p-10 text-center">
        <div class="space-y-2">
            <h1 class="text-2xl font-semibold text-slate-900">Halaman Tidak Ditemukan</h1>
            <p class="text-sm leading-6 text-slate-500">Maaf, halaman yang kamu cari tidak tersedia atau sudah dihapus.</p>
        </div>

        <div class="mt-8 flex justify-center">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('login') }}" class="brand-btn-secondary">Kembali</a>
        </div>
    </section>
@endsection
