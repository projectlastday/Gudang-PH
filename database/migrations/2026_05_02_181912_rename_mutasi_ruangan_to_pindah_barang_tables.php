<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('mutasi_ruangan', 'pindah_barang');
        Schema::rename('detail_mutasi_ruangan', 'detail_pindah_barang');

        Schema::table('detail_pindah_barang', function (Blueprint $table) {
            $table->renameColumn('mutasi_ruangan_id', 'pindah_barang_id');
        });
    }

    public function down(): void
    {
        Schema::table('detail_pindah_barang', function (Blueprint $table) {
            $table->renameColumn('pindah_barang_id', 'mutasi_ruangan_id');
        });

        Schema::rename('detail_pindah_barang', 'detail_mutasi_ruangan');
        Schema::rename('pindah_barang', 'mutasi_ruangan');
    }
};
