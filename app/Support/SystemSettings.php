<?php

namespace App\Support;

use App\Models\Role;
use App\Models\RolePermission;
use App\Models\User;
use App\Models\WebsiteSetting;
use Illuminate\Support\Facades\Schema;

class SystemSettings
{
    private static ?WebsiteSetting $cachedSetting = null;

    /** @var array<string, array<string, bool>> */
    private static array $permissionCache = [];

    public static function setting(): ?WebsiteSetting
    {
        if (! Schema::hasTable('pengaturan_website')) {
            return null;
        }

        if (self::$cachedSetting === null) {
            self::$cachedSetting = WebsiteSetting::query()->firstOrCreate(['id' => 1]);

            $updates = [];

            if (Schema::hasColumn('pengaturan_website', 'nama_sistem') && blank(self::$cachedSetting->nama_sistem)) {
                $updates['nama_sistem'] = 'Gudang PH';
            }

            if (Schema::hasColumn('pengaturan_website', 'nama_sekolah') && blank(self::$cachedSetting->nama_sekolah)) {
                $updates['nama_sekolah'] = 'Sekolah Permata Harapan';
            }

            if (Schema::hasColumn('pengaturan_website', 'ai_chat_enabled') && self::$cachedSetting->ai_chat_enabled === null) {
                $updates['ai_chat_enabled'] = true;
            }

            if (Schema::hasColumn('pengaturan_website', 'google_login_enabled') && self::$cachedSetting->google_login_enabled === null) {
                $updates['google_login_enabled'] = true;
            }

            if (Schema::hasColumn('pengaturan_website', 'otp_login_enabled') && self::$cachedSetting->otp_login_enabled === null) {
                $updates['otp_login_enabled'] = true;
            }

            if ($updates !== []) {
                self::$cachedSetting->update($updates);
                self::$cachedSetting->refresh();
            }
        }

        return self::$cachedSetting;
    }

    public static function systemName(): string
    {
        return trim((string) (self::setting()?->nama_sistem ?: 'Gudang PH'));
    }

    public static function schoolName(): string
    {
        return trim((string) (self::setting()?->nama_sekolah ?: 'Sekolah Permata Harapan'));
    }

    public static function logoPath(): string
    {
        return self::setting()?->logo_path ?: 'images/logo-ph.png';
    }

    public static function featureEnabled(string $key, bool $default = true): bool
    {
        $setting = self::setting();

        if (! $setting) {
            return $default;
        }

        return (bool) ($setting->{$key} ?? $default);
    }

    public static function userCan(?User $user, string $permission): bool
    {
        if (! $user || ! $user->role) {
            return false;
        }

        $roleKey = SystemRoleRegistry::keyForName($user->role->name);

        if (SystemPermissionRegistry::isLocked($roleKey, $permission)) {
            return true;
        }

        return self::permissionsForRole($user->id_role)[$permission] ?? SystemPermissionRegistry::defaultAllowed($roleKey, $permission);
    }

    /** @return array<string, bool> */
    public static function permissionsForRole(string|int|null $role): array
    {
        [$cacheKey, $roleId, $roleKey] = self::resolveRoleContext($role);

        if (isset(self::$permissionCache[$cacheKey])) {
            return self::$permissionCache[$cacheKey];
        }

        $permissions = [];

        foreach (array_keys(SystemPermissionRegistry::permissions()) as $permission) {
            $permissions[$permission] = SystemPermissionRegistry::defaultAllowed($roleKey, $permission);
        }

        if ($roleId && Schema::hasTable('hak_akses')) {
            RolePermission::query()
                ->where('id_role', $roleId)
                ->get(['hak', 'diizinkan'])
                ->each(function (RolePermission $row) use (&$permissions, $roleKey) {
                    $permissions[$row->permission] = SystemPermissionRegistry::isLocked($roleKey, $row->permission)
                        ? true
                        : (bool) $row->allowed;
                });
        }

        if (($permissions['ruangan.view'] ?? false) === true) {
            $permissions['ruangan.manage'] = true;
        }
        unset($permissions['ruangan.view']);

        return self::$permissionCache[$cacheKey] = $permissions;
    }

    private static function resolveRoleContext(string|int|null $role): array
    {
        if (is_int($role) || (is_string($role) && ctype_digit($role))) {
            $roleId = (int) $role;
            $roleName = Schema::hasTable('roles') ? Role::query()->whereKey($roleId)->value('nama') : null;
            $roleKey = SystemRoleRegistry::keyForName($roleName);

            return ["id:{$roleId}", $roleId ?: null, $roleKey];
        }

        $roleKey = SystemRoleRegistry::keyForName((string) $role);
        $roleId = $roleKey !== '' ? SystemRoleRegistry::idForKey($roleKey) : null;

        return ["key:{$roleKey}", $roleId, $roleKey];
    }

    public static function flush(): void
    {
        self::$cachedSetting = null;
        self::$permissionCache = [];
    }
}
