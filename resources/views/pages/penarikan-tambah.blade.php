@extends('layouts.app')

@php
    $isManager = auth()->user()->isManager() || auth()->user()->isAdmin();
@endphp

@section('content')
    <section class="grid gap-6 xl:grid-cols-3">
        @include('pages.partials.penarikan-form', [
            'showCancelLink' => true,
        ])
    </section>
@endsection
