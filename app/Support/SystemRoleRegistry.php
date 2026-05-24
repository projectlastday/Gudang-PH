<?php

namespace App\Support;

use App\Models\Role;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SystemRoleRegistry
{
    public static function canonicalRoles(): array
    {
        return [
            'admin' => 'Super Admin',
            'admin-2' => 'Admin',
            'manager' => 'Manager',
            'teacher' => 'Guru',
        ];
    }

    public static function baseRoles(): array
    {
        return self::canonicalRoles();
    }

    public static function superAdminName(): string
    {
        return self::canonicalRoles()['admin'];
    }

    public static function adminName(): string
    {
        return self::canonicalRoles()['admin-2'];
    }

    public static function managerName(): string
    {
        return self::canonicalRoles()['manager'];
    }

    public static function teacherName(): string
    {
        return self::canonicalRoles()['teacher'];
    }

    public static function nameForKey(string $key): ?string
    {
        return self::canonicalRoles()[$key] ?? null;
    }

    public static function keyForName(?string $name): string
    {
        $normalized = trim((string) $name);

        if ($normalized === '') {
            return '';
        }

        foreach (self::canonicalRoles() as $key => $label) {
            if (strcasecmp($normalized, $label) === 0) {
                return $key;
            }
        }

        return Str::slug($normalized, '-');
    }

    public static function labels(): array
    {
        if (! Schema::hasTable('roles')) {
            return self::baseRoles();
        }

        $roles = Role::query()
            ->orderByRaw("CASE WHEN nama = 'Super Admin' THEN 0 WHEN nama = 'Admin' THEN 1 WHEN nama = 'Manager' THEN 2 WHEN nama = 'Guru' THEN 3 ELSE 4 END")
            ->orderBy('nama')
            ->get(['id', 'nama']);

        if ($roles->isEmpty()) {
            return self::baseRoles();
        }

        $labels = [];
        foreach ($roles as $role) {
            $labels[self::keyForName($role->name)] = $role->name;
        }

        return $labels;
    }

    public static function exists(string $key): bool
    {
        if (! Schema::hasTable('roles')) {
            return array_key_exists($key, self::baseRoles());
        }

        return self::idForKey($key) !== null;
    }

    public static function isSystem(string $key): bool
    {
        return array_key_exists($key, self::canonicalRoles());
    }

    public static function label(string $key): string
    {
        return self::nameForKey($key) ?? self::labels()[$key] ?? ucfirst(str_replace(['-', '_'], ' ', $key));
    }

    public static function idForKey(string $key): ?int
    {
        if (! Schema::hasTable('roles')) {
            return null;
        }

        $canonicalName = self::nameForKey($key);
        if ($canonicalName !== null) {
            return Role::query()->where('nama', $canonicalName)->value('id');
        }

        return Role::query()
            ->get(['id', 'nama'])
            ->first(fn (Role $role) => self::keyForName($role->name) === $key)?->id;
    }

    public static function idsForKeys(array $keys): array
    {
        return collect($keys)
            ->map(fn ($key) => self::idForKey((string) $key))
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }
}
