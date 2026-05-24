<section>
    <div class="brand-card {{ $wrapperClass ?? 'mx-auto w-full max-w-3xl' }}">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="mt-3 text-lg font-semibold text-slate-900">Tambah Barang</h2>
            </div>
        </div>

        <form action="{{ route('barang.simpan') }}" method="POST" class="mt-6 grid gap-4">
            @csrf

            <div class="grid gap-2">
                <label for="kategori_nama" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Kategori <span class="tracking-normal text-slate-400 normal-case">(opsional)</span></label>
                <div class="relative">
                    <input id="kategori_nama" name="kategori_nama" type="text" data-rich-autocomplete="daftar-kategori" autocomplete="off" class="brand-input w-full bg-slate-50 pr-4 focus:outline-none focus:ring-2" value="{{ old('kategori_nama', $kategoriTerpilih ?? '') }}" placeholder="Kosongkan jika belum ada kategori...">
                </div>
                <datalist id="daftar-kategori">
                    @foreach (($daftarKategori ?? collect()) as $item)
                        <option value="{{ $item->nama_kategori }}" label="{{ $item->nama_kategori }} — {{ $item->barang_count }} barang"></option>
                    @endforeach
                    @if (empty($daftarKategori))
                        @foreach ($kategori as $item)
                            <option value="{{ $item->nama_kategori }}"></option>
                        @endforeach
                    @endif
                </datalist>
                @error('kategori_nama')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-2">
                <label for="nama_barang" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Nama Barang</label>
                <div class="relative">
                    <input id="nama_barang" name="nama_barang" type="text" class="brand-input w-full bg-slate-50 pr-4 focus:outline-none focus:ring-2" value="{{ old('nama_barang') }}" placeholder="Contoh: Kabel Power 1.5m">
                </div>
                @error('nama_barang')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-2">
                <label for="tanggal" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal</label>
                <input id="tanggal" name="tanggal" type="text" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" value="{{ old('tanggal', now(config('app.timezone'))->format('Y-m-d H:i')) }}" placeholder="YYYY-MM-DD HH:MM">
                @error('tanggal')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-2 grid grid-cols-2 gap-2 border-t border-gray-100 pt-4">
                <button type="submit" class="brand-btn-primary w-full">Simpan Barang</button>
                <button type="submit" name="aksi_lanjut" value="tambah_stok" class="brand-btn-continue w-full">Simpan + Tambah Stok</button>
                @if (!($isInline ?? false))
                    <a href="{{ route('barang') }}" class="brand-btn-secondary col-span-2 w-full text-center">Batal</a>
                @endif
            </div>
        </form>
    </div>
</section>
