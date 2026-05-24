<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('barang_masuk') && ! Schema::hasColumn('barang_masuk', 'requested_by')) {
            Schema::table('barang_masuk', function (Blueprint $table) {
                $table->foreignId('requested_by')->nullable()->after('catatan')->constrained('users')->nullOnDelete();
            });
        }

        if (Schema::hasTable('barang_masuk') && Schema::hasTable('audit_log') && Schema::hasColumn('barang_masuk', 'requested_by')) {
            $rows = DB::table('audit_log')
                ->select('data_id', 'user_id')
                ->where('nama_tabel', 'barang_masuk')
                ->where('aksi', 'CREATE')
                ->whereNotNull('data_id')
                ->whereNotNull('user_id')
                ->orderBy('id')
                ->get();

            foreach ($rows as $row) {
                DB::table('barang_masuk')
                    ->where('id', $row->data_id)
                    ->whereNull('requested_by')
                    ->update(['requested_by' => $row->user_id]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('barang_masuk') && Schema::hasColumn('barang_masuk', 'requested_by')) {
            Schema::table('barang_masuk', function (Blueprint $table) {
                $table->dropConstrainedForeignId('requested_by');
            });
        }
    }
};
