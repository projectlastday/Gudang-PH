<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->dropForeign(['kategori_id']);
        });

        DB::statement('ALTER TABLE barang MODIFY kategori_id BIGINT UNSIGNED NULL');

        Schema::table('barang', function (Blueprint $table) {
            $table->foreign('kategori_id')->references('id')->on('kategori')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->dropForeign(['kategori_id']);
        });

        $fallbackKategoriId = DB::table('kategori')->whereNull('deleted_at')->orderBy('id')->value('id');
        if ($fallbackKategoriId) {
            DB::table('barang')->whereNull('kategori_id')->update(['kategori_id' => $fallbackKategoriId]);
        }

        DB::statement('ALTER TABLE barang MODIFY kategori_id BIGINT UNSIGNED NOT NULL');

        Schema::table('barang', function (Blueprint $table) {
            $table->foreign('kategori_id')->references('id')->on('kategori')->restrictOnDelete();
        });
    }
};
