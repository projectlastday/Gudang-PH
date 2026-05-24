<section class="flex justify-center">
    <form method="POST" action="{{ route('stok-opname.update', $transaksi->id) }}" class="flex w-full justify-center">
        @csrf
        @method('PUT')
        <div class="brand-card w-full max-w-none brand-card-soft-accent">
            <div>
                <h2 class="mt-3 text-lg font-semibold text-slate-900">Edit Stok Opname</h2>
            </div>

            <div class="mt-6 grid gap-4">
                <label class="flex flex-col gap-[6px]">
                    <span class="filter-field__label">Tanggal</span>
                    <input name="tanggal_stok_opname" type="text" class="brand-input w-full bg-slate-50" value="{{ old('tanggal_stok_opname', optional($transaksi->tanggal_stok_opname)->timezone(config('app.timezone'))->format('Y-m-d H:i')) }}" placeholder="YYYY-MM-DD HH:MM">
                    @error('tanggal_stok_opname')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="flex flex-col gap-[6px]">
                    <span class="filter-field__label">Cari Barang</span>
                    <select name="barang_id" class="brand-input w-full bg-slate-50">
                        @foreach ($barangList as $barang)
                            <option value="{{ $barang->id }}" {{ (string) old('barang_id', $transaksi->barang_id) === (string) $barang->id ? 'selected' : '' }}>
                                {{ $barang->nama_barang }}
                            </option>
                        @endforeach
                    </select>
                    @error('barang_id')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </label>

                @php
                    $stokSetelah = [
                        'baik' => (int) ($barangTerpilih?->stok_baik ?? 0),
                        'kurang_baik' => (int) ($barangTerpilih?->stok_kurang_baik ?? 0),
                        'rusak' => (int) ($barangTerpilih?->stok_rusak ?? 0),
                    ];
                    $stokSebelum = $stokSetelah;
                    $qtyTransaksi = (int) ($transaksi->qty ?? 0);
                    $dariKondisi = $transaksi->dari_kondisi;
                    $keKondisi = $transaksi->ke_kondisi;
                    if (isset($stokSebelum[$dariKondisi])) {
                        $stokSebelum[$dariKondisi] += $qtyTransaksi;
                    }
                    if (isset($stokSebelum[$keKondisi])) {
                        $stokSebelum[$keKondisi] -= $qtyTransaksi;
                    }
                @endphp

                <div class="rounded-2xl border border-dashed border-orange-200 bg-orange-50/60 px-4 py-4">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#e87722]">Stok Sebelum</p>
                    <div class="mt-3 grid gap-3 md:grid-cols-3">
                        <div class="rounded-xl bg-white px-4 py-3 ring-1 ring-orange-100"><p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Baik</p><p class="mt-2 text-lg font-semibold text-slate-900">{{ $stokSebelum['baik'] }}</p></div>
                        <div class="rounded-xl bg-white px-4 py-3 ring-1 ring-orange-100"><p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Kurang Baik</p><p class="mt-2 text-lg font-semibold text-slate-900">{{ $stokSebelum['kurang_baik'] }}</p></div>
                        <div class="rounded-xl bg-white px-4 py-3 ring-1 ring-orange-100"><p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Rusak</p><p class="mt-2 text-lg font-semibold text-slate-900">{{ $stokSebelum['rusak'] }}</p></div>
                    </div>
                </div>

                <div class="rounded-2xl border border-dashed border-orange-200 bg-orange-50/60 px-4 py-4">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#e87722]">Stok Setelah</p>
                    <div class="mt-3 grid gap-3 md:grid-cols-3">
                        <div class="rounded-xl bg-white px-4 py-3 ring-1 ring-orange-100"><p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Baik</p><p class="mt-2 text-lg font-semibold text-slate-900">{{ $stokSetelah['baik'] }}</p></div>
                        <div class="rounded-xl bg-white px-4 py-3 ring-1 ring-orange-100"><p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Kurang Baik</p><p class="mt-2 text-lg font-semibold text-slate-900">{{ $stokSetelah['kurang_baik'] }}</p></div>
                        <div class="rounded-xl bg-white px-4 py-3 ring-1 ring-orange-100"><p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Rusak</p><p class="mt-2 text-lg font-semibold text-slate-900">{{ $stokSetelah['rusak'] }}</p></div>
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]"><span class="filter-field__label">Dari Kondisi</span><select name="dari_kondisi" class="brand-input w-full bg-slate-50"><option value="baik" {{ old('dari_kondisi', $transaksi->dari_kondisi) === 'baik' ? 'selected' : '' }}>Baik</option><option value="kurang_baik" {{ old('dari_kondisi', $transaksi->dari_kondisi) === 'kurang_baik' ? 'selected' : '' }}>Kurang Baik</option><option value="rusak" {{ old('dari_kondisi', $transaksi->dari_kondisi) === 'rusak' ? 'selected' : '' }}>Rusak</option></select>@error('dari_kondisi')<p class="text-sm text-red-600">{{ $message }}</p>@enderror</label>
                    <label class="flex flex-col gap-[6px]"><span class="filter-field__label">Ke Kondisi</span><select name="ke_kondisi" class="brand-input w-full bg-slate-50"><option value="kurang_baik" {{ old('ke_kondisi', $transaksi->ke_kondisi) === 'kurang_baik' ? 'selected' : '' }}>Kurang Baik</option><option value="baik" {{ old('ke_kondisi', $transaksi->ke_kondisi) === 'baik' ? 'selected' : '' }}>Baik</option><option value="rusak" {{ old('ke_kondisi', $transaksi->ke_kondisi) === 'rusak' ? 'selected' : '' }}>Rusak</option></select>@error('ke_kondisi')<p class="text-sm text-red-600">{{ $message }}</p>@enderror</label>
                </div>

                <label class="flex flex-col gap-[6px]"><span class="filter-field__label">Jumlah Pindah</span><input name="qty" type="number" class="brand-input w-full bg-slate-50" value="{{ old('qty', $transaksi->qty) }}">@error('qty')<p class="text-sm text-red-600">{{ $message }}</p>@enderror</label>
            </div>

            <div class="mt-6 grid grid-cols-2 gap-2 border-t border-gray-100 pt-4">
                <button type="submit" class="brand-btn-primary w-full">Update</button>
                <a href="{{ route('stok-opname', request()->except(['detail','open_form'])) }}" class="brand-btn-secondary w-full text-center">Tutup Edit</a>
            </div>
        </div>
    </form>
</section>
