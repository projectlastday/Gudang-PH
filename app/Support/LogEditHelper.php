<?php

namespace App\Support;

use App\Models\AuditLog;

class LogEditHelper
{
    public static function catatPerubahan(array $context, array $perubahan): void
    {
        foreach ($perubahan as $perubahanItem) {
            $lama = self::normalizeValue($perubahanItem['lama'] ?? null);
            $baru = self::normalizeValue($perubahanItem['baru'] ?? null);

            if ($lama === $baru) {
                continue;
            }

            AuditLog::create([
                'user_id' => auth()->id(),
                'nama_tabel' => $context['nama_tabel'],
                'data_id' => $context['data_id'] ?? null,
                'nama_data' => $context['nama_data'] ?? null,
                'aksi' => 'UPDATE',
                'kolom' => $perubahanItem['kolom'],
                'data_lama' => $lama,
                'data_baru' => $baru,
                'catatan' => $context['catatan'] ?? null,
            ]);
        }
    }

    public static function catatAksi(array $context): void
    {
        AuditLog::create([
            'user_id' => auth()->id(),
            'nama_tabel' => $context['nama_tabel'],
            'data_id' => $context['data_id'] ?? null,
            'nama_data' => $context['nama_data'] ?? null,
            'aksi' => $context['aksi'],
            'kolom' => $context['kolom'] ?? null,
            'data_lama' => self::normalizeValue($context['data_lama'] ?? null),
            'data_baru' => self::normalizeValue($context['data_baru'] ?? null),
            'catatan' => self::normalizeValue($context['catatan'] ?? null),
        ]);
    }

    public static function normalizeValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        return trim((string) $value) === '' ? null : trim((string) $value);
    }
}
