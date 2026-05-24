<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('barang') || ! Schema::hasColumn('barang', 'stok_minimum_baik')) {
            return;
        }

        Schema::table('barang', function (Blueprint $table) {
            $table->dropColumn('stok_minimum_baik');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('barang') || Schema::hasColumn('barang', 'stok_minimum_baik')) {
            return;
        }

        Schema::table('barang', function (Blueprint $table) {
            $table->unsignedInteger('stok_minimum_baik')->default(0)->after('stok_rusak');
        });
    }
};
