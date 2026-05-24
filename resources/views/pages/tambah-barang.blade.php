@extends('layouts.app')

@section('topbar_actions')
    <a href="{{ route('barang') }}" class="brand-btn-secondary">Kembali ke Daftar</a>
@endsection

@section('content')
    @include('pages.partials.barang-form', [
        'wrapperClass' => 'mx-auto w-full max-w-3xl',
        'isInline' => false,
    ])
@endsection
