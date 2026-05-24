@php
    $isInline = $isInline ?? false;
    $wrapperClass = $wrapperClass ?? 'grid gap-6 xl:grid-cols-3';
@endphp

<section class="{{ $wrapperClass }} ruangan-detail-content w-full min-w-0 max-w-full overflow-hidden">
    <div class="xl:col-span-1 space-y-6 min-w-0 max-w-full">
        <div class="brand-card {{ $isInline ? 'brand-card-soft-accent' : '' }}">
            <div class="space-y-3">
                <div>
                    <h2 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $ruangan->nama_ruangan }}</h2>
                </div>
            </div>

            @if ($errors->any())
                <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $errors->first() }}</div>
            @endif

            <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-3 xl:grid-cols-1">
                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Tipe</p>
                    <p class="mt-2 text-sm font-semibold text-slate-900">{{ $ruangan->tipeLabel() }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">PIC Utama</p>
                    <p class="mt-2 text-sm font-semibold text-slate-900">{{ $ruangan->pic?->username ?? '-' }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4 sm:col-span-3 xl:col-span-1">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Secondary</p>
                    @php($secondaryLinks = $ruangan->guruLinks->filter(fn ($guruLink) => (bool) ($guruLink->pivot->secondary ?? false) && ! (bool) ($guruLink->pivot->utama ?? false))->values())
                    @forelse ($secondaryLinks as $guruLink)
                        <p class="mt-2 text-sm font-semibold text-slate-900">
                            {{ $guruLink->username }}

                        </p>
                    @empty
                        <p class="mt-2 text-sm font-semibold text-slate-500">Tidak ada akun secondary.</p>
                    @endforelse
                </div>
                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Jumlah Barang</p>
                    <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $barangList->count() }}</p>
                </div>
            </div>

            <form id="ruangan-update-form" action="{{ route('ruangan.update', $ruangan->id) }}" method="POST" class="mt-6 grid gap-4">
                @csrf
                @method('PUT')
                <label class="grid gap-2">
                    <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Nama Ruangan</span>
                    <input type="text" name="nama_ruangan" value="{{ old('nama_ruangan', $ruangan->nama_ruangan) }}" class="brand-input w-full bg-slate-50">
                </label>
                <label class="grid gap-2">
                    <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tipe</span>
                    <select name="tipe_ruangan" class="brand-input w-full bg-slate-50">
                        @foreach ($tipeOptions as $value => $label)
                            <option value="{{ $value }}" {{ old('tipe_ruangan', $ruangan->tipe_ruangan) === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="grid gap-2">
                    <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">PIC Utama</span>
                    <div class="relative">
                        <input type="text"
                               name="pic_user_name_display"
                               data-rich-autocomplete="pic_user_id_list_detail"
                               data-ruangan-pic-display
                               class="brand-input w-full bg-slate-50"
                               placeholder="Belum dipilih"
                               value="{{ old('pic_user_name_display', $ruangan->pic?->username ?? '') }}"
                               autocomplete="off">
                        <input type="hidden" name="pic_user_id" data-ruangan-pic-hidden data-ruangan-primary-select value="{{ old('pic_user_id', $ruangan->pic?->id ?? '') }}">
                        <datalist id="pic_user_id_list_detail" data-ruangan-pic-list>
                            <option value="">Belum dipilih</option>
                            @foreach ($picList as $pic)
                                <option value="{{ $pic->username }}" data-id="{{ $pic->id }}" label="{{ $pic->username }} — {{ $pic->roleLabel() }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                </label>
                <div class="grid gap-2 lg:col-span-2" data-ruangan-secondary-picker>
                    <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">PIC Secondary</span>
                    <div class="secondary-room-selected" data-ruangan-secondary-summary>Pilih PIC secondary...</div>
                    <div class="secondary-room-picker">
                        @php($selectedSecondaryIds = collect(old('secondary_user_ids', $secondaryLinks->pluck('id')->all()))->map(fn ($id) => (string) $id)->all())
                        @foreach (($picSecondaryList ?? collect()) as $pic)
                            @php($secondaryChecked = in_array((string) $pic->id, $selectedSecondaryIds, true))
                            <label class="secondary-room-option">
                                <input type="checkbox" name="secondary_user_ids[]" value="{{ $pic->id }}" data-ruangan-secondary-option {{ $secondaryChecked ? 'checked' : '' }}>
                                <span class="secondary-room-option__body">
                                    <span class="secondary-room-option__check">✓</span>
                                    <span class="secondary-room-option__text">
                                        <span class="secondary-room-option__name" data-ruangan-secondary-name>{{ $pic->username }}</span>
                                        <span class="secondary-room-option__meta">{{ $pic->roleLabel() }}</span>
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <label class="grid gap-2">
                    <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal</span>
                    <input type="text" name="tanggal" value="{{ old('tanggal', optional($ruangan->created_at)->timezone(config('app.timezone'))->format('Y-m-d H:i')) }}" class="brand-input w-full bg-slate-50">
                </label>
            </form>
        </div>

    </div>

    <div class="grid gap-6 xl:col-span-2 min-w-0 max-w-full">
        <div class="brand-card {{ $isInline ? 'brand-card-soft-accent' : '' }}">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Barang di Ruangan Ini</h3>
            </div>
            <div class="mt-5 brand-table-wrap">
                <table class="brand-table">
                    <thead class="brand-thead">
                        <tr>
                            <th class="px-4 py-3">No</th>
                            <th class="px-4 py-3">Kategori</th>
                            <th class="px-4 py-3">Barang</th>
                            <th class="px-4 py-3">Baik</th>
                            <th class="px-4 py-3">Kurang Baik</th>
                            <th class="px-4 py-3">Rusak</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($barangList as $stok)
                            <tr>
                                <td class="px-4 py-3 text-slate-500">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3">{{ $stok->barang?->kategori?->nama_kategori ?? '-' }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $stok->barang?->nama_barang ?? '-' }}</td>
                                <td class="px-4 py-3">{{ $stok->stok_baik }}</td>
                                <td class="px-4 py-3">{{ $stok->stok_kurang_baik }}</td>
                                <td class="px-4 py-3">{{ $stok->stok_rusak }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada barang di ruangan ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="brand-card {{ $isInline ? 'brand-card-soft-accent' : '' }}">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Riwayat Barang Keluar ke Ruangan</h3>
            </div>
            <div class="mt-5 brand-table-wrap">
                <table class="brand-table">
                    <thead class="brand-thead"><tr><th class="px-4 py-3">No</th><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Pengaju</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Ulasan</th><th class="px-4 py-3">Jumlah Barang</th></tr></thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($riwayatKeluar as $item)
                            <tr>
                                <td class="px-4 py-3 text-slate-500">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ optional($item->tanggal_keluar)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3">{{ $item->requester?->username ?? '-' }}</td>
                                <td class="px-4 py-3">{{ ucfirst($item->status) }}</td>
                                <td class="px-4 py-3">{{ $item->ulasan }}</td>
                                <td class="px-4 py-3">{{ $item->detail->count() }} barang</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada riwayat barang keluar untuk ruangan ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="brand-card {{ $isInline ? 'brand-card-soft-accent' : '' }}">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Riwayat Pindah Barang</h3>
            </div>
            <div class="mt-5 grid gap-4 lg:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 p-4">
                    <h4 class="font-semibold text-slate-900">Pindah Masuk</h4>
                    <div class="mt-3 space-y-3 text-sm">
                        @forelse ($riwayatMutasiMasuk as $mutasi)
                            <a href="{{ route('pindah-barang', ['detail' => $mutasi->id]) }}" class="block rounded-xl bg-slate-50 px-3 py-3 transition hover:bg-slate-100">
                                <p class="font-medium text-slate-900">{{ $mutasi->asal?->nama_ruangan ?? '-' }} → {{ $mutasi->tujuan?->nama_ruangan ?? '-' }}</p>
                                <p class="text-slate-500">{{ optional($mutasi->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
                            </a>
                        @empty
                            <p class="text-slate-500">Belum ada pindah ruangan masuk.</p>
                        @endforelse
                    </div>
                </div>
                <div class="rounded-2xl border border-slate-200 p-4">
                    <h4 class="font-semibold text-slate-900">Pindah Ruangan Keluar</h4>
                    <div class="mt-3 space-y-3 text-sm">
                        @forelse ($riwayatMutasiKeluar as $mutasi)
                            <a href="{{ route('pindah-barang', ['detail' => $mutasi->id]) }}" class="block rounded-xl bg-slate-50 px-3 py-3 transition hover:bg-slate-100">
                                <p class="font-medium text-slate-900">{{ $mutasi->asal?->nama_ruangan ?? '-' }} → {{ $mutasi->tujuan?->nama_ruangan ?? '-' }}</p>
                                <p class="text-slate-500">{{ optional($mutasi->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
                            </a>
                        @empty
                            <p class="text-slate-500">Belum ada pindah ruangan keluar.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-2 w-full ruangan-detail-actions-row">
        <div class="w-full flex items-stretch gap-3">
            <button type="submit" form="ruangan-update-form" class="brand-btn-primary flex-1">Update Ruangan</button>
            <button type="button" class="brand-btn-danger ruangan-detail-delete-btn" data-delete-modal-open="ruangan-delete-modal">
                Hapus Ruangan
            </button>
        </div>
    </div>

    <div id="ruangan-delete-modal" data-delete-modal-id="ruangan-delete-modal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
        <div class="absolute inset-0 bg-slate-900/40" data-delete-modal-close></div>
        <div class="relative flex min-h-screen items-center justify-center p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-slate-200 text-center">
                <div class="flex justify-center mb-4">
                    <div class="rounded-full bg-red-50 p-3">
                        <svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                        </svg>
                    </div>
                </div>
                <h3 class="text-lg font-semibold text-slate-900">Konfirmasi Hapus</h3>
                <p class="mt-2 text-sm text-slate-600">Bagaimana Anda ingin menghapus ruangan ini?</p>

                <div class="mt-6 grid gap-3">
                    <form method="POST" action="{{ route('ruangan.hapus', $ruangan->id) }}">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="restore_stock" value="1">
                        <button type="submit" class="brand-btn-danger w-full justify-center py-3">Hapus & Kembalikan Stok</button>
                    </form>

                    <form method="POST" action="{{ route('ruangan.hapus', $ruangan->id) }}">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="restore_stock" value="0">
                        <button type="submit" class="brand-btn-secondary w-full justify-center py-3 border-red-200 text-red-600 hover:bg-red-50">Hapus Saja (Tanpa Balik Stok)</button>
                    </form>
                </div>

                <div class="mt-6 pt-4 border-t border-slate-100">
                    <button type="button" class="text-sm font-medium text-slate-500 hover:text-slate-700" data-delete-modal-close>Batal</button>
                </div>
            </div>
        </div>
    </div>

</section>
