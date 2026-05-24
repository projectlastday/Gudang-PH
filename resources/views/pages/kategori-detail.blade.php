@extends('layouts.app')

@section('topbar_actions')
    <a href="{{ route('kategori') }}" class="brand-btn-secondary">Kembali ke Daftar</a>
@endsection

@section('content')
    @include('pages.partials.kategori-detail-content', [
        'isInline' => false,
        'wrapperClass' => 'grid gap-6 xl:grid-cols-3',
    ])
@endsection
