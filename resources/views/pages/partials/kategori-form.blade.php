<div class="brand-card {{ ($wrapperClass ?? '') }}" id="kategori-form-panel">
    <div>
        <h2 class="mt-3 text-lg font-semibold text-slate-900">Tambah Kategori</h2>
    </div>

    <form action="{{ route('kategori.simpan') }}" method="POST" class="mt-6">
        @csrf
        <div class="grid gap-4">
            <div class="grid gap-2">
                <label for="nama_kategori" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Nama Kategori</label>
                <div class="relative">
                    <input id="nama_kategori" name="nama_kategori" type="text" class="brand-input w-full bg-slate-50 pr-4 focus:outline-none focus:ring-2" value="{{ old('nama_kategori') }}" placeholder="Contoh: ATK">
                </div>

            </div>

            <div class="grid gap-2">
                <label for="tanggal" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal</label>
                <input id="tanggal" name="tanggal" type="text" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" value="{{ old('tanggal', now(config('app.timezone'))->format('Y-m-d H:i')) }}" placeholder="YYYY-MM-DD HH:MM">
                @error('tanggal')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="mt-6 grid grid-cols-2 gap-2 border-t border-gray-100 pt-4">
            <button type="submit" class="brand-btn-primary w-full">Simpan Kategori</button>
            <button type="submit" name="aksi_lanjut" value="tambah_barang" class="brand-btn-continue w-full">Simpan + Tambah Barang</button>
            @if (!($isInline ?? false))
                <a href="{{ route('kategori') }}" class="brand-btn-secondary col-span-2 w-full text-center">Batal</a>
            @endif
        </div>
    </form>
</div>


