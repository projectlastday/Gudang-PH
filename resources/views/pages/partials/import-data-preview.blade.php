@if (session('import_preview_data'))
    @php
        $preview = session('import_preview_data');
        $token = session('import_preview_token');
        $summary = $preview['summary'];
        $typeLabel = $preview['definition']['label'];
        $headers = $preview['headers'];
        $rows = $preview['rows'];
        $fieldLabels = [
            'created_at' => 'Tanggal',
            'nama_kategori' => 'Nama Kategori',
            'nama_barang' => 'Nama Barang',
            'kategori_nama' => 'Kategori',
            'nama_ruangan' => 'Nama Ruangan',
            'tipe_ruangan_label' => 'Tipe',
            'pic_username' => 'Penanggung Jawab (PIC)',
        ];
    @endphp

    <div class="brand-card mt-6" id="import-preview-section">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between border-b border-slate-100 pb-4 mb-6">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Preview Import: {{ $typeLabel }}</h3>
                <p class="text-sm text-slate-500">Terdapat {{ $summary['total'] }} baris data ditemukan.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <div class="flex items-center gap-2 rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">
                    <span>{{ $summary['new'] }} Baru</span>
                </div>
                <div class="flex items-center gap-2 rounded-lg bg-orange-50 px-3 py-1.5 text-xs font-semibold text-orange-700 ring-1 ring-orange-200">
                    <span>{{ $summary['duplicate'] }} Duplikat</span>
                </div>
                <div class="flex items-center gap-2 rounded-lg bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 ring-1 ring-red-200">
                    <span>{{ $summary['invalid'] }} Tidak Valid</span>
                </div>
            </div>
        </div>

        <div class="mb-6 grid gap-4 lg:grid-cols-[1fr_auto]">
            <div class="relative">
                <input type="text" id="import-search" placeholder="Cari data dalam preview..." class="brand-input w-full pl-10" list="import-search-list">
                <div class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                </div>
                <datalist id="import-search-list">
                    @foreach ($rows as $row)
                        @foreach ($row['data'] as $val)
                            @if(is_string($val) && !empty($val))
                                <option value="{{ $val }}">
                            @endif
                        @endforeach
                    @endforeach
                </datalist>
            </div>
            <div class="flex items-center gap-2 text-sm text-slate-600">
                <span id="selected-count">{{ $summary['selected'] }}</span> baris dipilih untuk diimport.
            </div>
        </div>

        <form method="POST" action="{{ route('admin.website-settings.import.confirm') }}" data-confirm-message="Lanjutkan import data terpilih?">
            @csrf
            <input type="hidden" name="import_token" value="{{ $token }}">

            <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white mb-6">
                <table class="min-w-full text-sm" id="preview-table">
                    <thead class="bg-slate-50 text-slate-700">
                        <tr>
                            <th class="w-10 px-4 py-3 text-center">
                                <input type="checkbox" id="check-all-import" checked>
                            </th>
                            <th class="px-4 py-3 text-left font-semibold">Status</th>
                            @foreach ($headers as $header)
                                <th class="px-4 py-3 text-left font-semibold">{{ $fieldLabels[$header] ?? $header }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($rows as $index => $row)
                            <tr class="preview-row hover:bg-slate-50 transition-colors" data-search-content="{{ strtolower(implode(' ', array_filter($row['data'], fn($v) => is_string($v)))) }}">
                                <td class="px-4 py-3 text-center">
                                    <input type="checkbox" name="rows[]" value="{{ $index }}" class="row-checkbox" {{ $row['selected'] ? 'checked' : '' }} {{ $row['status'] === 'Tidak Valid' ? 'disabled' : '' }}>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($row['status'] === 'Baru')
                                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-800">
                                            Baru
                                        </span>
                                    @elseif ($row['status'] === 'Duplikat')
                                        <span class="inline-flex items-center rounded-full bg-orange-100 px-2.5 py-0.5 text-xs font-medium text-orange-800" title="{{ implode(', ', $row['messages']) }}">
                                            Duplikat
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-800" title="{{ implode(', ', $row['messages']) }}">
                                            Tidak Valid
                                        </span>
                                    @endif
                                </td>
                                @foreach ($row['data'] as $field => $value)
                                    <td class="px-4 py-3 text-slate-600">
                                        {{ $value ?: '-' }}
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-slate-500 italic">
                    * Baris dengan status "Tidak Valid" tidak dapat dipilih. Baris "Duplikat" secara default tidak dipilih untuk menghindari redundansi.
                </p>
                <div class="flex gap-3">
                    <button type="submit" name="action" value="cancel" class="brand-btn-secondary">Batal</button>
                    <button type="submit" name="action" value="import" class="brand-btn-primary">Import Data Terpilih</button>
                </div>
            </div>
        </form>
    </div>

@endif
