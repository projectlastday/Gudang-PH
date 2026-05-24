<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ruangan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_ruangan');
            $table->string('tipe_ruangan');
            $table->foreignId('pic_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });

        Schema::create('stok_ruangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ruangan_id')->constrained('ruangan')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->unsignedInteger('stok_baik')->default(0);
            $table->unsignedInteger('stok_kurang_baik')->default(0);
            $table->unsignedInteger('stok_rusak')->default(0);
            $table->timestamps();
            $table->unique(['ruangan_id', 'barang_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_ruangan');
        Schema::dropIfExists('ruangan');
    }
};
