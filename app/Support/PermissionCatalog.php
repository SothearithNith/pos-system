<?php

namespace App\Support;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;

class PermissionCatalog
{
    public static function isPlatformOnly(string $permission): bool
    {
        foreach (RoleSeeder::PLATFORM_ONLY as $pattern) {
            if ($pattern === $permission) {
                return true;
            }
            if (str_ends_with($pattern, '.*') && str_starts_with($permission, substr($pattern, 0, -1))) {
                return true;
            }
        }

        return false;
    }
    public static function grantableBy(User $actor, bool $platformRole = false): Collection
    {
        $permissions = $actor->client_id
            ? $actor->getAllPermissions()
            : Permission::query()->get();

        $permissions = $permissions->where('guard_name', 'web');

        if (! $platformRole) {
            $permissions = $permissions->reject(fn($p) => self::isPlatformOnly($p->name));
        }

        return $permissions->sortBy('id')->values();
    }
}
