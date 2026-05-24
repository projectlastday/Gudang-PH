<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('ruangan_id')->nullable()->after('role')->constrained('ruangan')->nullOnDelete();
        });

        Schema::table('barang_masuk', function (Blueprint $table) {
            $table->string('status')->default('pending')->after('catatan');
            $table->foreignId('reviewed_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable()->after('reviewed_by');
            $table->text('rejection_reason')->nullable()->after('reviewed_at');
        });

        Schema::table('penarikan', function (Blueprint $table) {
            $table->foreignId('ruangan_id')->nullable()->after('requested_by')->constrained('ruangan')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('penarikan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ruangan_id');
        });

        Schema::table('barang_masuk', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['status', 'reviewed_at', 'rejection_reason']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ruangan_id');
        });
    }
};
