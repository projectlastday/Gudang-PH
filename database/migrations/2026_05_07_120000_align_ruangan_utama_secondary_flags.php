<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $users = DB::table('users')
            ->whereNotNull('ruangan_id')
            ->get(['id', 'ruangan_id']);

        foreach ($users as $user) {
            DB::table('ruangan_user')->updateOrInsert(
                ['user_id' => $user->id, 'ruangan_id' => $user->ruangan_id],
                [
                    'is_primary' => true,
                    'is_pic' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            DB::table('ruangan')
                ->where('id', $user->ruangan_id)
                ->update(['pic_user_id' => $user->id]);
        }
    }

    public function down(): void
    {
        // Data alignment only; no destructive rollback.
    }
};
