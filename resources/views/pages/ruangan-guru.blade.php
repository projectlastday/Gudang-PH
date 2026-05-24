@extends('layouts.app')

@section('content')
    <section class="brand-card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold">{{ $judul }}</h2>
                @if ($ruangan)
                    <p class="text-sm text-slate-500">Menampilkan stok untuk ruangan: <span class="font-medium text-slate-700">{{ $ruangan->nama_ruangan }}</span></p>
                @endif
            </div>
            <div class="flex flex-wrap gap-2">
                {{-- No export buttons for guru on this page based on constraints --}}
                {{-- No add barang button for guru --}}
            </div>
        </div>

        @if (session('success'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                {{ session('error') }}
            </div>
        @endif

        @if (!$ruangan)
            <div class="mt-6 rounded-xl border border-orange-200 bg-orange-50 px-4 py-3 text-sm font-medium text-orange-700">
                Akun belum punya ruangan. Hubungi admin untuk mengatur ruangan.
            </div>
        @else
            @php($ruanganUtamaList = collect($ruanganListGuru ?? [])->filter(fn ($item) => (bool) ($item->pivot->utama ?? false))->pluck('nama_ruangan')->values())
            @php($ruanganCadanganList = collect($ruanganListGuru ?? [])->filter(fn ($item) => ! (bool) ($item->pivot->utama ?? false))->pluck('nama_ruangan')->values())
            <div class="mt-6 grid gap-6 md:grid-cols-2">
                <div class="brand-card-soft-accent p-4 text-center">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Ruangan Utama</p>
                    <p class="mt-1 text-lg font-bold text-slate-800">{{ $ruanganUtamaList->isNotEmpty() ? $ruanganUtamaList->implode(', ') : '-' }}</p>
                </div>
                <div class="brand-card-soft-accent p-4 text-center">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Ruangan Secondary</p>
                    <p class="mt-1 text-lg font-bold text-slate-800">{{ $ruanganCadanganList->isNotEmpty() ? $ruanganCadanganList->implode(', ') : '-' }}</p>
                </div>
            </div>

            <form method="GET" action="{{ route('ruangan') }}" class="mt-6 filter-panel" data-auto-filter-target="#ruangan-stok-table-area">
                <div class="grid gap-4">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Pilih Ruangan</span>
                        <select name="ruangan_id" class="brand-input w-full bg-white" data-auto-submit-select>
                            @foreach (($ruanganListGuru ?? collect()) as $ruanganPilihan)
                                <option value="{{ $ruanganPilihan->id }}" {{ (int) ($filters['ruangan_id'] ?? $ruangan->id) === (int) $ruanganPilihan->id ? 'selected' : '' }}>
                                    {{ $ruanganPilihan->nama_ruangan }} — {{ ($ruanganPilihan->pivot->utama ?? false) ? 'Utama' : 'Secondary' }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <div class="grid gap-4 md:grid-cols-12">
                        <label class="flex flex-col gap-[6px] md:col-span-4">
                            <span class="filter-field__label">Cari Kategori</span>
                            <div class="filter-search">
                                <input id="ruangan-kategori-input" type="text" name="kategori" value="{{ old('kategori', $filters['kategori'] ?? '') }}" data-rich-autocomplete="daftar-rekomendasi-kategori" class="brand-input w-full" placeholder="Cari kategori..." autocomplete="off">
                            </div>
                        </label>

                        <label class="flex flex-col gap-[6px] md:col-span-8">
                            <span class="filter-field__label">Cari barang</span>
                            <div class="filter-search">
                                <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7"></circle>
                                    <path d="M20 20l-3.5-3.5"></path>
                                </svg>
                                <input id="ruangan-barang-search-input" type="text" name="cari" value="{{ old('cari', $filters['cari'] ?? '') }}" class="filter-search__input pr-4" placeholder="Cari barang..." data-rich-autocomplete="daftar-rekomendasi-barang" autocomplete="off">
                            </div>
                        </label>
                    </div>

                    <datalist id="daftar-rekomendasi-kategori">
                        @foreach ($daftarKategori as $kategori)
                            <option value="{{ $kategori->nama_kategori }}" label="{{ $kategori->nama_kategori }} — {{ $kategori->barang_count }} barang"></option>
                        @endforeach
                    </datalist>

                    <datalist id="daftar-rekomendasi-barang">
                        @foreach ($daftarBarang as $barang)
                            <option value="{{ $barang->nama_barang }}" label="{{ $barang->nama_barang }} — B:{{ $barang->stok_baik }} · KB:{{ $barang->stok_kurang_baik }} · R:{{ $barang->stok_rusak }}" data-barang-id="{{ $barang->id }}"></option>
                        @endforeach
                    </datalist>

                    <div class="grid gap-4 md:grid-cols-3 xl:grid-cols-12">
                        <label class="flex flex-col gap-[6px] xl:col-span-4">
                            <span class="filter-field__label">Tipe Stok</span>
                            <select name="stok_tipe" class="brand-input w-full bg-white">
                                <option value="stok_total" {{ old('stok_tipe', $filters['stok_tipe'] ?? 'stok_total') === 'stok_total' ? 'selected' : '' }}>Total Stok</option>
                                <option value="stok_baik" {{ old('stok_tipe', $filters['stok_tipe'] ?? '') === 'stok_baik' ? 'selected' : '' }}>Stok Baik</option>
                                <option value="stok_kurang_baik" {{ old('stok_tipe', $filters['stok_tipe'] ?? '') === 'stok_kurang_baik' ? 'selected' : '' }}>Stok Kurang Baik</option>
                                <option value="stok_rusak" {{ old('stok_tipe', $filters['stok_tipe'] ?? '') === 'stok_rusak' ? 'selected' : '' }}>Stok Rusak</option>
                            </select>
                        </label>

                        <label class="flex flex-col gap-[6px] xl:col-span-4">
                            <span class="filter-field__label">Stok Min</span>
                            <input type="number" name="stok_min" value="{{ old('stok_min', $filters['stok_min'] ?? '') }}" class="filter-number" min="0" step="1" inputmode="numeric">
                        </label>

                        <label class="flex flex-col gap-[6px] xl:col-span-4">
                            <span class="filter-field__label">Stok Max</span>
                            <input type="number" name="stok_max" value="{{ old('stok_max', $filters['stok_max'] ?? '') }}" class="filter-number" min="0" step="1" inputmode="numeric">
                        </label>
                    </div>

                    <div class="filter-toolbar__footer">
                        <div class="filter-toolbar__sort">
                            <div class="grid gap-1">
                                <span class="filter-field__label">Urutkan Stok</span>
                                <select name="stok_jenis" class="brand-input min-w-[190px] bg-white">
                                    <option value="semua" {{ old('stok_jenis', $filters['stok_jenis'] ?? 'semua') === 'semua' ? 'selected' : '' }}>Semua</option>
                                    <option value="stok_baik" {{ old('stok_jenis', $filters['stok_jenis'] ?? '') === 'stok_baik' ? 'selected' : '' }}>Stok Baik</option>
                                    <option value="stok_kurang_baik" {{ old('stok_jenis', $filters['stok_jenis'] ?? '') === 'stok_kurang_baik' ? 'selected' : '' }}>Stok Kurang Baik</option>
                                    <option value="stok_rusak" {{ old('stok_jenis', $filters['stok_jenis'] ?? '') === 'stok_rusak' ? 'selected' : '' }}>Stok Rusak</option>
                                </select>
                            </div>
                            <div class="grid gap-1">
                                <span class="filter-field__label">&nbsp</span>
                                <div class="flex flex-wrap gap-2">
                                    <button type="submit" name="arah" value="asc" class="table-action {{ old('arah', $filters['arah'] ?? 'desc') === 'asc' ? 'table-action--primary' : 'table-action--neutral' }}">↑ Naik</button>
                                    <button type="submit" name="arah" value="desc" class="table-action {{ old('arah', $filters['arah'] ?? 'desc') === 'desc' ? 'table-action--primary' : 'table-action--neutral' }}">↓ Turun</button>
                                </div>
                            </div>
                        </div>
                        <div class="filter-toolbar__actions">
                            <a href="{{ route('ruangan', ['ruangan_id' => $ruangan->id]) }}" class="brand-btn-reset">Reset</a>
                        </div>
                    </div>
                </div>
            </form>

            <div id="ruangan-stok-table-area" class="mt-6">
                <div class="brand-table-wrap">
                    <table class="brand-table">
                        <thead class="brand-thead">
                            <tr>
                                <th class="px-4 py-3">No</th>
                                <th class="px-4 py-3">Ruangan</th>
                                <th class="px-4 py-3">Kategori</th>
                                <th class="px-4 py-3">Barang</th>
                                <th class="px-4 py-3">Baik</th>
                                <th class="px-4 py-3">Kurang Baik</th>
                                <th class="px-4 py-3">Rusak</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @forelse ($barangList as $item)
                                <tr>
                                    <td class="px-4 py-3 text-slate-500">{{ $loop->iteration }}</td>
                                    <td class="px-4 py-3">{{ $item->ruangan?->nama_ruangan ?? ($ruangan->nama_ruangan ?? '-') }}</td>
                                    <td class="px-4 py-3">{{ $item->barang?->kategori?->nama_kategori ?? '-' }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $item->barang->nama_barang ?? '-' }}</td>
                                    <td class="px-4 py-3">{{ $item->stok_baik }}</td>
                                    <td class="px-4 py-3">{{ $item->stok_kurang_baik }}</td>
                                    <td class="px-4 py-3">{{ $item->stok_rusak }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-6 text-center text-slate-500">Belum ada stok barang di ruangan ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </section>
@endsection
