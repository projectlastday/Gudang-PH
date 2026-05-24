<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $drops = [];

        foreach (['otp_code', 'otp_email', 'otp_expires_at', 'force_password_change'] as $column) {
            if (Schema::hasColumn('users', $column)) {
                $drops[] = $column;
            }
        }

        if ($drops === []) {
            return;
        }

        Schema::table('users', function (Blueprint $table) use ($drops) {
            $table->dropColumn($drops);
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'force_password_change')) {
                $table->boolean('force_password_change')->default(false)->after('created_by');
            }

            if (! Schema::hasColumn('users', 'otp_code')) {
                $table->string('otp_code')->nullable()->after('force_password_change');
            }

            if (! Schema::hasColumn('users', 'otp_email')) {
                $table->string('otp_email')->nullable()->after('otp_code');
            }

            if (! Schema::hasColumn('users', 'otp_expires_at')) {
                $table->dateTime('otp_expires_at')->nullable()->after('otp_email');
            }
        });
    }
};
