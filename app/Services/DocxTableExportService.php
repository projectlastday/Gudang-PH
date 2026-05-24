<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocxTableExportService
{
    public function download(string $title, array $headers, array $rows, string $filename, array $meta = []): \Symfony\Component\HttpFoundation\Response
    {
        if (! array_key_exists('Filter', $meta)) {
            $meta = array_merge(['Filter' => $this->currentFilterSummary()], $meta);
        }

        $phpWord = new PhpWord();
        $section = $phpWord->addSection([
            'marginTop' => 800,
            'marginBottom' => 800,
            'marginLeft' => 800,
            'marginRight' => 800,
        ]);

        $section->addText($title, ['bold' => true, 'size' => 18]);

        foreach ($meta as $label => $value) {
            if ($value === null || trim((string) $value) === '') {
                continue;
            }

            $section->addText($label . ': ' . $value, ['size' => 10, 'color' => '475569']);
        }

        $section->addText('Tanggal export: ' . now()->timezone(config('app.timezone'))->format('d/m/Y H:i'), ['size' => 10, 'color' => '475569']);
        $section->addTextBreak(1);

        $table = $section->addTable([
            'borderSize' => 6,
            'borderColor' => 'D1D5DB',
            'cellMargin' => 80,
            'width' => 100 * 50,
            'unit' => 'pct',
        ]);

        $table->addRow();
        foreach ($headers as $header) {
            $table->addCell(1800, ['bgColor' => 'E2E8F0'])->addText((string) $header, ['bold' => true]);
        }

        foreach ($rows as $row) {
            $table->addRow();
            foreach ($row as $cell) {
                $table->addCell(1800)->addText($cell === null || $cell === '' ? '-' : (string) $cell);
            }
        }

        $safeFilename = str_ends_with($filename, '.docx') ? $filename : $filename . '.docx';
        $directory = storage_path('app/exports');
        File::ensureDirectoryExists($directory);
        $path = $directory . DIRECTORY_SEPARATOR . $safeFilename;

        IOFactory::createWriter($phpWord, 'Word2007')->save($path);

        return response()->download($path, $safeFilename)->deleteFileAfterSend(true);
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
}
