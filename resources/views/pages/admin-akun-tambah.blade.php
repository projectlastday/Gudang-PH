@extends('layouts.app')

@section('content')
    @include('pages.partials.admin-akun-form', [
        'wrapperClass' => 'mx-auto w-full max-w-4xl',
        'isInline' => false,
    ])
@endsection
