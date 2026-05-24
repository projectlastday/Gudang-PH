<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('website_settings', function (Blueprint $table) {
            $table->string('system_name')->nullable()->after('logo_path');
            $table->string('school_name')->nullable()->after('system_name');
            $table->boolean('ai_chat_enabled')->default(true)->after('school_name');
            $table->boolean('google_login_enabled')->default(true)->after('ai_chat_enabled');
            $table->boolean('pdf_export_enabled')->default(true)->after('google_login_enabled');
        });

        DB::table('website_settings')->whereNull('system_name')->update([
            'system_name' => 'Gudang PH',
            'school_name' => 'Sekolah Permata Harapan',
            'ai_chat_enabled' => true,
            'google_login_enabled' => true,
            'pdf_export_enabled' => true,
        ]);

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('role', 50);
            $table->string('permission', 100);
            $table->boolean('allowed')->default(false);
            $table->timestamps();
            $table->unique(['role', 'permission']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');

        Schema::table('website_settings', function (Blueprint $table) {
            $table->dropColumn([
                'system_name',
                'school_name',
                'ai_chat_enabled',
                'google_login_enabled',
                'pdf_export_enabled',
            ]);
        });
    }
};
