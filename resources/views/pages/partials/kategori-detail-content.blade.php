@php
    $isInline = $isInline ?? false;
    $wrapperClass = $wrapperClass ?? 'grid gap-6 xl:grid-cols-3';
    $showTag = $showTag ?? true;
    $detailMode = $detailMode ?? 'edit';
    $restoreRoute = $restoreRoute ?? null;
    $deleteRoute = $deleteRoute ?? null;
    $closeRoute = $closeRoute ?? null;
    $hideOpenPageButtons = $hideOpenPageButtons ?? false;
    $isRestoreMode = $detailMode === 'restore';
@endphp

<section class="{{ $wrapperClass }}">
        <div class="brand-card {{ $isInline ? 'brand-card-soft-accent xl:col-span-1' : 'xl:col-span-1' }}">
            <div class="space-y-3">
                @if ($showTag)
                    <span class="kategori-detail-tag">Kategori</span>
                @endif
                <div>
                    <h2 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $kategori->nama_kategori }}</h2>
                </div>
            </div>

            @if ($errors->any())
                <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $errors->first() }}</div>
            @endif

            <div class="mt-6 grid gap-3">
                <div class="kategori-detail-stat">
                    <p class="kategori-detail-stat__label">Jumlah Barang</p>
                    <p class="kategori-detail-stat__value">{{ $barangList->count() }}</p>
                </div>
            </div>

            @if (! $isRestoreMode)
                <form id="kategori-update-form-{{ $kategori->id }}" action="{{ route('kategori.update', $kategori->id) }}" method="POST" class="mt-6 grid gap-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="redirect_to" value="{{ $isInline ? 'inline' : 'detail' }}">

                    <div class="grid gap-2">
                        <label for="nama_kategori" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Nama Kategori</label>
                        <input id="nama_kategori" name="nama_kategori" type="text" class="brand-input w-full bg-slate-50" value="{{ old('nama_kategori', $kategori->nama_kategori) }}" placeholder="Contoh: ATK">
                    </div>

                    <div class="grid gap-2">
                        <label for="tanggal" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal</label>
                        <input id="tanggal" name="tanggal" type="text" class="brand-input w-full bg-slate-50" value="{{ old('tanggal', optional($kategori->created_at)->timezone(config('app.timezone'))->format('Y-m-d H:i')) }}" placeholder="YYYY-MM-DD HH:MM">
                    </div>

                </form>

                <div class="kategori-detail-actions">
                    <button type="submit" form="kategori-update-form-{{ $kategori->id }}" class="brand-btn-primary kategori-detail-actions__button">Update Kategori</button>
                    <button type="button" class="brand-btn-danger kategori-detail-actions__button" data-delete-modal-open="kategori-delete-modal-{{ $kategori->id }}">Hapus Kategori</button>
                </div>

                <div id="kategori-delete-modal-{{ $kategori->id }}" data-delete-modal-id="kategori-delete-modal-{{ $kategori->id }}" class="fixed inset-0 z-50 hidden" aria-hidden="true">
                    <div class="absolute inset-0 bg-slate-900/40" data-delete-modal-close></div>
                    <div class="relative flex min-h-screen items-center justify-center p-4">
                        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-slate-200 text-center">
                            <h3 class="text-lg font-semibold text-slate-900">Konfirmasi Hapus Kategori</h3>
                            <p class="mt-2 text-sm text-slate-600">Pilih apakah barang di dalam kategori ini juga ikut dihapus.</p>

                            <div class="mt-6 grid gap-3">
                                <form method="POST" action="{{ route('kategori.hapus', $kategori->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="hapus_barang" value="1">
                                    <button type="submit" class="brand-btn-danger w-full justify-center py-3">Hapus Kategori + Barang</button>
                                </form>

                                <form method="POST" action="{{ route('kategori.hapus', $kategori->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="hapus_barang" value="0">
                                    <button type="submit" class="brand-btn-secondary w-full justify-center py-3">Hapus Kategori Saja</button>
                                </form>
                            </div>

                            <div class="mt-6 pt-4 border-t border-slate-100">
                                <button type="button" class="text-sm font-medium text-slate-500 hover:text-slate-700" data-delete-modal-close>Batal</button>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="mt-6 grid gap-4">
                    <div class="grid gap-2">
                        <label class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Nama Kategori</label>
                        <input type="text" class="brand-input w-full bg-slate-50" value="{{ $kategori->nama_kategori }}" readonly>
                    </div>
                    <div class="grid gap-2">
                        <label class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal</label>
                        <input type="text" class="brand-input w-full bg-slate-50" value="{{ optional($kategori->created_at)->timezone(config('app.timezone'))->format('Y-m-d H:i') }}" readonly>
                    </div>
                </div>
                <div class="kategori-detail-actions mt-4">
                    @if ($restoreRoute)
                        <form action="{{ $restoreRoute }}" method="POST" class="inline-flex w-full sm:w-auto" data-confirm-message="Pulihkan data ini?">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="brand-btn-primary kategori-detail-actions__button">Pulihkan</button>
                        </form>
                    @endif
                    @if ($closeRoute)
                        <form method="GET" action="{{ $closeRoute }}" class="inline-flex w-full sm:w-auto">
                            <button type="submit" class="brand-btn-secondary kategori-detail-actions__button">Tutup Detail</button>
                        </form>
                    @endif
                    @if ($deleteRoute)
                        <form action="{{ $deleteRoute }}" method="POST" class="inline-flex w-full sm:w-auto" data-confirm-message="Hapus permanen data ini?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="brand-btn-danger kategori-detail-actions__button">Hapus</button>
                        </form>
                    @endif
                </div>
            @endif
        </div>

        <div class="grid min-w-0 gap-6 xl:col-span-2">
            <div class="brand-card min-w-0 {{ $isInline ? 'brand-card-soft-accent' : '' }}">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">Barang dalam Kategori Ini</h3>
                    </div>
                    @if (! $hideOpenPageButtons)
                        <div class="flex flex-wrap gap-2">
                            @if (auth()->user()->hasPermission('barang.view'))
                                <a href="{{ route('barang', ['kategori' => $kategori->nama_kategori]) }}" class="table-action table-action--neutral whitespace-nowrap">Buka Halaman</a>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="mt-5 brand-table-wrap">
                    <table class="brand-table">
                        <thead class="brand-thead">
                            <tr>
                                <th class="px-4 py-3">No</th>
                                <th class="px-4 py-3">Nama Barang</th>
                                <th class="px-4 py-3">Stok Baik</th>
                                <th class="px-4 py-3">Kurang Baik</th>
                                <th class="px-4 py-3">Rusak</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @forelse ($barangList as $barang)
                                <tr>
                                    <td class="px-4 py-3 text-slate-500">{{ $loop->iteration }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $barang->nama_barang }}</td>
                                    <td class="px-4 py-3">{{ $barang->stok_baik }}</td>
                                    <td class="px-4 py-3">{{ $barang->stok_kurang_baik }}</td>
                                    <td class="px-4 py-3">{{ $barang->stok_rusak }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada barang pada kategori ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="brand-card min-w-0 {{ $isInline ? 'brand-card-soft-accent' : '' }}">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">Barang Masuk Terkait</h3>
                    </div>
                    @if (! $hideOpenPageButtons && auth()->user()->hasPermission('barang_masuk.view'))
                        <a href="{{ route('barang-masuk', ['kategori' => $kategori->nama_kategori]) }}" class="table-action table-action--neutral whitespace-nowrap">Buka Halaman</a>
                    @endif
                </div>

                <div class="mt-5 brand-table-wrap">
                    <table class="brand-table">
                        <thead class="brand-thead">
                            <tr>
                                <th class="px-4 py-3">No</th>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3">Sumber</th>
                                <th class="px-4 py-3">Barang</th>
                                <th class="px-4 py-3">Total Qty</th>
                                <th class="px-4 py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @forelse ($riwayatBarangMasuk as $item)
                                <tr>
                                    <td class="px-4 py-3 text-slate-500">{{ $loop->iteration }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ $item['tanggal'] ?? '-' }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $item['sumber'] ?: '-' }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $item['barang'] ?: '-' }}</td>
                                    <td class="px-4 py-3">{{ $item['total_qty'] }}</td>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('barang-masuk.edit', $item['id']) }}" class="table-action table-action--neutral">Detail</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada barang masuk terkait kategori ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="brand-card min-w-0 {{ $isInline ? 'brand-card-soft-accent' : '' }}">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">Barang Keluar Terkait</h3>
                    </div>
                    @if (! $hideOpenPageButtons && auth()->user()->hasPermission('barang_keluar.view'))
                        <a href="{{ route('barang-keluar', ['kategori' => $kategori->nama_kategori]) }}" class="table-action table-action--neutral whitespace-nowrap">Buka Halaman</a>
                    @endif
                </div>

                <div class="mt-5 brand-table-wrap">
                    <table class="brand-table">
                        <thead class="brand-thead">
                            <tr>
                                <th class="px-4 py-3">No</th>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Barang</th>
                                <th class="px-4 py-3">Total Qty</th>
                                <th class="px-4 py-3">Ulasan</th>
                                <th class="px-4 py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @forelse ($riwayatBarangKeluar as $item)
                                <tr>
                                    <td class="px-4 py-3 text-slate-500">{{ $loop->iteration }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ $item['tanggal'] ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        <span class="status-badge status-badge--{{ $item['status'] }}">{{ ucfirst($item['status']) }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">{{ $item['barang'] ?: '-' }}</td>
                                    <td class="px-4 py-3">{{ $item['total_qty'] }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $item['ulasan'] ?: '-' }}</td>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('barang-keluar.edit', $item['id']) }}" class="table-action table-action--neutral">Detail</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-6 text-center text-slate-500">Belum ada barang keluar terkait kategori ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
