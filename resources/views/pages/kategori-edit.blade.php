@extends('layouts.app')

@section('topbar_actions')
    <a href="{{ route('kategori') }}" class="brand-btn-secondary">Kembali ke Daftar</a>
@endsection

@section('content')
    <section>
        <div class="brand-card mx-auto w-full max-w-3xl">
            <div>
                <h2 class="mt-3 text-lg font-semibold text-slate-900">Edit Kategori</h2>
                <p class="mt-1 text-sm text-slate-500">Perbarui nama kategori sesuai kebutuhan inventaris.</p>
            </div>

            <form action="{{ route('kategori.update', $kategori->id) }}" method="POST" class="mt-6">
                @csrf
                @method('PUT')
                <div class="grid gap-4 md:grid-cols-2">
                    <div class="grid gap-2">
                        <label for="nama_kategori" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Nama Kategori</label>
                        <div class="relative">
                            <input id="nama_kategori" name="nama_kategori" type="text" class="brand-input w-full bg-slate-50 pr-4 focus:outline-none focus:ring-2" value="{{ old('nama_kategori', $kategori->nama_kategori) }}" placeholder="Contoh: ATK">
                        </div>
                        @error('nama_kategori')
                            <p class="text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-2">
                        <label for="tanggal" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal</label>
                        <input id="tanggal" name="tanggal" type="text" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" value="{{ old('tanggal', optional($kategori->created_at)->timezone(config('app.timezone'))->format('Y-m-d H:i')) }}" placeholder="YYYY-MM-DD HH:MM">
                        @error('tanggal')
                            <p class="text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap gap-2 border-t border-gray-100 pt-4">
                    <button type="submit" class="brand-btn-primary">Update Kategori</button>
                    <a href="{{ route('kategori') }}" class="brand-btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </section>
@endsection
