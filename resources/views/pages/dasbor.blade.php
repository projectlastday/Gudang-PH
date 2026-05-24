@extends('layouts.app')

@section('content')
    @php
        $ikonRingkasan = [
            'Total Kategori' => 'tag',
            'Total Barang' => 'box',
            'Barang Masuk' => 'arrow-down-circle',
            'Barang Keluar' => 'arrow-up-circle',
            'Stok Opname' => 'clipboard-check',
            'Permintaan Keluar' => 'file-text',
        ];
    @endphp

    <div class="grid gap-4">
        @if (session('error'))
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                {{ session('error') }}
            </div>
        @endif

        <section class="grid grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-6">
            @foreach ($ringkasan as $item)
                <div class="dashboard-stat-card">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="dashboard-stat-label">{{ $item['label'] }}</p>
                            <div class="dashboard-stat-value">{{ $item['nilai'] }}</div>
                        </div>
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl text-slate-400">
                            @include('partials.icons.' . ($ikonRingkasan[$item['label']] ?? 'grid'))
                        </span>
                    </div>
                </div>
            @endforeach
        </section>

        <section class="grid grid-cols-1 gap-4 xl:grid-cols-12">
            <div class="col-span-1 xl:col-span-5 dashboard-card">
                <div class="dashboard-section-header">
                    <h3 class="dashboard-section-title">Stok Terdikit</h3>
                    <a href="{{ route('barang') }}" class="dashboard-section-link">Lihat barang</a>
                </div>

                <div class="brand-table-wrap" data-no-pagination="true">
                    <table class="brand-table text-xs">
                        <thead class="brand-thead">
                            <tr>
                                <th class="px-3 py-2 font-semibold">Barang</th>
                                <th class="px-3 py-2 font-semibold">Kategori</th>
                                <th class="px-3 py-2 font-semibold">Stok</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($stokPerluPerhatian as $item)
                                <tr>
                                    <td class="px-3 py-2 font-medium leading-4 text-slate-900">{{ $item['nama'] }}</td>
                                    <td class="px-3 py-2 leading-4 text-slate-600">{{ $item['kategori'] }}</td>
                                    <td class="px-3 py-2">
                                        <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-red-100 px-2 text-[11px] font-semibold text-red-600">{{ $item['stok'] }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="col-span-1 xl:col-span-7 grid gap-4">
                <div class="dashboard-card">
                    <div class="dashboard-section-header">
                        <h3 class="dashboard-section-title">Aktivitas Terakhir</h3>
                        <a href="{{ route('barang-masuk') }}" class="dashboard-section-link">Lihat</a>
                    </div>

                    <div class="divide-y divide-slate-200">
                        @foreach ($aktivitasTerakhir as $item)
                            <div class="dashboard-feed-row dashboard-feed-row--activity text-xs first:pt-0 last:pb-0">
                                <span class="inline-flex shrink-0 rounded-full px-2 py-0.5 font-semibold {{ $item['tipe'] === 'Masuk' ? 'bg-orange-100 text-[#E8711A]' : 'bg-slate-200 text-slate-600' }}">{{ $item['tipe'] }}</span>
                                <span class="dashboard-feed-strong">{{ $item['modul'] }}</span>
                                <span class="dashboard-feed-text">{{ $item['nama'] }}</span>
                                <span class="dashboard-feed-text">{{ $item['sumber'] }}</span>
                                <span class="dashboard-feed-date">{{ $item['tanggal'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="dashboard-section-header">
                        <h3 class="dashboard-section-title">Log Terakhir</h3>
                        @if (auth()->user()->isManager() || auth()->user()->isAdmin())
                            <a href="{{ route('log-edit') }}" class="dashboard-section-link">Lihat</a>
                        @endif
                    </div>

                    <div class="divide-y divide-slate-200">
                        @foreach ($logTerakhir as $item)
                            <div class="dashboard-feed-row dashboard-feed-row--log text-xs first:pt-0 last:pb-0">
                                <span class="inline-flex shrink-0 rounded-full px-2 py-0.5 font-semibold {{ $item['aksi'] === 'Hapus' ? 'bg-red-100 text-red-600' : 'bg-slate-200 text-slate-600' }}">{{ $item['aksi'] }}</span>
                                <span class="dashboard-feed-strong">{{ $item['tipe'] }}</span>
                                <span class="dashboard-feed-text">{{ $item['nama'] }}</span>
                                <span class="dashboard-feed-date">{{ $item['tanggal'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="dashboard-section-header">
                        <h3 class="dashboard-section-title">{{ (auth()->user()->isManager() || auth()->user()->isAdmin()) ? 'Permintaan Masuk' : 'Permintaan Saya' }}</h3>
                        <a href="{{ (auth()->user()->isManager() || auth()->user()->isAdmin()) ? route('barang-keluar', ['status' => ['pending']]) : route('barang-keluar') }}" class="dashboard-section-link">Lihat</a>
                    </div>

                    @if (count($permintaanMasuk))
                        <div class="divide-y divide-slate-200">
                            @foreach ($permintaanMasuk as $item)
                                <div class="flex items-start gap-3 py-3 text-xs first:pt-0 last:pb-0">
                                    <span class="status-badge status-badge--{{ $item['status'] }}">{{ match($item['status']) { 'pending' => 'Pending', 'rejected' => 'Ditolak', default => 'Disetujui' } }}</span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex min-w-0 items-center gap-2 text-slate-900">
                                            <span class="dashboard-request-title">{{ (auth()->user()->isManager() || auth()->user()->isAdmin()) ? $item['pengaju'] : $item['ulasan'] }}</span>
                                            <span class="shrink-0 text-slate-400">•</span>
                                            <span class="shrink-0 text-slate-500">{{ $item['jumlah_item'] }} item</span>
                                        </div>
                                        <div class="dashboard-request-desc">{{ (auth()->user()->isManager() || auth()->user()->isAdmin()) ? $item['ulasan'] : ($item['ringkasan'] ?: '-') }}</div>
                                    </div>
                                    <span class="shrink-0 text-slate-400">{{ $item['tanggal'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500">
                            {{ (auth()->user()->isManager() || auth()->user()->isAdmin()) ? 'Belum ada permintaan menunggu persetujuan.' : 'Belum ada permintaan yang dibuat.' }}
                        </div>
                    @endif
                </div>
            </div>
        </section>

        <section class="dashboard-chart-container">
            <div class="flex flex-col gap-4">
                <div class="flex flex-wrap items-center gap-3">
                    <h3 class="text-lg font-semibold text-[#1e293b]">Diagram Dana Pembelian</h3>
                </div>

                <div class="grid gap-3 xl:grid-cols-2">
                    <div class="w-full">
                        <label for="dashboard-chart-mode-select" class="mb-2 block dashboard-chart-label">Tampilan Diagram</label>
                        <select id="dashboard-chart-mode-select" class="brand-input w-full bg-white">
                            <option value="tahunan">Tahunan</option>
                            <option value="bulanan">Bulanan</option>
                        </select>
                    </div>

                    <div class="w-full">
                        <label for="dashboard-chart-period-select" id="dashboard-chart-period-label" class="mb-2 block dashboard-chart-label">Periode</label>
                        <select id="dashboard-chart-period-select" class="brand-input w-full bg-white"></select>
                    </div>
                </div>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-5 xl:grid-cols-[260px_minmax(0,1fr)] xl:items-start">
                <div class="dashboard-chart-summary">
                    <p class="dashboard-chart-label">Ringkasan</p>
                    <div id="dashboard-chart-summary-label" class="mt-3 text-lg font-semibold text-[#1e293b]">Tahun {{ $grafikDanaBulanan['tahun_aktif'] }}</div>
                    <div id="dashboard-chart-summary-total" class="dashboard-chart-total">Rp {{ number_format($grafikDanaBulanan['data_per_tahun'][$grafikDanaBulanan['tahun_aktif']]['total_tahun'], 0, ',', '.') }}</div>
                </div>

                <div>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                        <div class="mb-3 flex items-center justify-between gap-4 text-xs text-slate-400">
                            <span id="dashboard-chart-axis-label">Grafik dana pembelian per bulan</span>
                            <span id="dashboard-chart-mode-label">Tahunan</span>
                        </div>
                        <div class="relative">
                            <div id="dashboard-chart-tooltip" class="pointer-events-none absolute z-10 hidden rounded-xl border border-orange-100 bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-lg">
                                <div id="dashboard-chart-tooltip-label">-</div>
                                <div id="dashboard-chart-tooltip-total" class="mt-1 text-[#E8711A]">Rp 0</div>
                            </div>
                            <div class="dashboard-chart-scroll">
                                <svg id="dashboard-dana-chart" viewBox="0 0 900 300" class="dashboard-chart-svg" data-chart-payload='@json($grafikDanaBulanan)'></svg>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
