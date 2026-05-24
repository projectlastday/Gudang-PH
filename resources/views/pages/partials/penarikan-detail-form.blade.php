@php
    $isInline = $isInline ?? false;
    $wrapperClass = $wrapperClass ?? 'grid gap-6 xl:grid-cols-3';
    $isManager = auth()->user()->isManager() || auth()->user()->isAdmin();
    $statusLabel = match ($transaksi->status) {
        'pending' => 'Pending',
        'rejected' => 'Ditolak',
        default => 'Disetujui',
    };
@endphp

<section class="{{ $wrapperClass }}">
        @if ($canEdit)
            <form id="penarikan-update-form" method="POST" action="{{ route('barang-keluar.update', $transaksi->id) }}" class="contents">
                @csrf
                @method('PUT')
        @endif
            <div class="brand-card {{ $isInline ? 'brand-card-soft-accent xl:col-span-1' : 'xl:col-span-1' }}">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Detail Barang Keluar</h2>
                    </div>
                    <span class="status-badge status-badge--{{ $transaksi->status }}">{{ $statusLabel }}</span>
                </div>

                <div class="mt-6 grid gap-4">
                    <div class="rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200">
                        <div class="grid gap-3 text-sm text-slate-600">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Pengaju</p>
                                <p class="mt-1 font-medium text-slate-900">{{ $transaksi->requester?->username ?? '-' }}</p>
                            </div>
                            @if ($transaksi->alasan_penolakan)
                                <div class="border-l-4 border-red-300 pl-3">
                                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-red-500">Alasan Penolakan</p>
                                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $transaksi->alasan_penolakan }}</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <label for="tanggal_keluar" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal</label>
                        <input id="tanggal_keluar" name="tanggal_keluar" type="text" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" value="{{ old('tanggal_keluar', optional($transaksi->tanggal_keluar)->timezone(config('app.timezone'))->format('Y-m-d H:i')) }}" placeholder="YYYY-MM-DD HH:MM" {{ $canEdit ? '' : 'readonly' }}>
                        @error('tanggal_keluar')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid gap-2">
                        <label for="ruangan_name_display_detail" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Ruangan <span class="normal-case text-slate-400">(opsional)</span></label>
                        @if ($canEdit)
                            <div class="relative">
                                <input type="hidden" name="ruangan_id" id="ruangan_id_hidden_detail" value="{{ old('ruangan_id', $transaksi->ruangan_id ?? $userRuangan?->id ?? '') }}">
                                <input id="ruangan_name_display_detail" name="ruangan_name_display" type="text" data-rich-autocomplete="daftar-ruangan-penarikan-detail" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" placeholder="Belum dipilih" value="{{ $ruanganNameTerpilih ?? '' }}" autocomplete="off">
                            </div>
                            <datalist id="daftar-ruangan-penarikan-detail">
                                <option value="">Belum dipilih</option>
                                @foreach (($ruanganList ?? collect()) as $ruangan)
                                    @php
                                        $picUsername = $ruangan->pic?->username;
                                        $secondaryUsers = $ruangan->guruLinks
                                            ->reject(fn ($user) => (bool) ($user->pivot->utama ?? false))
                                            ->pluck('username')
                                            ->filter()
                                            ->reject(fn ($username) => $picUsername && $username === $picUsername)
                                            ->values();
                                        $metaParts = [
                                            $picUsername ? 'PIC Utama: ' . $picUsername : 'Belum ada PIC Utama',
                                        ];
                                        if ($secondaryUsers->isNotEmpty()) {
                                            $metaParts[] = 'Secondary: ' . $secondaryUsers->implode(', ');
                                        }
                                    @endphp
                                    <option value="{{ $ruangan->nama_ruangan }}" label="{{ $ruangan->nama_ruangan }} — {{ implode(' · ', $metaParts) }}" data-id="{{ $ruangan->id }}"></option>
                                @endforeach
                            </datalist>
                        @else
                            <input type="hidden" name="ruangan_id" value="{{ old('ruangan_id', $transaksi->ruangan_id ?? $userRuangan?->id ?? '') }}">
                            <input type="text" class="brand-input w-full bg-slate-50" value="{{ $transaksi->ruangan?->nama_ruangan ?? $userRuangan?->nama_ruangan ?? '-' }}" readonly>
                        @endif
                        @error('ruangan_id')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid gap-2">
                        <label for="ulasan" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Ulasan</label>
                        <div class="relative">
                            <textarea id="ulasan" name="ulasan" class="min-h-[102px] w-full rounded-lg border border-gray-200 bg-slate-50 px-4 py-3 pr-4 text-sm text-gray-700 placeholder:text-gray-400 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-400" placeholder="Tulis ulasan barang keluar..." {{ $canEdit ? '' : 'readonly' }}>{{ old('ulasan', $transaksi->ulasan) }}</textarea>

                        </div>
                        @error('ulasan')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                @if ($transaksi->reviewer)
                    <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                        Ditinjau oleh <span class="font-semibold text-slate-900">{{ $transaksi->reviewer->username }}</span>
                        @if ($transaksi->reviewed_at)
                            pada {{ $transaksi->reviewed_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                        @endif
                    </div>
                @endif

            </div>

            <div class="brand-card {{ $isInline ? 'brand-card-soft-accent xl:col-span-2' : 'xl:col-span-2' }}">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                    <div>
                        <h2 class="mt-3 text-lg font-semibold text-slate-900">Daftar Barang</h2>
                    </div>
                    <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center lg:justify-end">
                        @if ($canEdit)
                            <button type="button" class="brand-btn-primary w-full lg:w-auto whitespace-nowrap col-span-2 sm:col-auto" data-add-item>+ Tambah Barang</button>
                        @endif
                    </div>
                </div>

                @if ($errors->has('global'))
                    <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                        {{ $errors->first('global') }}
                    </div>
                @endif

                @if ($errors->has('items'))
                    <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                        {{ $errors->first('items') }}
                    </div>
                @endif

                <datalist id="daftar-barang-keluar">
                    @foreach ($barangList as $barang)
                        <option value="{{ $barang->nama_barang }}" label="{{ $barang->nama_barang }} — B:{{ $barang->stok_baik }} · KB:{{ $barang->stok_kurang_baik }} · R:{{ $barang->stok_rusak }}" data-barang-id="{{ $barang->id }}"></option>
                    @endforeach
                </datalist>

                <div class="mt-6 space-y-4" data-items-wrapper>
                    @foreach ($items as $index => $item)
                        <div class="rounded-2xl border border-dashed border-orange-200 bg-orange-50/40 p-4 sm:p-5" data-item-row>
                            <div class="flex flex-col gap-4 lg:grid lg:grid-cols-[minmax(0,1fr)_96px_128px_96px_auto] lg:items-end lg:gap-4">
                                <label class="flex flex-col gap-[6px]">
                                    <span class="filter-field__label">Cari Barang</span>
                                    <div class="relative">
                                        <input id="barang-keluar-item-{{ $index }}" name="items[{{ $index }}][barang_nama]" type="text" data-rich-autocomplete="daftar-barang-keluar" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" class="brand-input w-full bg-white pr-4" value="{{ old('items.' . $index . '.barang_nama', $item['barang_nama'] ?? '') }}" placeholder="Ketik nama barang..." {{ $canEdit ? '' : 'readonly' }}>
                                    </div>
                                    <input type="hidden" name="items[{{ $index }}][barang_id]" value="{{ $item['barang_id'] ?? '' }}">
                                </label>

                                <div class="grid grid-cols-3 gap-3 lg:contents">
                                    <label class="flex flex-col gap-[6px]">
                                        <span class="filter-field__label whitespace-nowrap">Baik</span>
                                        <input type="number" name="items[{{ $index }}][jumlah_baik]" class="brand-input w-full bg-white" value="{{ $item['jumlah_baik'] ?? 0 }}" min="0" {{ $canEdit ? '' : 'readonly' }}>
                                    </label>

                                    <label class="flex flex-col gap-[6px]">
                                        <span class="filter-field__label whitespace-nowrap lg:hidden">Kurang</span>
                                        <span class="filter-field__label hidden lg:inline whitespace-nowrap">Kurang Baik</span>
                                        <input type="number" name="items[{{ $index }}][jumlah_kurang_baik]" class="brand-input w-full bg-white" value="{{ $item['jumlah_kurang_baik'] ?? 0 }}" min="0" {{ $canEdit ? '' : 'readonly' }}>
                                    </label>

                                    <label class="flex flex-col gap-[6px]">
                                        <span class="filter-field__label whitespace-nowrap">Rusak</span>
                                        <input type="number" name="items[{{ $index }}][jumlah_rusak]" class="brand-input w-full bg-white" value="{{ $item['jumlah_rusak'] ?? 0 }}" min="0" {{ $canEdit ? '' : 'readonly' }}>
                                    </label>
                                </div>

                                @if ($canEdit)
                                    <div class="flex justify-end lg:block">
                                        <button type="button" class="table-action table-action--danger w-full lg:w-auto" data-remove-item>Hapus</button>
                                    </div>
                                @endif

                                @if ($errors->has('items.' . $index . '.barang_nama') || $errors->has('items.' . $index . '.jumlah_baik'))
                                    <div class="lg:col-span-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                                        @error('items.' . $index . '.barang_nama')
                                            <p>{{ $message }}</p>
                                        @enderror
                                        @error('items.' . $index . '.jumlah_baik')
                                            <p>{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4 flex items-center justify-between gap-4 rounded-xl bg-slate-50 px-4 py-3 text-sm">
                    <span class="text-slate-500">Ringkasan item transaksi</span>
                    <div class="font-semibold text-slate-900">Total barang: <span data-total-items>{{ count($items) }}</span></div>
                </div>
            </div>

            @if ($canEdit)
                </form>
            @endif

            @if ($canReview)
                <section class="mt-6 brand-card {{ $isInline ? 'brand-card-soft-accent' : '' }} col-span-full w-full min-w-0">
                    <p class="mb-3 text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Tinjau Permintaan</p>
                    <div class="flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('barang-keluar.setujui', $transaksi->id) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="brand-btn-primary">Setujui</button>
                        </form>
                    </div>
                    <form method="POST" action="{{ route('barang-keluar.tolak', $transaksi->id) }}" class="mt-3 grid gap-3">
                        @csrf
                        @method('PATCH')
                        <label class="grid gap-2">
                            <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Alasan Penolakan</span>
                            <textarea name="alasan_penolakan" class="min-h-[96px] w-full rounded-lg border border-gray-200 bg-slate-50 px-4 py-3 text-sm text-gray-700 placeholder:text-gray-400 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-400" placeholder="Tulis alasan penolakan...">{{ old('alasan_penolakan') }}</textarea>
                        </label>
                        @error('alasan_penolakan')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                        <button type="submit" class="brand-btn-danger justify-self-start">Tolak</button>
                    </form>
                </section>
            @endif

            <div class="col-span-full mt-6 flex flex-col gap-3 sm:flex-row sm:items-center">
                @if ($canEdit)
                    <button type="submit" form="penarikan-update-form" class="brand-btn-primary w-full sm:flex-1">Update Transaksi</button>
                @endif
                @if (! $isInline)
                    <a href="{{ route('barang-keluar') }}" class="brand-btn-secondary w-full sm:flex-1">Batal</a>
                @endif
                @if ($canDelete)
                    <button type="button" class="brand-btn-danger w-full sm:w-auto sm:ml-auto" data-delete-modal-open>
                        Hapus Transaksi
                    </button>
                @endif
            </div>

    </section>

    @if ($canDelete)
        <div id="barang-keluar-delete-modal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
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
                    @if ($transaksi->isPending())
                        <p class="mt-2 text-sm text-slate-600">Transaksi masih pending dan belum memengaruhi stok. Yakin ingin menghapus?</p>

                        <div class="mt-6 grid gap-3">
                            <form method="POST" action="{{ route('barang-keluar.hapus', $transaksi->id) }}">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="restore_stock" value="0">
                                <button type="submit" class="brand-btn-danger w-full justify-center py-3">Hapus Transaksi</button>
                            </form>
                        </div>
                    @else
                        <p class="mt-2 text-sm text-slate-600">Bagaimana Anda ingin menghapus transaksi ini? Pilih salah satu opsi di bawah.</p>

                        <div class="mt-6 grid gap-3">
                            <form method="POST" action="{{ route('barang-keluar.hapus', $transaksi->id) }}">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="restore_stock" value="1">
                                <button type="submit" class="brand-btn-danger w-full justify-center py-3">Hapus & Kembalikan Stok</button>
                            </form>

                            <form method="POST" action="{{ route('barang-keluar.hapus', $transaksi->id) }}">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="restore_stock" value="0">
                                <button type="submit" class="brand-btn-secondary w-full justify-center py-3 border-red-200 text-red-600 hover:bg-red-50">Hapus Saja (Tanpa Balik Stok)</button>
                            </form>
                        </div>
                    @endif

                    <div class="mt-6 pt-4 border-t border-slate-100">
                        <button type="button" class="text-sm font-medium text-slate-500 hover:text-slate-700" data-delete-modal-close>Batal</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($canEdit)
        <template id="penarikan-item-template">
            <div class="rounded-2xl border border-dashed border-orange-200 bg-orange-50/40 p-4 sm:p-5" data-item-row>
                <div class="flex flex-col gap-4 lg:grid lg:grid-cols-[minmax(0,1fr)_96px_128px_96px_auto] lg:items-end lg:gap-4">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Cari Barang</span>
                        <div class="relative">
                            <input id="__ID__" name="__NAME__[barang_nama]" type="text" data-rich-autocomplete="daftar-barang-keluar" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" class="brand-input w-full bg-white pr-4" value="" placeholder="Ketik nama barang...">
                        </div>
                        <input type="hidden" name="__NAME__[barang_id]" value="">
                    </label>

                    <div class="grid grid-cols-3 gap-3 lg:contents">
                        <label class="flex flex-col gap-[6px]">
                            <span class="filter-field__label whitespace-nowrap">Baik</span>
                            <input type="number" name="__NAME__[jumlah_baik]" class="brand-input w-full bg-white" value="0" min="0">
                        </label>

                        <label class="flex flex-col gap-[6px]">
                            <span class="filter-field__label whitespace-nowrap lg:hidden">Kurang</span>
                            <span class="filter-field__label hidden lg:inline whitespace-nowrap">Kurang Baik</span>
                            <input type="number" name="__NAME__[jumlah_kurang_baik]" class="brand-input w-full bg-white" value="0" min="0">
                        </label>

                        <label class="flex flex-col gap-[6px]">
                            <span class="filter-field__label whitespace-nowrap">Rusak</span>
                            <input type="number" name="__NAME__[jumlah_rusak]" class="brand-input w-full bg-white" value="0" min="0">
                        </label>
                    </div>

                    <div class="flex justify-end lg:block">
                        <button type="button" class="table-action table-action--danger w-full lg:w-auto" data-remove-item>Hapus</button>
                    </div>
                </div>
            </div>
        </template>
    @endif
