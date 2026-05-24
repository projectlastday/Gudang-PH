<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi_ruangan', function (Blueprint $table) {
            $table->id();
            $table->dateTime('tanggal_mutasi');
            $table->foreignId('ruangan_asal_id')->constrained('ruangan')->restrictOnDelete();
            $table->foreignId('ruangan_tujuan_id')->constrained('ruangan')->restrictOnDelete();
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });

        Schema::create('detail_mutasi_ruangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mutasi_ruangan_id')->constrained('mutasi_ruangan')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->unsignedInteger('qty_baik')->default(0);
            $table->unsignedInteger('qty_kurang_baik')->default(0);
            $table->unsignedInteger('qty_rusak')->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_mutasi_ruangan');
        Schema::dropIfExists('mutasi_ruangan');
    }
};
