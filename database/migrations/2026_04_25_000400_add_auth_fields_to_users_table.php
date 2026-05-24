<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->after('name');
            $table->string('google_id')->nullable()->after('remember_token');
            $table->boolean('force_password_change')->default(false)->after('role');
            $table->string('otp_code')->nullable()->after('force_password_change');
            $table->string('otp_email')->nullable()->after('otp_code');
            $table->dateTime('otp_expires_at')->nullable()->after('otp_email');
        });

        DB::table('users')->orderBy('id')->get()->each(function ($user) {
            $username = Str::slug(str_contains((string) $user->email, '@') ? Str::before((string) $user->email, '@') : ($user->name ?: 'user-' . $user->id), '') ?: 'user-' . $user->id;

            $base = $username;
            $counter = 1;
            while (DB::table('users')->where('username', $username)->where('id', '!=', $user->id)->exists()) {
                $username = $base . $counter;
                $counter++;
            }

            DB::table('users')->where('id', $user->id)->update([
                'username' => $username,
                'force_password_change' => false,
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unique('username');
            $table->unique('google_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropUnique(['google_id']);
            $table->dropColumn(['username', 'google_id', 'force_password_change', 'otp_code', 'otp_email', 'otp_expires_at']);
        });
    }
};
