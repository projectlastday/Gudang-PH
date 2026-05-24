<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user_password_resets')) {
            Schema::create('user_password_resets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('reset_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('audit_log')) {
            DB::table('audit_log')
                ->select(['user_id', 'data_id', 'created_at', 'updated_at'])
                ->where('nama_tabel', 'akun')
                ->where('aksi', 'RESET')
                ->orderBy('id')
                ->get()
                ->each(function ($row) {
                    $exists = DB::table('user_password_resets')
                        ->where('user_id', $row->data_id)
                        ->where('reset_by', $row->user_id)
                        ->where('created_at', $row->created_at)
                        ->exists();

                    if (! $exists) {
                        DB::table('user_password_resets')->insert([
                            'user_id' => $row->data_id,
                            'reset_by' => $row->user_id,
                            'created_at' => $row->created_at ?? now(),
                            'updated_at' => $row->updated_at ?? $row->created_at ?? now(),
                        ]);
                    }
                });
        }

        Schema::dropIfExists('password_change_requests');
    }

    public function down(): void
    {
        if (! Schema::hasTable('password_change_requests')) {
            Schema::create('password_change_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->boolean('required')->default(true);
                $table->string('reason')->nullable();
                $table->string('token')->nullable()->unique();
                $table->dateTime('expires_at')->nullable();
                $table->dateTime('used_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::dropIfExists('user_password_resets');
    }
};
