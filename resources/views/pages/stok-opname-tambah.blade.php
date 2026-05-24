@extends('layouts.app')

@section('topbar_actions')
    <a href="{{ route('stok-opname') }}" class="brand-btn-secondary">Kembali ke Riwayat</a>
@endsection

@section('content')
    @include('pages.partials.stok-opname-form')
@endsection
