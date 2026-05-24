<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('role_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('id_role')->nullable()->after('id');
        });

        // Migrate data
        $roles = DB::table('roles')->get();
        foreach ($roles as $role) {
            DB::table('role_permissions')
                ->where('role', $role->slug)
                ->update(['id_role' => $role->id]);
        }

        Schema::table('role_permissions', function (Blueprint $table) {
            $table->dropUnique('role_permissions_role_permission_unique');
            $table->unique(['id_role', 'permission']);
            $table->foreign('id_role')->references('id')->on('roles')->onDelete('cascade');
            $table->dropColumn('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('role_permissions', function (Blueprint $table) {
            $table->string('role')->after('id_role');
        });

        // Migrate data back
        $roles = DB::table('roles')->get();
        foreach ($roles as $role) {
            DB::table('role_permissions')
                ->where('id_role', $role->id)
                ->update(['role' => $role->slug]);
        }

        Schema::table('role_permissions', function (Blueprint $table) {
            $table->dropForeign(['id_role']);
            $table->dropUnique(['id_role', 'permission']);
            $table->unique(['role', 'permission']);
            $table->dropColumn('id_role');
        });
    }
};
