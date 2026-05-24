<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PdfTableExportService
{
    public function download(string $title, array $headers, array $rows, string $filename, array $meta = []): \Symfony\Component\HttpFoundation\Response
    {
        if (! array_key_exists('Filter', $meta)) {
            $meta = array_merge(['Filter' => $this->currentFilterSummary()], $meta);
        }

        $this->raisePdfRuntimeLimits();

        $safeFilename = str_ends_with($filename, '.pdf') ? $filename : $filename . '.pdf';

        $html = $this->buildHtml($title, $headers, $rows, $meta);

        return Pdf::loadHTML($html)
            ->setPaper('a4', 'landscape')
            ->download($safeFilename);
    }

    private function raisePdfRuntimeLimits(): void
    {
        $currentLimit = ini_get('memory_limit');
        if ($currentLimit !== '-1') {
            @ini_set('memory_limit', '512M');
        }

        @set_time_limit(120);
    }

    private function currentFilterSummary(): string
    {
        $query = request()?->query() ?? [];
        if (! is_array($query)) {
            return 'No filter';
        }

        unset($query['page'], $query['detail'], $query['detail_log'], $query['open_form'], $query['edit']);

        $parts = [];
        foreach ($query as $key => $value) {
            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            $label = $this->filterLabel((string) $key);
            $values = is_array($value)
                ? array_filter($value, fn ($v) => $v !== null && $v !== '')
                : [$value];
            $textValue = implode(', ', array_map(fn ($v) => $this->filterValue((string) $key, (string) $v), $values));

            if ($textValue === '') {
                continue;
            }

            $parts[] = $label . ': ' . $textValue;
        }

        return empty($parts) ? 'Tanpa filter' : implode(' | ', $parts);
    }

    private function filterLabel(string $key): string
    {
        return [
            'status' => 'Status',
            'urutan' => 'Urutan',
            'urut' => 'Urutan',
            'arah' => 'Arah',
            'cari' => 'Pencarian',
            'mulai' => 'Mulai',
            'selesai' => 'Selesai',
            'tipe' => 'Tipe',
            'data_lama' => 'Data Lama',
            'data_baru' => 'Data Baru',
            'role_id' => 'Role',
            'ruangan_id' => 'Ruangan',
            'barang_id' => 'Barang',
            'kategori_id' => 'Kategori',
        ][$key] ?? str($key)->replace('_', ' ')->title()->toString();
    }

    private function filterValue(string $key, string $value): string
    {
        $statusMap = [
            'approved' => 'Disetujui',
            'pending' => 'Menunggu',
            'rejected' => 'Ditolak',
            'active' => 'Aktif',
            'inactive' => 'Tidak Aktif',
        ];

        $generalMap = [
            'tanggal' => 'Tanggal',
            'jumlah' => 'Jumlah',
            'jumlah_barang' => 'Jumlah Barang',
            'nama' => 'Nama',
            'nama_barang' => 'Nama Barang',
            'nama_kategori' => 'Nama Kategori',
            'nama_ruangan' => 'Nama Ruangan',
            'asc' => 'Terlama',
            'desc' => 'Terbaru',
            'kategori' => 'Kategori',
            'barang' => 'Barang',
            'barang_masuk' => 'Barang Masuk',
            'barang_keluar' => 'Barang Keluar',
            'stok_opname' => 'Stok Opname',
            'pindah_barang' => 'Pindah Barang',
            'ruangan' => 'Ruangan',
            'akun' => 'Akun',
        ];

        if ($key === 'status') {
            return $statusMap[$value] ?? str($value)->replace('_', ' ')->title()->toString();
        }

        return $generalMap[$value] ?? $value;
    }

    private function buildHtml(string $title, array $headers, array $rows, array $meta = []): string
    {
        $metaHtml = '';
        foreach ($meta as $label => $value) {
            if ($value === null || trim((string) $value) === '') {
                continue;
            }

            $metaHtml .= '<div><strong>' . e((string) $label) . ':</strong> ' . e((string) $value) . '</div>';
        }

        $headHtml = '';
        foreach ($headers as $header) {
            $headHtml .= '<th>' . e((string) $header) . '</th>';
        }

        $bodyHtml = '';
        foreach ($rows as $row) {
            $bodyHtml .= '<tr>';
            foreach ($row as $cell) {
                $bodyHtml .= '<td>' . e($cell === null || $cell === '' ? '-' : (string) $cell) . '</td>';
            }
            $bodyHtml .= '</tr>';
        }

        if ($bodyHtml === '') {
            $bodyHtml = '<tr><td colspan="' . count($headers) . '" class="empty">Tidak ada data.</td></tr>';
        }

        return '<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>' . e($title) . '</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 18px; margin: 0 0 8px; }
        .meta { margin-bottom: 12px; color: #475569; }
        .meta div { margin-bottom: 2px; }
        table { width: 100%; border-collapse: collapse; table-layout: auto; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 8px; vertical-align: top; word-wrap: break-word; }
        th { background: #e2e8f0; text-align: left; font-weight: bold; }
        .empty { text-align: center; color: #64748b; }
    </style>
</head>
<body>
    <h1>' . e($title) . '</h1>
    <div class="meta">' . $metaHtml . '<div><strong>Tanggal export:</strong> ' . e(now()->timezone(config('app.timezone'))->format('d/m/Y H:i')) . '</div></div>
    <table>
        <thead>
            <tr>' . $headHtml . '</tr>
        </thead>
        <tbody>' . $bodyHtml . '</tbody>
    </table>
</body>
</html>';
    }
}
