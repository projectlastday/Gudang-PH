<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ruangan_user')) {
            return;
        }

        $hasUsersTable = Schema::hasTable('users');
        $hasRuanganTable = Schema::hasTable('ruangan');
        $hasUserRuanganColumn = $hasUsersTable && Schema::hasColumn('users', 'ruangan_id');
        $hasRuanganPicColumn = $hasRuanganTable && Schema::hasColumn('ruangan', 'pic_user_id');

        if ($hasUserRuanganColumn) {
            DB::table('users')
                ->select(['id', 'ruangan_id'])
                ->whereNotNull('ruangan_id')
                ->orderBy('id')
                ->chunkById(100, function ($users) {
                    foreach ($users as $user) {
                        $existing = DB::table('ruangan_user')
                            ->where('user_id', $user->id)
                            ->where('ruangan_id', $user->ruangan_id)
                            ->first();

                        if ($existing) {
                            DB::table('ruangan_user')
                                ->where('id', $existing->id)
                                ->update([
                                    'is_primary' => true,
                                    'updated_at' => now(),
                                ]);
                            continue;
                        }

                        DB::table('ruangan_user')->insert([
                            'user_id' => $user->id,
                            'ruangan_id' => $user->ruangan_id,
                            'is_primary' => true,
                            'is_pic' => false,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                });
        }

        if ($hasRuanganPicColumn) {
            DB::table('ruangan')
                ->select(['id', 'pic_user_id'])
                ->whereNotNull('pic_user_id')
                ->orderBy('id')
                ->chunkById(100, function ($rooms) {
                    foreach ($rooms as $room) {
                        $existing = DB::table('ruangan_user')
                            ->where('user_id', $room->pic_user_id)
                            ->where('ruangan_id', $room->id)
                            ->first();

                        DB::table('ruangan_user')
                            ->where('ruangan_id', $room->id)
                            ->where('user_id', '!=', $room->pic_user_id)
                            ->update([
                                'is_pic' => false,
                                'updated_at' => now(),
                            ]);

                        if ($existing) {
                            DB::table('ruangan_user')
                                ->where('id', $existing->id)
                                ->update([
                                    'is_pic' => true,
                                    'updated_at' => now(),
                                ]);
                            continue;
                        }

                        DB::table('ruangan_user')->insert([
                            'user_id' => $room->pic_user_id,
                            'ruangan_id' => $room->id,
                            'is_primary' => false,
                            'is_pic' => true,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                });
        }

        if ($hasUserRuanganColumn) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropForeign(['ruangan_id']);
                $table->dropColumn('ruangan_id');
            });
        }

        if ($hasRuanganPicColumn) {
            Schema::table('ruangan', function (Blueprint $table) {
                $table->dropForeign(['pic_user_id']);
                $table->dropColumn('pic_user_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'ruangan_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('ruangan_id')->nullable()->after('id_role')->constrained('ruangan')->nullOnDelete();
            });
        }

        if (Schema::hasTable('ruangan') && ! Schema::hasColumn('ruangan', 'pic_user_id')) {
            Schema::table('ruangan', function (Blueprint $table) {
                $table->foreignId('pic_user_id')->nullable()->after('tipe_ruangan')->constrained('users')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('ruangan_user')) {
            return;
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'ruangan_id')) {
            DB::table('ruangan_user')
                ->where('is_primary', true)
                ->orderBy('id')
                ->get(['user_id', 'ruangan_id'])
                ->each(function ($row) {
                    DB::table('users')->where('id', $row->user_id)->update(['ruangan_id' => $row->ruangan_id]);
                });
        }

        if (Schema::hasTable('ruangan') && Schema::hasColumn('ruangan', 'pic_user_id')) {
            DB::table('ruangan_user')
                ->where('is_pic', true)
                ->orderBy('id')
                ->get(['user_id', 'ruangan_id'])
                ->each(function ($row) {
                    DB::table('ruangan')->where('id', $row->ruangan_id)->update(['pic_user_id' => $row->user_id]);
                });
        }
    }
};
