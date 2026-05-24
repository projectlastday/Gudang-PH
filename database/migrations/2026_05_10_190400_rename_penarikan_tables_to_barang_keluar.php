<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('detail_penarikan') && Schema::hasColumn('detail_penarikan', 'penarikan_id')) {
            Schema::table('detail_penarikan', function (Blueprint $table) {
                $table->dropForeign(['penarikan_id']);
            });
        }

        if (Schema::hasTable('penarikan') && ! Schema::hasTable('barang_keluar')) {
            Schema::rename('penarikan', 'barang_keluar');
        }

        if (Schema::hasTable('detail_penarikan') && ! Schema::hasTable('detail_barang_keluar')) {
            Schema::rename('detail_penarikan', 'detail_barang_keluar');
        }

        if (Schema::hasTable('detail_barang_keluar') && Schema::hasColumn('detail_barang_keluar', 'penarikan_id')) {
            Schema::table('detail_barang_keluar', function (Blueprint $table) {
                $table->renameColumn('penarikan_id', 'barang_keluar_id');
            });
        }

        if (Schema::hasTable('detail_barang_keluar') && Schema::hasColumn('detail_barang_keluar', 'barang_keluar_id')) {
            Schema::table('detail_barang_keluar', function (Blueprint $table) {
                $table->foreign('barang_keluar_id')->references('id')->on('barang_keluar')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('detail_barang_keluar') && Schema::hasColumn('detail_barang_keluar', 'barang_keluar_id')) {
            Schema::table('detail_barang_keluar', function (Blueprint $table) {
                $table->dropForeign(['barang_keluar_id']);
            });
        }

        if (Schema::hasTable('detail_barang_keluar') && Schema::hasColumn('detail_barang_keluar', 'barang_keluar_id')) {
            Schema::table('detail_barang_keluar', function (Blueprint $table) {
                $table->renameColumn('barang_keluar_id', 'penarikan_id');
            });
        }

        if (Schema::hasTable('detail_barang_keluar') && ! Schema::hasTable('detail_penarikan')) {
            Schema::rename('detail_barang_keluar', 'detail_penarikan');
        }

        if (Schema::hasTable('barang_keluar') && ! Schema::hasTable('penarikan')) {
            Schema::rename('barang_keluar', 'penarikan');
        }

        if (Schema::hasTable('detail_penarikan') && Schema::hasColumn('detail_penarikan', 'penarikan_id')) {
            Schema::table('detail_penarikan', function (Blueprint $table) {
                $table->foreign('penarikan_id')->references('id')->on('penarikan')->restrictOnDelete();
            });
        }
    }
};
