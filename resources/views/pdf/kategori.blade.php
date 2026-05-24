<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $judul }}</title>
    <link rel="stylesheet" href="{{ public_path('pdf/kategori.css') }}">
</head>
<body>
    <h1>{{ $judul }}</h1>
    <p class="meta">Tanggal export: {{ $tanggalExport }}</p>

    @if (collect($filters)->filter(fn ($value) => filled($value))->isNotEmpty())
        <div class="filters">
            <p><strong>Filter aktif</strong></p>
            @if (!empty($filters['cari']))<p>Cari: {{ $filters['cari'] }}</p>@endif
            @if (!empty($filters['stok_min']))<p>Stok Min: {{ $filters['stok_min'] }}</p>@endif
            @if (!empty($filters['stok_max']))<p>Stok Max: {{ $filters['stok_max'] }}</p>@endif
            @if (!empty($filters['sort']))<p>Urutkan: {{ $filters['sort'] }}</p>@endif
            @if (!empty($filters['arah']))<p>Arah: {{ $filters['arah'] }}</p>@endif
        </div>
    @endif

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Nama Kategori</th>
                <th>Jumlah Barang</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($data as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ optional($item->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                    <td>{{ $item->nama_kategori }}</td>
                    <td>{{ $item->barang_aktif_count }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">Belum ada kategori aktif.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
