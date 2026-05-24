<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('barang_masuk')
            && Schema::hasColumn('barang_masuk', 'sumber_toko')
            && ! Schema::hasColumn('barang_masuk', 'sumber')) {
            Schema::table('barang_masuk', function (Blueprint $table) {
                $table->renameColumn('sumber_toko', 'sumber');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('barang_masuk')
            && Schema::hasColumn('barang_masuk', 'sumber')
            && ! Schema::hasColumn('barang_masuk', 'sumber_toko')) {
            Schema::table('barang_masuk', function (Blueprint $table) {
                $table->renameColumn('sumber', 'sumber_toko');
            });
        }
    }
};
