@php
    $isInline = $isInline ?? false;
    $wrapperClass = $wrapperClass ?? 'mx-auto w-full max-w-3xl';
@endphp

<section>
    <div class="brand-card {{ $wrapperClass }}">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="mt-3 text-lg font-semibold text-slate-900">Edit Barang</h2>
            </div>
        </div>

        <form action="{{ route('barang.update', $barang->id) }}" method="POST" class="mt-6 grid gap-4">
            @csrf
            @method('PUT')
            <input type="hidden" name="redirect_to" value="inline">

            <div class="grid gap-2">
                <label for="kategori_nama" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Kategori <span class="tracking-normal text-slate-400 normal-case">(opsional)</span></label>
                <div class="relative">
                    <input id="kategori_nama" name="kategori_nama" type="text" data-rich-autocomplete="daftar-kategori-detail" autocomplete="off" class="brand-input w-full bg-slate-50 pr-4 focus:outline-none focus:ring-2" value="{{ old('kategori_nama', $barang->kategori?->nama_kategori) }}" placeholder="Kosongkan jika belum ada kategori...">
                </div>
                <datalist id="daftar-kategori-detail">
                    @foreach ($daftarKategori as $item)
                        <option value="{{ $item->nama_kategori }}" label="{{ $item->nama_kategori }} — {{ $item->barang_count }} barang"></option>
                    @endforeach
                </datalist>
                @error('kategori_nama')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-2">
                <label for="nama_barang" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Nama Barang</label>
                <div class="relative">
                    <input id="nama_barang" name="nama_barang" type="text" class="brand-input w-full bg-slate-50 pr-4 focus:outline-none focus:ring-2" value="{{ old('nama_barang', $barang->nama_barang) }}" placeholder="Contoh: Kabel Power 1.5m">
                </div>
                @error('nama_barang')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-2">
                <label for="tanggal" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal</label>
                <input id="tanggal" name="tanggal" type="text" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" value="{{ old('tanggal', optional($barang->created_at)->timezone(config('app.timezone'))->format('Y-m-d H:i')) }}" placeholder="YYYY-MM-DD HH:MM">
                @error('tanggal')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-2 grid grid-cols-2 gap-2 border-t border-gray-100 pt-4">
                <button type="submit" class="brand-btn-primary w-full">Update Barang</button>
                <button type="submit" form="barang-delete-form" class="brand-btn-danger w-full" onclick="return confirm('Hapus barang ini?');">Hapus Barang</button>
            </div>
        </form>

        <form id="barang-delete-form" method="POST" action="{{ route('barang.hapus', $barang->id) }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>

        <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Riwayat Terakhir</p>

            <div class="mt-3 grid gap-4 md:grid-cols-2">
                <div>
                    <p class="font-semibold text-slate-800">Barang Masuk Terakhir</p>
                    @if (!empty($latestBarangMasuk?->barangMasuk))
                        <a href="{{ route('barang-masuk', ['detail' => $latestBarangMasuk->barangMasuk->id]) }}" class="text-slate-600 hover:text-slate-900 hover:underline">
                            {{ optional($latestBarangMasuk->barangMasuk->tanggal_masuk)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                            · {{ $latestBarangMasuk->barangMasuk->sumber ?? '-' }}
                            · Total: {{ (int) $latestBarangMasuk->jumlah_baik + (int) $latestBarangMasuk->jumlah_kurang_baik + (int) $latestBarangMasuk->jumlah_rusak }}
                        </a>
                    @else
                        <p class="text-slate-500">Belum ada riwayat barang masuk.</p>
                    @endif
                </div>

                <div>
                    <p class="font-semibold text-slate-800">Barang Keluar Terakhir</p>
                    @if (!empty($latestBarangKeluar?->penarikan))
                        <a href="{{ route('barang-keluar', ['detail' => $latestBarangKeluar->penarikan->id]) }}" class="text-slate-600 hover:text-slate-900 hover:underline">
                            {{ optional($latestBarangKeluar->penarikan->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                            · {{ $latestBarangKeluar->penarikan->ulasan ?? '-' }}
                            · Total: {{ (int) $latestBarangKeluar->jumlah_baik + (int) $latestBarangKeluar->jumlah_kurang_baik + (int) $latestBarangKeluar->jumlah_rusak }}
                        </a>
                    @else
                        <p class="text-slate-500">Belum ada riwayat barang keluar.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
