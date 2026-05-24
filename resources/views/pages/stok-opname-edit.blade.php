@extends('layouts.app')

@section('topbar_actions')
    <a href="{{ route('stok-opname') }}" class="brand-btn-secondary">Kembali ke Riwayat</a>
@endsection

@section('content')
    <section class="flex justify-center">
        <form method="POST" action="{{ route('stok-opname.update', $transaksi->id) }}" class="w-full flex justify-center">
            @csrf
            @method('PUT')
            <div class="brand-card w-full max-w-4xl">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <div class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-500">Stok Opname</div>
                        <h2 class="mt-3 text-lg font-semibold text-slate-900">Form Stok Opname</h2>
                    </div>
                </div>

                <div class="mt-6 grid gap-4">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Tanggal</span>
                        <input name="tanggal_stok_opname" type="text" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" value="{{ old('tanggal_stok_opname', optional($transaksi->tanggal_stok_opname)->timezone(config('app.timezone'))->format('Y-m-d H:i')) }}" placeholder="YYYY-MM-DD HH:MM">
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Cari Barang</span>
                        <select id="stok-opname-edit-barang-id" name="barang_id" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2">
                            @foreach ($barangList as $barang)
                                <option 
                                    value="{{ $barang->id }}" 
                                    data-stok-baik="{{ $barang->stok_baik }}"
                                    data-stok-kurang-baik="{{ $barang->stok_kurang_baik }}"
                                    data-stok-rusak="{{ $barang->stok_rusak }}"
                                    {{ (string) old('barang_id', $transaksi->barang_id) === (string) $barang->id ? 'selected' : '' }}
                                >
                                    {{ $barang->nama_barang }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <div class="rounded-2xl border border-dashed border-orange-200 bg-orange-50/60 px-4 py-4">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#e87722]">Stok Saat Ini</p>
                        <div class="mt-3 grid gap-3 md:grid-cols-3">
                            <div class="rounded-xl bg-white px-4 py-3 ring-1 ring-orange-100">
                                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Baik</p>
                                <p class="mt-2 text-lg font-semibold text-slate-900" id="edit-preview-stok-baik">{{ $barangTerpilih?->stok_baik ?? 0 }}</p>
                            </div>
                            <div class="rounded-xl bg-white px-4 py-3 ring-1 ring-orange-100">
                                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Kurang Baik</p>
                                <p class="mt-2 text-lg font-semibold text-slate-900" id="edit-preview-stok-kurang-baik">{{ $barangTerpilih?->stok_kurang_baik ?? 0 }}</p>
                            </div>
                            <div class="rounded-xl bg-white px-4 py-3 ring-1 ring-orange-100">
                                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Rusak</p>
                                <p class="mt-2 text-lg font-semibold text-slate-900" id="edit-preview-stok-rusak">{{ $barangTerpilih?->stok_rusak ?? 0 }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <label class="flex flex-col gap-[6px]">
                            <span class="filter-field__label">Dari Kondisi</span>
                            <select name="dari_kondisi" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2">
                                <option value="baik" {{ old('dari_kondisi', $transaksi->dari_kondisi) === 'baik' ? 'selected' : '' }}>Baik</option>
                                <option value="kurang_baik" {{ old('dari_kondisi', $transaksi->dari_kondisi) === 'kurang_baik' ? 'selected' : '' }}>Kurang Baik</option>
                                <option value="rusak" {{ old('dari_kondisi', $transaksi->dari_kondisi) === 'rusak' ? 'selected' : '' }}>Rusak</option>
                            </select>
                        </label>

                        <label class="flex flex-col gap-[6px]">
                            <span class="filter-field__label">Ke Kondisi</span>
                            <select name="ke_kondisi" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2">
                                <option value="kurang_baik" {{ old('ke_kondisi', $transaksi->ke_kondisi) === 'kurang_baik' ? 'selected' : '' }}>Kurang Baik</option>
                                <option value="baik" {{ old('ke_kondisi', $transaksi->ke_kondisi) === 'baik' ? 'selected' : '' }}>Baik</option>
                                <option value="rusak" {{ old('ke_kondisi', $transaksi->ke_kondisi) === 'rusak' ? 'selected' : '' }}>Rusak</option>
                            </select>
                        </label>
                    </div>

                    <div class="grid gap-4">
                        <label class="flex flex-col gap-[6px]">
                            <span class="filter-field__label">Jumlah Pindah</span>
                            <input name="qty" type="number" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" placeholder="0" value="{{ old('qty', $transaksi->qty) }}">
                        </label>
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap gap-2 border-t border-gray-100 pt-4">
                    <button type="submit" class="brand-btn-primary">Simpan</button>
                    <a href="{{ route('stok-opname') }}" class="brand-btn-secondary">Batal</a>
                </div>
            </div>
        </form>
    </section>

@endsection
