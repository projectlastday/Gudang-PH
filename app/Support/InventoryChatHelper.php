<?php

namespace App\Support;

use App\Models\Barang;
use App\Models\Kategori;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class InventoryChatHelper
{
    public static function jawab(string $pesan): string
    {
        $pesan = trim($pesan);

        if ($pesan === '') {
            return 'Silakan tulis pertanyaan inventaris terlebih dahulu.';
        }

        $fakta = self::ambilFakta($pesan);

        if (! $fakta['didukung']) {
            return 'Saya baru bisa bantu pertanyaan stok barang dan kategori.';
        }

        if (filled($fakta['jawaban'] ?? null)) {
            return (string) $fakta['jawaban'];
        }

        return self::jawabDenganGemini($pesan, $fakta['teks']);
    }

    private static function ambilFakta(string $pesan): array
    {
        $teks = self::normalize($pesan);
        $kataJumlah = ['berapa', 'jumlah', 'total'];

        if (Str::contains($teks, 'kategori') && Str::contains($teks, 'barang') && self::containsAny($teks, $kataJumlah)) {
            $kategori = self::cariKategoriDariPertanyaan($teks);

            if (! $kategori) {
                return [
                    'didukung' => true,
                    'teks' => 'Kategori yang ditanyakan tidak ditemukan di data inventaris aktif.',
                    'jawaban' => 'Kategori yang ditanyakan tidak ditemukan di data inventaris aktif.',
                ];
            }

            $jumlah = $kategori->barangAktif()->count();

            return [
                'didukung' => true,
                'teks' => 'Kategori: ' . $kategori->nama_kategori . '. Jumlah barang aktif di kategori ini: ' . $jumlah . '.',
                'jawaban' => 'Ada ' . $jumlah . ' barang aktif di kategori ' . $kategori->nama_kategori . '.',
            ];
        }

        if (Str::contains($teks, 'kategori') && self::containsAny($teks, $kataJumlah)) {
            $jumlah = Kategori::query()->count();

            return [
                'didukung' => true,
                'teks' => 'Jumlah kategori aktif saat ini: ' . $jumlah . '.',
                'jawaban' => 'Saat ini ada ' . $jumlah . ' kategori aktif.',
            ];
        }

        if (Str::contains($teks, 'barang') && self::containsAny($teks, $kataJumlah) && ! Str::contains($teks, 'stok')) {
            $kategori = self::cariKategoriDariPertanyaan($teks);

            if ($kategori) {
                $jumlah = $kategori->barangAktif()->count();

                return [
                    'didukung' => true,
                    'teks' => 'Kategori: ' . $kategori->nama_kategori . '. Jumlah barang aktif di kategori ini: ' . $jumlah . '.',
                    'jawaban' => 'Ada ' . $jumlah . ' barang aktif di kategori ' . $kategori->nama_kategori . '.',
                ];
            }

            $jumlah = Barang::query()->count();

            return [
                'didukung' => true,
                'teks' => 'Jumlah barang aktif saat ini: ' . $jumlah . '.',
                'jawaban' => 'Saat ini ada ' . $jumlah . ' barang aktif di inventaris.',
            ];
        }

        if (Str::contains($teks, 'stok')) {
            return self::faktaStokBarang($teks);
        }

        if (self::containsAny($teks, $kataJumlah)) {
            $barang = self::cariBarangDariPertanyaan($teks);

            if ($barang) {
                return self::faktaStokBarang($teks, $barang);
            }
        }

        return [
            'didukung' => false,
            'teks' => '',
            'jawaban' => null,
        ];
    }

    private static function faktaStokBarang(string $pesan, ?Barang $barang = null): array
    {
        $barang ??= self::cariBarangDariPertanyaan($pesan);

        if (! $barang) {
            return [
                'didukung' => true,
                'teks' => 'Barang yang ditanyakan tidak ditemukan di data inventaris aktif.',
                'jawaban' => 'Barang yang ditanyakan tidak ditemukan di data inventaris aktif.',
            ];
        }

        $total = $barang->stok_baik + $barang->stok_kurang_baik + $barang->stok_rusak;

        return [
            'didukung' => true,
            'teks' => 'Barang: ' . $barang->nama_barang . '. Stok total: ' . $total . '. Stok baik: ' . $barang->stok_baik . '. Stok kurang baik: ' . $barang->stok_kurang_baik . '. Stok rusak: ' . $barang->stok_rusak . '.',
            'jawaban' => 'Stok ' . $barang->nama_barang . ' saat ini total ' . $total . ': baik ' . $barang->stok_baik . ', kurang baik ' . $barang->stok_kurang_baik . ', rusak ' . $barang->stok_rusak . '.',
        ];
    }

    private static function cariBarangDariPertanyaan(string $pesan): ?Barang
    {
        return self::cariKecocokanTerbaik(
            Barang::query()->orderBy('nama_barang')->get()->all(),
            fn (Barang $barang) => $barang->nama_barang,
            $pesan,
            7
        );
    }

    private static function cariKategoriDariPertanyaan(string $pesan): ?Kategori
    {
        return self::cariKecocokanTerbaik(
            Kategori::query()->orderBy('nama_kategori')->get()->all(),
            fn (Kategori $kategori) => $kategori->nama_kategori,
            $pesan,
            7
        );
    }

    private static function cariKecocokanTerbaik(array $daftar, callable $ambilNama, string $pesan, int $skorMinimum = 1): mixed
    {
        $terbaik = null;
        $skorTerbaik = 0;

        $kataPesan = array_values(array_filter(
            explode(' ', $pesan),
            fn (string $kata) => strlen($kata) >= 3 && ! in_array($kata, self::kataYangDiabaikan(), true)
        ));

        foreach ($daftar as $item) {
            $nama = self::normalize((string) $ambilNama($item));
            $skor = 0;

            if (Str::contains($pesan, $nama)) {
                $skor += 100 + strlen($nama);
            }

            foreach (explode(' ', $nama) as $kataNama) {
                if (strlen($kataNama) < 3) {
                    continue;
                }

                if (Str::contains($pesan, $kataNama)) {
                    $skor += 10;
                    continue;
                }

                foreach ($kataPesan as $kataInput) {
                    if (self::mirip($kataNama, $kataInput)) {
                        $skor += 7;
                        break;
                    }
                }
            }

            if ($skor > $skorTerbaik) {
                $skorTerbaik = $skor;
                $terbaik = $item;
            }
        }

        return $skorTerbaik >= $skorMinimum ? $terbaik : null;
    }

    private static function jawabDenganGemini(string $pesan, string $fakta): string
    {
        $apiKey = env('GEMINI_API_KEY');
        $model = env('GEMINI_MODEL', 'gemini-2.5-flash');

        if (! $apiKey) {
            return self::fallbackJawaban($fakta);
        }

        $prompt = "Anda adalah asisten inventaris sekolah. Jawab singkat, natural, dan akurat dalam Bahasa Indonesia. Gunakan fakta saja. Jangan mengarang. Jika fakta menyebut angka, pakai angka itu apa adanya.\n\nPertanyaan pengguna: {$pesan}\n\nFakta inventaris: {$fakta}\n\nJawaban:";

        try {
            $response = Http::timeout(120)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt],
                            ],
                        ],
                    ],
                ]);

            if ($response->successful()) {
                $text = $response->json('candidates.0.content.parts.0.text');

                if (filled($text)) {
                    return trim((string) $text);
                }
            }
        } catch (\Throwable $throwable) {
            // fallback below
        }

        return self::fallbackJawaban($fakta);
    }

    private static function fallbackJawaban(string $fakta): string
    {
        return 'Berdasarkan data saat ini, ' . Str::lcfirst($fakta);
    }

    private static function containsAny(string $teks, array $kata): bool
    {
        foreach ($kata as $item) {
            if (Str::contains($teks, $item)) {
                return true;
            }
        }

        return false;
    }

    private static function kataYangDiabaikan(): array
    {
        return [
            'ada',
            'berapa',
            'jumlah',
            'total',
            'barang',
            'kategori',
            'berkategori',
            'stok',
            'aktif',
            'saat',
            'ini',
            'dengan',
            'yang',
            'untuk',
            'dari',
            'pada',
            'dalam',
        ];
    }

    private static function mirip(string $kataA, string $kataB): bool
    {
        if ($kataA === $kataB) {
            return true;
        }

        $jarak = levenshtein($kataA, $kataB);
        $panjangMaks = max(strlen($kataA), strlen($kataB));

        if ($panjangMaks <= 4) {
            return $jarak <= 1;
        }

        return $jarak <= 2;
    }

    private static function normalize(string $teks): string
    {
        $teks = Str::lower($teks);
        $teks = preg_replace('/[^a-z0-9\s]/', ' ', $teks) ?? $teks;
        $teks = preg_replace('/\s+/', ' ', $teks) ?? $teks;

        return trim($teks);
    }
}
