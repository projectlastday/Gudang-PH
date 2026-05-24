@extends('layouts.app')

@section('topbar_actions')
    <a href="{{ route('barang-masuk') }}" class="brand-btn-secondary">Kembali ke Riwayat</a>
@endsection

@section('content')
    <section class="grid gap-6 xl:grid-cols-3">
        @include('pages.partials.barang-masuk-form')
    </section>
@endsection
