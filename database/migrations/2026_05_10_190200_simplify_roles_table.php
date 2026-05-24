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
        if (! Schema::hasTable('roles')) {
            return;
        }

        if (Schema::hasColumn('roles', 'slug')) {
            DB::table('roles')->where('slug', 'admin')->update(['name' => 'Super Admin']);
            DB::table('roles')->where('slug', 'admin-2')->update(['name' => 'Admin']);
            DB::table('roles')->where('slug', 'manager')->update(['name' => 'Manager']);
            DB::table('roles')->where('slug', 'teacher')->update(['name' => 'Guru']);
        }

        if (! Schema::hasColumn('roles', 'slug') && ! Schema::hasColumn('roles', 'is_system')) {
            return;
        }

        Schema::table('roles', function (Blueprint $table) {
            $drops = [];

            if (Schema::hasColumn('roles', 'slug')) {
                $drops[] = 'slug';
            }

            if (Schema::hasColumn('roles', 'is_system')) {
                $drops[] = 'is_system';
            }

            if ($drops !== []) {
                $table->dropColumn($drops);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        Schema::table('roles', function (Blueprint $table) {
            if (! Schema::hasColumn('roles', 'slug')) {
                $table->string('slug')->nullable()->after('id');
            }

            if (! Schema::hasColumn('roles', 'is_system')) {
                $table->boolean('is_system')->default(false)->after('name');
            }
        });

        DB::table('roles')->orderBy('id')->get(['id', 'name'])->each(function ($role) {
            $slug = match ($role->name) {
                'Super Admin' => 'admin',
                'Admin' => 'admin-2',
                'Manager' => 'manager',
                'Guru' => 'teacher',
                default => Str::slug((string) $role->name, '-') ?: 'role-' . $role->id,
            };

            $isSystem = in_array($role->name, ['Super Admin', 'Admin', 'Manager', 'Guru'], true);

            DB::table('roles')->where('id', $role->id)->update([
                'slug' => $slug,
                'is_system' => $isSystem,
            ]);
        });

        if (Schema::hasColumn('roles', 'slug')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->unique('slug');
            });
        }
    }
};
