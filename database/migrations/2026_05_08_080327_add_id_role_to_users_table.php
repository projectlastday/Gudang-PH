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
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('id_role')->nullable()->after('password');
        });

        // Migrate data
        $roles = DB::table('roles')->get();
        foreach ($roles as $role) {
            DB::table('users')
                ->where('role', $role->slug)
                ->update(['id_role' => $role->id]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('id_role')->references('id')->on('roles');
            $table->dropColumn('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->after('id_role');
        });

        // Migrate data back
        $roles = DB::table('roles')->get();
        foreach ($roles as $role) {
            DB::table('users')
                ->where('id_role', $role->id)
                ->update(['role' => $role->slug]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['id_role']);
            $table->dropColumn('id_role');
        });
    }
};
