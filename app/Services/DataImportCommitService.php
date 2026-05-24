<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Ruangan;
use App\Models\User;
use App\Support\LogEditHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DataImportCommitService
{
    /**
     * Commits the selected rows from the preview to the database.
     *
     * @param array $previewData The preview data stored in the session.
     * @param array $selectedIndexes The indexes of the rows selected by the user.
     * @return array Summary of the commit operation.
     */
    public function commit(array $previewData, array $selectedIndexes): array
    {
        $type = $previewData['type'];
        $rows = $previewData['rows'];
        $results = [
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
        ];

        DB::transaction(function () use ($type, $rows, $selectedIndexes, &$results) {
            $categoryCache = [];
            $userCache = [];

            foreach ($rows as $index => $row) {
                if (!in_array((string) $index, $selectedIndexes) && !in_array((int) $index, $selectedIndexes)) {
                    $results['skipped']++;
                    continue;
                }

                if ($row['status'] !== 'Baru') {
                    $results['skipped']++;
                    continue;
                }

                try {
                    $this->importRow($type, $row['data'], $categoryCache, $userCache);
                    $results['success']++;
                } catch (\Exception $e) {
                    $results['failed']++;
                    // In a transaction, one failure will roll back everything.
                    // If we want to continue, we'd need to handle transactions differently.
                    // But for consistency, let's keep it atomic or throw to rollback.
                    throw $e;
                }
            }
        });

        return $results;
    }

    /**
     * Imports a single row based on the type.
     *
     * @param string $type
     * @param array $data
     * @param array &$categoryCache
     * @param array &$userCache
     */
    protected function importRow(string $type, array $data, array &$categoryCache, array &$userCache): void
    {
        switch ($type) {
            case 'kategori':
                $this->importKategori($data);
                break;
            case 'barang':
                $this->importBarang($data, $categoryCache);
                break;
            case 'ruangan':
                $this->importRuangan($data, $userCache);
                break;
        }
    }

    protected function importKategori(array $data): void
    {
        $kategori = Kategori::create([
            'nama_kategori' => $data['nama_kategori'],
            'created_at' => $this->parseDate($data['created_at'] ?? null),
        ]);

        LogEditHelper::catatAksi([
            'nama_tabel' => 'kategori',
            'data_id' => $kategori->id,
            'nama_data' => $kategori->nama_kategori,
            'aksi' => 'CREATE',
            'catatan' => 'Import data dari DOCX.',
        ]);
    }

    protected function importBarang(array $data, array &$categoryCache): void
    {
        $kategoriId = null;
        $kategoriNama = trim((string) ($data['kategori_nama'] ?? ''));

        if ($kategoriNama !== '' && $kategoriNama !== '-') {
            $categoryName = mb_strtolower($kategoriNama);
            if (!isset($categoryCache[$categoryName])) {
                $categoryCache[$categoryName] = Kategori::where('nama_kategori', $kategoriNama)->firstOrFail()->id;
            }
            $kategoriId = $categoryCache[$categoryName];
        }

        $barang = Barang::create([
            'kategori_id' => $kategoriId,
            'nama_barang' => $data['nama_barang'],
            'created_at' => $this->parseDate($data['created_at'] ?? null),
        ]);

        LogEditHelper::catatAksi([
            'nama_tabel' => 'barang',
            'data_id' => $barang->id,
            'nama_data' => $barang->nama_barang,
            'aksi' => 'CREATE',
            'catatan' => 'Import data dari DOCX.',
        ]);
    }

    protected function importRuangan(array $data, array &$userCache): void
    {
        $userId = null;
        if (!empty($data['pic_username'])) {
            $username = mb_strtolower($data['pic_username']);
            if (!isset($userCache[$username])) {
                $user = User::where('username', $data['pic_username'])->first();
                $userCache[$username] = $user ? $user->id : null;
            }
            $userId = $userCache[$username];
        }

        $ruangan = Ruangan::create([
            'nama_ruangan' => $data['nama_ruangan'],
            'tipe_ruangan' => $data['tipe_ruangan'],
            'created_at' => $this->parseDate($data['created_at'] ?? null),
        ]);

        if ($userId) {
            $ruangan->guruLinks()->syncWithoutDetaching([
                $userId => ['utama' => true, 'secondary' => true],
            ]);
        }

        LogEditHelper::catatAksi([
            'nama_tabel' => 'ruangan',
            'data_id' => $ruangan->id,
            'nama_data' => $ruangan->nama_ruangan,
            'aksi' => 'CREATE',
            'catatan' => 'Import data dari DOCX.',
        ]);
    }

    /**
     * Parses date string from DOCX cell.
     *
     * @param mixed $value
     * @return \Illuminate\Support\Carbon|null
     */
    protected function parseDate(mixed $value): ?\Illuminate\Support\Carbon
    {
        if (empty($value)) {
            return now();
        }

        $value = trim((string) $value);

        foreach (['d/m/Y H:i', 'Y-m-d H:i', 'd/m/Y', 'Y-m-d'] as $format) {
            try {
                return \Illuminate\Support\Carbon::createFromFormat($format, $value, config('app.timezone'));
            } catch (\Exception $e) {
                // Try next format.
            }
        }

        try {
            return \Illuminate\Support\Carbon::parse($value, config('app.timezone'));
        } catch (\Exception $e) {
            return now();
        }
    }
}