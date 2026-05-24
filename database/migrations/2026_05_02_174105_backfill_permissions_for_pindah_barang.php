<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('role_permissions')
            ->where('permission', 'mutasi_ruangan.view')
            ->update(['permission' => 'pindah_barang.view']);

        DB::table('role_permissions')
            ->where('permission', 'mutasi_ruangan.manage')
            ->update(['permission' => 'pindah_barang.manage']);
    }

    public function down(): void
    {
        DB::table('role_permissions')
            ->where('permission', 'pindah_barang.view')
            ->update(['permission' => 'mutasi_ruangan.view']);

        DB::table('role_permissions')
            ->where('permission', 'pindah_barang.manage')
            ->update(['permission' => 'mutasi_ruangan.manage']);
    }
};
