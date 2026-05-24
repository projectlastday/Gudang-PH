<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('role_permissions') && ! Schema::hasTable('hak_akses')) {
            Schema::rename('role_permissions', 'hak_akses');
        }

        if (Schema::hasTable('otp_codes') && ! Schema::hasTable('kode_otp')) {
            Schema::rename('otp_codes', 'kode_otp');
        }

        if (Schema::hasTable('user_password_resets') && ! Schema::hasTable('reset_password_user')) {
            Schema::rename('user_password_resets', 'reset_password_user');
        }

        if (Schema::hasTable('audit_log') && ! Schema::hasTable('log_audit')) {
            Schema::rename('audit_log', 'log_audit');
        }

        if (Schema::hasTable('website_settings') && ! Schema::hasTable('pengaturan_website')) {
            Schema::rename('website_settings', 'pengaturan_website');
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'phone_whatsapp') && ! Schema::hasColumn('users', 'nomor_whatsapp')) {
                    $table->renameColumn('phone_whatsapp', 'nomor_whatsapp');
                }
            });
        }

        if (Schema::hasTable('roles')) {
            Schema::table('roles', function (Blueprint $table) {
                if (Schema::hasColumn('roles', 'name') && ! Schema::hasColumn('roles', 'nama')) {
                    $table->renameColumn('name', 'nama');
                }
            });
        }

        if (Schema::hasTable('hak_akses')) {
            Schema::table('hak_akses', function (Blueprint $table) {
                if (Schema::hasColumn('hak_akses', 'permission') && ! Schema::hasColumn('hak_akses', 'hak')) {
                    $table->renameColumn('permission', 'hak');
                }
                if (Schema::hasColumn('hak_akses', 'allowed') && ! Schema::hasColumn('hak_akses', 'diizinkan')) {
                    $table->renameColumn('allowed', 'diizinkan');
                }
            });
        }

        if (Schema::hasTable('kode_otp')) {
            Schema::table('kode_otp', function (Blueprint $table) {
                if (Schema::hasColumn('kode_otp', 'code') && ! Schema::hasColumn('kode_otp', 'kode')) {
                    $table->renameColumn('code', 'kode');
                }
            });
        }

        if (Schema::hasTable('reset_password_user')) {
            Schema::table('reset_password_user', function (Blueprint $table) {
                if (Schema::hasColumn('reset_password_user', 'reset_by') && ! Schema::hasColumn('reset_password_user', 'direset_oleh')) {
                    $table->renameColumn('reset_by', 'direset_oleh');
                }
            });
        }

        if (Schema::hasTable('barang_masuk')) {
            Schema::table('barang_masuk', function (Blueprint $table) {
                if (Schema::hasColumn('barang_masuk', 'rejection_reason') && ! Schema::hasColumn('barang_masuk', 'alasan_penolakan')) {
                    $table->renameColumn('rejection_reason', 'alasan_penolakan');
                }
            });
        }

        if (Schema::hasTable('detail_barang_masuk')) {
            Schema::table('detail_barang_masuk', function (Blueprint $table) {
                if (Schema::hasColumn('detail_barang_masuk', 'qty_baik') && ! Schema::hasColumn('detail_barang_masuk', 'jumlah_baik')) {
                    $table->renameColumn('qty_baik', 'jumlah_baik');
                }
                if (Schema::hasColumn('detail_barang_masuk', 'qty_kurang_baik') && ! Schema::hasColumn('detail_barang_masuk', 'jumlah_kurang_baik')) {
                    $table->renameColumn('qty_kurang_baik', 'jumlah_kurang_baik');
                }
                if (Schema::hasColumn('detail_barang_masuk', 'qty_rusak') && ! Schema::hasColumn('detail_barang_masuk', 'jumlah_rusak')) {
                    $table->renameColumn('qty_rusak', 'jumlah_rusak');
                }
            });
        }

        if (Schema::hasTable('barang_keluar')) {
            Schema::table('barang_keluar', function (Blueprint $table) {
                if (Schema::hasColumn('barang_keluar', 'tanggal_penarikan') && ! Schema::hasColumn('barang_keluar', 'tanggal_keluar')) {
                    $table->renameColumn('tanggal_penarikan', 'tanggal_keluar');
                }
                if (Schema::hasColumn('barang_keluar', 'rejection_reason') && ! Schema::hasColumn('barang_keluar', 'alasan_penolakan')) {
                    $table->renameColumn('rejection_reason', 'alasan_penolakan');
                }
            });
        }

        if (Schema::hasTable('detail_barang_keluar')) {
            Schema::table('detail_barang_keluar', function (Blueprint $table) {
                if (Schema::hasColumn('detail_barang_keluar', 'qty_baik') && ! Schema::hasColumn('detail_barang_keluar', 'jumlah_baik')) {
                    $table->renameColumn('qty_baik', 'jumlah_baik');
                }
                if (Schema::hasColumn('detail_barang_keluar', 'qty_kurang_baik') && ! Schema::hasColumn('detail_barang_keluar', 'jumlah_kurang_baik')) {
                    $table->renameColumn('qty_kurang_baik', 'jumlah_kurang_baik');
                }
                if (Schema::hasColumn('detail_barang_keluar', 'qty_rusak') && ! Schema::hasColumn('detail_barang_keluar', 'jumlah_rusak')) {
                    $table->renameColumn('qty_rusak', 'jumlah_rusak');
                }
            });
        }

        if (Schema::hasTable('ruangan_user')) {
            Schema::table('ruangan_user', function (Blueprint $table) {
                if (Schema::hasColumn('ruangan_user', 'is_primary') && ! Schema::hasColumn('ruangan_user', 'utama')) {
                    $table->renameColumn('is_primary', 'utama');
                }
                if (Schema::hasColumn('ruangan_user', 'is_pic') && ! Schema::hasColumn('ruangan_user', 'secondary')) {
                    $table->renameColumn('is_pic', 'secondary');
                }
            });
        }

        if (Schema::hasTable('pindah_barang')) {
            Schema::table('pindah_barang', function (Blueprint $table) {
                if (Schema::hasColumn('pindah_barang', 'rejection_reason') && ! Schema::hasColumn('pindah_barang', 'alasan_penolakan')) {
                    $table->renameColumn('rejection_reason', 'alasan_penolakan');
                }
            });
        }

        if (Schema::hasTable('detail_pindah_barang')) {
            Schema::table('detail_pindah_barang', function (Blueprint $table) {
                if (Schema::hasColumn('detail_pindah_barang', 'qty_baik') && ! Schema::hasColumn('detail_pindah_barang', 'jumlah_baik')) {
                    $table->renameColumn('qty_baik', 'jumlah_baik');
                }
                if (Schema::hasColumn('detail_pindah_barang', 'qty_kurang_baik') && ! Schema::hasColumn('detail_pindah_barang', 'jumlah_kurang_baik')) {
                    $table->renameColumn('qty_kurang_baik', 'jumlah_kurang_baik');
                }
                if (Schema::hasColumn('detail_pindah_barang', 'qty_rusak') && ! Schema::hasColumn('detail_pindah_barang', 'jumlah_rusak')) {
                    $table->renameColumn('qty_rusak', 'jumlah_rusak');
                }
            });
        }

        if (Schema::hasTable('stok_opname')) {
            Schema::table('stok_opname', function (Blueprint $table) {
                if (Schema::hasColumn('stok_opname', 'qty') && ! Schema::hasColumn('stok_opname', 'jumlah')) {
                    $table->renameColumn('qty', 'jumlah');
                }
            });
        }

        if (Schema::hasTable('log_audit')) {
            Schema::table('log_audit', function (Blueprint $table) {
                if (Schema::hasColumn('log_audit', 'jenis_kolom') && ! Schema::hasColumn('log_audit', 'kolom')) {
                    $table->renameColumn('jenis_kolom', 'kolom');
                }
            });
        }

        if (Schema::hasTable('pengaturan_website')) {
            Schema::table('pengaturan_website', function (Blueprint $table) {
                if (Schema::hasColumn('pengaturan_website', 'system_name') && ! Schema::hasColumn('pengaturan_website', 'nama_sistem')) {
                    $table->renameColumn('system_name', 'nama_sistem');
                }
                if (Schema::hasColumn('pengaturan_website', 'school_name') && ! Schema::hasColumn('pengaturan_website', 'nama_sekolah')) {
                    $table->renameColumn('school_name', 'nama_sekolah');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pengaturan_website')) {
            Schema::table('pengaturan_website', function (Blueprint $table) {
                if (Schema::hasColumn('pengaturan_website', 'nama_sistem') && ! Schema::hasColumn('pengaturan_website', 'system_name')) {
                    $table->renameColumn('nama_sistem', 'system_name');
                }
                if (Schema::hasColumn('pengaturan_website', 'nama_sekolah') && ! Schema::hasColumn('pengaturan_website', 'school_name')) {
                    $table->renameColumn('nama_sekolah', 'school_name');
                }
            });
        }

        if (Schema::hasTable('log_audit')) {
            Schema::table('log_audit', function (Blueprint $table) {
                if (Schema::hasColumn('log_audit', 'kolom') && ! Schema::hasColumn('log_audit', 'jenis_kolom')) {
                    $table->renameColumn('kolom', 'jenis_kolom');
                }
            });
        }

        if (Schema::hasTable('stok_opname')) {
            Schema::table('stok_opname', function (Blueprint $table) {
                if (Schema::hasColumn('stok_opname', 'jumlah') && ! Schema::hasColumn('stok_opname', 'qty')) {
                    $table->renameColumn('jumlah', 'qty');
                }
            });
        }

        if (Schema::hasTable('detail_pindah_barang')) {
            Schema::table('detail_pindah_barang', function (Blueprint $table) {
                if (Schema::hasColumn('detail_pindah_barang', 'jumlah_baik') && ! Schema::hasColumn('detail_pindah_barang', 'qty_baik')) {
                    $table->renameColumn('jumlah_baik', 'qty_baik');
                }
                if (Schema::hasColumn('detail_pindah_barang', 'jumlah_kurang_baik') && ! Schema::hasColumn('detail_pindah_barang', 'qty_kurang_baik')) {
                    $table->renameColumn('jumlah_kurang_baik', 'qty_kurang_baik');
                }
                if (Schema::hasColumn('detail_pindah_barang', 'jumlah_rusak') && ! Schema::hasColumn('detail_pindah_barang', 'qty_rusak')) {
                    $table->renameColumn('jumlah_rusak', 'qty_rusak');
                }
            });
        }

        if (Schema::hasTable('pindah_barang')) {
            Schema::table('pindah_barang', function (Blueprint $table) {
                if (Schema::hasColumn('pindah_barang', 'alasan_penolakan') && ! Schema::hasColumn('pindah_barang', 'rejection_reason')) {
                    $table->renameColumn('alasan_penolakan', 'rejection_reason');
                }
            });
        }

        if (Schema::hasTable('ruangan_user')) {
            Schema::table('ruangan_user', function (Blueprint $table) {
                if (Schema::hasColumn('ruangan_user', 'utama') && ! Schema::hasColumn('ruangan_user', 'is_primary')) {
                    $table->renameColumn('utama', 'is_primary');
                }
                if (Schema::hasColumn('ruangan_user', 'secondary') && ! Schema::hasColumn('ruangan_user', 'is_pic')) {
                    $table->renameColumn('secondary', 'is_pic');
                }
            });
        }

        if (Schema::hasTable('detail_barang_keluar')) {
            Schema::table('detail_barang_keluar', function (Blueprint $table) {
                if (Schema::hasColumn('detail_barang_keluar', 'jumlah_baik') && ! Schema::hasColumn('detail_barang_keluar', 'qty_baik')) {
                    $table->renameColumn('jumlah_baik', 'qty_baik');
                }
                if (Schema::hasColumn('detail_barang_keluar', 'jumlah_kurang_baik') && ! Schema::hasColumn('detail_barang_keluar', 'qty_kurang_baik')) {
                    $table->renameColumn('jumlah_kurang_baik', 'qty_kurang_baik');
                }
                if (Schema::hasColumn('detail_barang_keluar', 'jumlah_rusak') && ! Schema::hasColumn('detail_barang_keluar', 'qty_rusak')) {
                    $table->renameColumn('jumlah_rusak', 'qty_rusak');
                }
            });
        }

        if (Schema::hasTable('barang_keluar')) {
            Schema::table('barang_keluar', function (Blueprint $table) {
                if (Schema::hasColumn('barang_keluar', 'tanggal_keluar') && ! Schema::hasColumn('barang_keluar', 'tanggal_penarikan')) {
                    $table->renameColumn('tanggal_keluar', 'tanggal_penarikan');
                }
                if (Schema::hasColumn('barang_keluar', 'alasan_penolakan') && ! Schema::hasColumn('barang_keluar', 'rejection_reason')) {
                    $table->renameColumn('alasan_penolakan', 'rejection_reason');
                }
            });
        }

        if (Schema::hasTable('detail_barang_masuk')) {
            Schema::table('detail_barang_masuk', function (Blueprint $table) {
                if (Schema::hasColumn('detail_barang_masuk', 'jumlah_baik') && ! Schema::hasColumn('detail_barang_masuk', 'qty_baik')) {
                    $table->renameColumn('jumlah_baik', 'qty_baik');
                }
                if (Schema::hasColumn('detail_barang_masuk', 'jumlah_kurang_baik') && ! Schema::hasColumn('detail_barang_masuk', 'qty_kurang_baik')) {
                    $table->renameColumn('jumlah_kurang_baik', 'qty_kurang_baik');
                }
                if (Schema::hasColumn('detail_barang_masuk', 'jumlah_rusak') && ! Schema::hasColumn('detail_barang_masuk', 'qty_rusak')) {
                    $table->renameColumn('jumlah_rusak', 'qty_rusak');
                }
            });
        }

        if (Schema::hasTable('barang_masuk')) {
            Schema::table('barang_masuk', function (Blueprint $table) {
                if (Schema::hasColumn('barang_masuk', 'alasan_penolakan') && ! Schema::hasColumn('barang_masuk', 'rejection_reason')) {
                    $table->renameColumn('alasan_penolakan', 'rejection_reason');
                }
            });
        }

        if (Schema::hasTable('reset_password_user')) {
            Schema::table('reset_password_user', function (Blueprint $table) {
                if (Schema::hasColumn('reset_password_user', 'direset_oleh') && ! Schema::hasColumn('reset_password_user', 'reset_by')) {
                    $table->renameColumn('direset_oleh', 'reset_by');
                }
            });
        }

        if (Schema::hasTable('kode_otp')) {
            Schema::table('kode_otp', function (Blueprint $table) {
                if (Schema::hasColumn('kode_otp', 'kode') && ! Schema::hasColumn('kode_otp', 'code')) {
                    $table->renameColumn('kode', 'code');
                }
            });
        }

        if (Schema::hasTable('hak_akses')) {
            Schema::table('hak_akses', function (Blueprint $table) {
                if (Schema::hasColumn('hak_akses', 'hak') && ! Schema::hasColumn('hak_akses', 'permission')) {
                    $table->renameColumn('hak', 'permission');
                }
                if (Schema::hasColumn('hak_akses', 'diizinkan') && ! Schema::hasColumn('hak_akses', 'allowed')) {
                    $table->renameColumn('diizinkan', 'allowed');
                }
            });
        }

        if (Schema::hasTable('roles')) {
            Schema::table('roles', function (Blueprint $table) {
                if (Schema::hasColumn('roles', 'nama') && ! Schema::hasColumn('roles', 'name')) {
                    $table->renameColumn('nama', 'name');
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'nomor_whatsapp') && ! Schema::hasColumn('users', 'phone_whatsapp')) {
                    $table->renameColumn('nomor_whatsapp', 'phone_whatsapp');
                }
            });
        }

        if (Schema::hasTable('pengaturan_website') && ! Schema::hasTable('website_settings')) {
            Schema::rename('pengaturan_website', 'website_settings');
        }

        if (Schema::hasTable('log_audit') && ! Schema::hasTable('audit_log')) {
            Schema::rename('log_audit', 'audit_log');
        }

        if (Schema::hasTable('reset_password_user') && ! Schema::hasTable('user_password_resets')) {
            Schema::rename('reset_password_user', 'user_password_resets');
        }

        if (Schema::hasTable('kode_otp') && ! Schema::hasTable('otp_codes')) {
            Schema::rename('kode_otp', 'otp_codes');
        }

        if (Schema::hasTable('hak_akses') && ! Schema::hasTable('role_permissions')) {
            Schema::rename('hak_akses', 'role_permissions');
        }
    }
};
