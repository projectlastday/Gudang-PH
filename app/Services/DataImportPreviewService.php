<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DataImportPreviewService
{
    /**
     * Returns the supported import types, their expected headers, and mapping rules.
     *
     * @return array
     */
    protected function getImportDefinitions(): array
    {
        return [
            'kategori' => [
                'label' => 'Kategori',
                'required_headers' => ['No', 'Tanggal', 'Nama Kategori', 'Jumlah Barang'],
                'header_map' => [
                    'No' => 'no',
                    'Tanggal' => 'created_at',
                    'Nama Kategori' => 'nama_kategori',
                    'Jumlah Barang' => 'jumlah_barang',
                ],
                'validation_rules' => [
                    'nama_kategori' => ['required', 'string', 'max:255'],
                    'created_at' => ['nullable', 'string'],
                ],
                'ignored_columns_for_import' => ['no', 'jumlah_barang'],
            ],
            'barang' => [
                'label' => 'Barang',
                'required_headers' => ['No', 'Tanggal', 'Nama Barang', 'Kategori', 'Baik', 'Kurang Baik', 'Rusak', 'Total'],
                'header_map' => [
                    'No' => 'no',
                    'Tanggal' => 'created_at',
                    'Nama Barang' => 'nama_barang',
                    'Kategori' => 'kategori_nama', // temporary for lookup
                    'Baik' => 'stok_baik',
                    'Kurang Baik' => 'stok_kurang_baik',
                    'Rusak' => 'stok_rusak',
                    'Total' => 'total_stok',
                ],
                'validation_rules' => [
                    'nama_barang' => ['required', 'string', 'max:255'],
                    'kategori_nama' => ['nullable', 'string', 'max:255'],
                    'created_at' => ['nullable', 'string'],
                ],
                'ignored_columns_for_import' => ['no', 'stok_baik', 'stok_kurang_baik', 'stok_rusak', 'total_stok'],
            ],
            'ruangan' => [
                'label' => 'Ruangan',
                'required_headers' => ['Nama Ruangan', 'Tipe'],
                'header_map' => [
                    'Nama Ruangan' => 'nama_ruangan',
                    'Tipe' => 'tipe_ruangan_label', // temporary for lookup
                    'Penanggung Jawab (PIC)' => 'pic_username', // temporary for lookup
                    'Tanggal' => 'created_at',
                ],
                'validation_rules' => [
                    'nama_ruangan' => ['required', 'string', 'max:255'],
                    'tipe_ruangan_label' => ['required', 'string', 'max:255', Rule::in(array_values(Ruangan::TIPE_OPTIONS))],
                    'pic_username' => ['nullable', 'string', 'max:255'],
                    'created_at' => ['nullable', 'date'],
                ],
                'ignored_columns_for_import' => ['Jumlah Stok Barang'],
            ],
        ];
    }

    /**
     * Processes raw rows from a DOCX table to generate a preview with validation statuses.
     *
     * @param array $headers Headers extracted from the DOCX.
     * @param array $rows Rows extracted from the DOCX.
     * @param string $suggestedType The user's selected import type ('kategori' or 'barang').
     * @return array Contains 'type', 'headers', 'rows' (processed), 'summary'.
     * @throws \Exception If no valid import type can be determined or headers do not match.
     */
    public function generatePreview(array $headers, array $rows, string $suggestedType): array
    {
        $detectedType = $this->detectImportType($headers, $suggestedType);

        if (! $detectedType) {
            throw new \Exception("Format header DOCX tidak sesuai dengan tipe import yang dipilih. Gunakan file hasil Export DOCX dari halaman Kategori atau Barang, lalu pilih tipe yang sesuai.");
        }

        $definitions = $this->getImportDefinitions();
        $definition = $definitions[$detectedType];
        $mappedHeaders = $this->mapHeaders($headers, $definition['header_map']);

        // Filter out ignored columns from mapped headers for the final processed rows
        $finalHeaders = array_values(array_filter($mappedHeaders, fn($header) => !in_array($header, $definition['ignored_columns_for_import'] ?? [], true)));


        $processedRows = $this->processAndValidateRows($rows, $mappedHeaders, $detectedType);

        $summary = $this->summarizePreview($processedRows);

        return [
            'type' => $detectedType,
            'headers' => $finalHeaders,
            'rows' => $processedRows,
            'summary' => $summary,
            'definition' => $definition,
        ];
    }

    /**
     * Detects the import type based on headers and user suggestion.
     *
     * @param array $headers
     * @param string $suggestedType
     * @return string|null
     */
    protected function detectImportType(array $headers, string $suggestedType): ?string
    {
        $definitions = $this->getImportDefinitions();

        if (! isset($definitions[$suggestedType])) {
            return null;
        }

        return $this->matchHeaders($headers, $definitions[$suggestedType]['required_headers'])
            ? $suggestedType
            : null;
    }

    /**
     * Checks if all required headers are present in the provided headers (case-insensitive).
     *
     * @param array $actualHeaders
     * @param array $requiredHeaders
     * @return bool
     */
    protected function matchHeaders(array $actualHeaders, array $requiredHeaders): bool
    {
        $actualHeadersLower = array_map('mb_strtolower', $actualHeaders);
        foreach ($requiredHeaders as $reqHeader) {
            if (!in_array(mb_strtolower($reqHeader), $actualHeadersLower)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Maps raw headers to internal field names.
     *
     * @param array $rawHeaders
     * @param array $headerMap
     * @return array
     */
    protected function mapHeaders(array $rawHeaders, array $headerMap): array
    {
        $mapped = [];
        foreach ($rawHeaders as $rawHeader) {
            $found = false;
            foreach ($headerMap as $docxHeader => $internalField) {
                if (mb_strtolower($rawHeader) === mb_strtolower($docxHeader)) {
                    $mapped[$rawHeader] = $internalField;
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $mapped[$rawHeader] = $rawHeader; // Use original if no mapping found
            }
        }
        return $mapped;
    }


    /**
     * Processes and validates each row, marking its status.
     *
     * @param array $rows
     * @param array $mappedHeaders
     * @param string $type
     * @return array
     */
    protected function processAndValidateRows(array $rows, array $mappedHeaders, string $type): array
    {
        $processed = [];
        $definitions = $this->getImportDefinitions();
        $definition = $definitions[$type];
        $allExistingKategoriNames = null;
        $allExistingBarangNames = null;
        $allExistingRuanganNames = null;
        $allExistingUsernames = null;
        $tipeRuanganKeys = array_flip(array_map('mb_strtolower', Ruangan::TIPE_OPTIONS));


        foreach ($rows as $rowIndex => $rowData) {
            $mappedData = [];
            foreach ($rowData as $colIndex => $cellValue) {
                $headerName = $mappedHeaders[array_keys($mappedHeaders)[$colIndex]] ?? null;
                if ($headerName) {
                    $mappedData[$headerName] = $cellValue;
                }
            }

            // Remove ignored columns from mappedData before validation and processing
            foreach (($definition['ignored_columns_for_import'] ?? []) as $ignoredCol) {
                if (array_key_exists($ignoredCol, $mappedData)) {
                    unset($mappedData[$ignoredCol]);
                }
            }

            if (($mappedData['kategori_nama'] ?? null) === '-') {
                $mappedData['kategori_nama'] = null;
            }


            $rowStatus = 'Baru';
            $rowMessages = [];

            // Laravel Validator for basic rules
            $validator = Validator::make($mappedData, $definition['validation_rules']);

            if ($validator->fails()) {
                $rowStatus = 'Tidak Valid';
                $rowMessages = $validator->errors()->all();
            } else {
                // Specific validation and duplicate checks
                try {
                    switch ($type) {
                        case 'kategori':
                            if (Kategori::query()->where('nama_kategori', $mappedData['nama_kategori'])->exists()) {
                                $rowStatus = 'Duplikat';
                                $rowMessages[] = 'Kategori dengan nama ini sudah ada.';
                            }
                            break;
                        case 'barang':
                            if ($allExistingKategoriNames === null) {
                                $allExistingKategoriNames = Kategori::query()->pluck('nama_kategori')->map(fn ($name) => mb_strtolower($name));
                            }
                            if (filled($mappedData['kategori_nama'] ?? null) && !$allExistingKategoriNames->contains(mb_strtolower($mappedData['kategori_nama']))) {
                                $rowStatus = 'Tidak Valid';
                                $rowMessages[] = 'Kategori tidak ditemukan.';
                            }
                            if ($rowStatus === 'Baru' && Barang::query()->where('nama_barang', $mappedData['nama_barang'])->exists()) {
                                $rowStatus = 'Duplikat';
                                $rowMessages[] = 'Barang dengan nama ini sudah ada.';
                            }
                            break;
                        case 'ruangan':
                            // Map tipe_ruangan_label to actual tipe_ruangan key
                            $mappedData['tipe_ruangan'] = $tipeRuanganKeys[mb_strtolower($mappedData['tipe_ruangan_label'])] ?? null;

                            if (!isset($tipeRuanganKeys[mb_strtolower($mappedData['tipe_ruangan_label'])])) {
                                $rowStatus = 'Tidak Valid';
                                $rowMessages[] = 'Tipe ruangan tidak valid.';
                            }

                            if (isset($mappedData['pic_username']) && !empty($mappedData['pic_username'])) {
                                if ($allExistingUsernames === null) {
                                    $allExistingUsernames = User::query()->pluck('username')->map(fn ($username) => mb_strtolower($username));
                                }
                                if (!$allExistingUsernames->contains(mb_strtolower($mappedData['pic_username']))) {
                                    $rowMessages[] = 'PIC dengan username ini tidak ditemukan. Ruangan akan diimport tanpa PIC.';
                                    // This is a warning, not an invalidation for the row itself
                                }
                            } else {
                                $mappedData['pic_user_id'] = null; // Ensure PIC is null if username is empty
                            }

                            if ($rowStatus === 'Baru' && Ruangan::query()->where('nama_ruangan', $mappedData['nama_ruangan'])->exists()) {
                                $rowStatus = 'Duplikat';
                                $rowMessages[] = 'Ruangan dengan nama ini sudah ada.';
                            }
                            break;
                    }
                } catch (\Exception $e) {
                    $rowStatus = 'Tidak Valid';
                    $rowMessages[] = 'Kesalahan tak terduga saat validasi: ' . $e->getMessage();
                }
            }

            $processed[] = [
                'original_row' => $rowData, // Keep original data for reference if needed
                'data' => $mappedData,
                'status' => $rowStatus,
                'messages' => $rowMessages,
                'selected' => $rowStatus === 'Baru', // Select new rows by default
            ];
        }

        return $processed;
    }

    /**
     * Summarizes the preview data.
     *
     * @param array $processedRows
     * @return array
     */
    protected function summarizePreview(array $processedRows): array
    {
        $total = count($processedRows);
        $new = 0;
        $duplicate = 0;
        $invalid = 0;
        $selected = 0;

        foreach ($processedRows as $row) {
            switch ($row['status']) {
                case 'Baru':
                    $new++;
                    break;
                case 'Duplikat':
                    $duplicate++;
                    break;
                case 'Tidak Valid':
                    $invalid++;
                    break;
            }
            if ($row['selected']) {
                $selected++;
            }
        }

        return [
            'total' => $total,
            'new' => $new,
            'duplicate' => $duplicate,
            'invalid' => $invalid,
            'selected' => $selected,
        ];
    }
}