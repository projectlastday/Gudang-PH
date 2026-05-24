@extends('layouts.app')

@php
    $isManager = auth()->user()->isManager() || auth()->user()->isAdmin();
    $statusLabel = match ($transaksi->status) {
        'pending' => 'Pending',
        'rejected' => 'Ditolak',
        default => 'Disetujui',
    };
@endphp

@section('topbar_actions')
    <a href="{{ $isManager ? route('barang-keluar', ['status' => ['pending']]) : route('barang-keluar') }}" class="brand-btn-secondary">Kembali</a>
@endsection

@section('content')
    @include('pages.partials.penarikan-detail-form', [
        'isInline' => false,
        'wrapperClass' => 'grid gap-6 xl:grid-cols-3',
    ])
@endsection
