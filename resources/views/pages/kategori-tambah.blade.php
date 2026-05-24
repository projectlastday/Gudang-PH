@extends('layouts.app')

@section('topbar_actions')
    <a href="{{ route('kategori') }}" class="brand-btn-secondary">Kembali ke Daftar</a>
@endsection

@section('content')
    <section>
        @include('pages.partials.kategori-form', [
            'wrapperClass' => 'mx-auto w-full max-w-3xl',
            'isInline' => false,
        ])
    </section>
@endsection
