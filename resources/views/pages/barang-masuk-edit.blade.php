@extends('layouts.app')

@section('topbar_actions')
    <a href="{{ route('barang-masuk') }}" class="brand-btn-secondary">Kembali ke Riwayat</a>
@endsection

@section('content')
    @include('pages.partials.barang-masuk-edit-form', [
        'isInline' => false,
        'wrapperClass' => 'grid gap-6 xl:grid-cols-3',
    ])
@endsection
