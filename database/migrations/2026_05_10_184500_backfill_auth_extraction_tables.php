<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasTable('otp_codes') || ! Schema::hasTable('password_change_requests')) {
            return;
        }

        foreach (['force_password_change', 'otp_code', 'otp_email', 'otp_expires_at'] as $column) {
            if (! Schema::hasColumn('users', $column)) {
                return;
            }
        }

        DB::table('users')
            ->select([
                'id',
                'email_verified_at',
                'force_password_change',
                'otp_code',
                'otp_email',
                'otp_expires_at',
                'created_at',
                'updated_at',
            ])
            ->where(function ($query) {
                $query->whereNotNull('otp_code')
                    ->orWhereNotNull('otp_email')
                    ->orWhereNotNull('otp_expires_at')
                    ->orWhere('force_password_change', true);
            })
            ->orderBy('id')
            ->chunkById(100, function ($users) {
                foreach ($users as $user) {
                    $timestamp = $user->updated_at ?? $user->created_at ?? now();

                    if ($user->otp_code) {
                        DB::table('otp_codes')->insert([
                            'user_id' => $user->id,
                            'code' => $user->otp_code,
                            'created_at' => $timestamp,
                            'expired_at' => $user->otp_expires_at,
                        ]);
                    }

                    if ($user->force_password_change) {
                        DB::table('password_change_requests')->insert([
                            'user_id' => $user->id,
                            'required' => true,
                            'reason' => 'Migrated from users.force_password_change during DB rework phase 1.',
                            'token' => null,
                            'expires_at' => null,
                            'used_at' => null,
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ]);
                    }
                }
            }, 'id');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Irreversible safely: once old auth state is copied into the new tables,
        // we avoid deleting rows because they may already have been used by runtime code.
    }
};
