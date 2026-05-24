<?php

namespace App\Support;

class SystemPermissionRegistry
{
    public static function roleLabels(): array
    {
        return SystemRoleRegistry::labels();
    }

    public static function permissions(): array
    {
        return [
            "dashboard.view" => [
                "label" => "Lihat Dasbor",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "kategori.view" => [
                "label" => "Lihat Kategori",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "kategori.manage" => [
                "label" => "Kelola Kategori",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "kategori.bulk_delete" => [
                "label" => "Hapus Massal Kategori",
                "defaults" => [
                    "admin" => true,
                    "manager" => false,
                    "teacher" => false,
                ],
            ],
            "barang.view" => [
                "label" => "Lihat Barang",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "barang.manage" => [
                "label" => "Kelola Barang",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "barang.bulk_delete" => [
                "label" => "Hapus Massal Barang",
                "defaults" => [
                    "admin" => true,
                    "manager" => false,
                    "teacher" => false,
                ],
            ],
            "barang_masuk.view" => [
                "label" => "Lihat Semua Barang Masuk",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "barang_masuk.view_own" => [
                "label" => "Lihat Barang Masuk Sendiri",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "barang_masuk.manage" => [
                "label" => "Kelola Barang Masuk",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "barang_masuk.request" => [
                "label" => "Ajukan Barang Masuk",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "barang_masuk.bulk_delete" => [
                "label" => "Hapus Massal Barang Masuk",
                "defaults" => [
                    "admin" => true,
                    "manager" => false,
                    "teacher" => false,
                ],
            ],
            "barang_masuk.review" => [
                "label" => "Setujui / Tolak Barang Masuk",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "barang_keluar.view" => [
                "label" => "Lihat Semua Barang Keluar",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "barang_keluar.view_own" => [
                "label" => "Lihat Barang Keluar Sendiri",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "barang_keluar.manage" => [
                "label" => "Kelola Barang Keluar",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "barang_keluar.request" => [
                "label" => "Ajukan Barang Keluar",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "barang_keluar.review" => [
                "label" => "Setujui / Tolak Barang Keluar",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "barang_keluar.bulk_delete" => [
                "label" => "Hapus Massal Barang Keluar",
                "defaults" => [
                    "admin" => true,
                    "manager" => false,
                    "teacher" => false,
                ],
            ],
            "stok_opname.view" => [
                "label" => "Lihat Stok Opname",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "stok_opname.manage" => [
                "label" => "Kelola Stok Opname",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "stok_opname.bulk_delete" => [
                "label" => "Hapus Massal Stok Opname",
                "defaults" => [
                    "admin" => true,
                    "manager" => false,
                    "teacher" => false,
                ],
            ],
            "ruangan.view_own" => [
                "label" => "Lihat Ruangan Sendiri",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "ruangan.manage" => [
                "label" => "Lihat dan Kelola Semua Ruangan",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "ruangan.bulk_delete" => [
                "label" => "Hapus Massal Ruangan",
                "defaults" => [
                    "admin" => true,
                    "manager" => false,
                    "teacher" => false,
                ],
            ],
            "pindah_barang.view" => [
                "label" => "Lihat Semua Pindah Barang",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "pindah_barang.view_own" => [
                "label" => "Lihat Pindah Barang Sendiri",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "pindah_barang.manage" => [
                "label" => "Kelola Pindah Barang",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "pindah_barang.request" => [
                "label" => "Ajukan Pindah Barang",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "pindah_barang.review" => [
                "label" => "Setujui / Tolak Pindah Barang",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "pindah_barang.bulk_delete" => [
                "label" => "Hapus Massal Pindah Barang",
                "defaults" => [
                    "admin" => true,
                    "manager" => false,
                    "teacher" => false,
                ],
            ],
            "log_tambah.view" => [
                "label" => "Lihat Log Tambah",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "log_tambah.manage" => [
                "label" => "Kelola Log Tambah",
                "defaults" => [
                    "admin" => true,
                    "manager" => false,
                    "teacher" => false,
                ],
            ],
            "log_edit.view" => [
                "label" => "Lihat Log Edit",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "log_edit.manage" => [
                "label" => "Kelola Log Edit",
                "defaults" => [
                    "admin" => true,
                    "manager" => false,
                    "teacher" => false,
                ],
            ],
            "log_hapus.view" => [
                "label" => "Lihat Log Hapus",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "log_hapus.manage" => [
                "label" => "Kelola Log Hapus",
                "defaults" => [
                    "admin" => true,
                    "manager" => false,
                    "teacher" => false,
                ],
            ],
            "akun.manage" => [
                "label" => "Kelola Akun",
                "defaults" => [
                    "admin" => true,
                    "manager" => false,
                    "teacher" => false,
                ],
            ],
            "akun_log_modifikasi.view" => [
                "label" => "Kelola Log Modifikasi Akun",
                "defaults" => [
                    "admin" => true,
                    "manager" => false,
                    "teacher" => false,
                ],
            ],
            "akun_log_reset.manage" => [
                "label" => "Kelola Log Reset Akun",
                "defaults" => [
                    "admin" => true,
                    "manager" => false,
                    "teacher" => false,
                ],
            ],
            "akun_log_hapus.manage" => [
                "label" => "Kelola Log Hapus Akun",
                "defaults" => [
                    "admin" => true,
                    "manager" => false,
                    "teacher" => false,
                ],
            ],
            "data_import.docx" => [
                "label" => "Import Data DOCX",
                "defaults" => [
                    "admin" => true,
                    "manager" => false,
                    "teacher" => false,
                ],
            ],
            "system_settings.manage" => [
                "label" => "Pengaturan Sistem",
                "defaults" => [
                    "admin" => true,
                    "manager" => false,
                    "teacher" => false,
                ],
            ],
            "export.docx" => [
                "label" => "Export DOCX",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "export.pdf" => [
                "label" => "Export PDF",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "ai_chat.use" => [
                "label" => "Pakai AI Chat",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "google_login.use" => [
                "label" => "Google Login",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "otp_login.use" => [
                "label" => "Login dengan OTP",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
        ];
    }

    public static function defaultAllowed(
        string $role,
        string $permission,
    ): bool {
        return (bool) (self::permissions()[$permission]["defaults"][$role] ??
            false);
    }

    public static function isLocked(string $role, string $permission): bool
    {
        if ($role !== "admin") {
            return false;
        }

        return in_array(
            $permission,
            ["akun.manage", "system_settings.manage"],
            true,
        );
    }
}
