<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/** Run last: after RoleSeeder and MenuSeeder. Safe to run again. */
class MasterAdminSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 1) every action permission from RoleSeeder + every menu permission
        $names = collect(RoleSeeder::MODULES)
            ->flatMap(fn($actions, $module) => array_map(fn($a) => "{$module}.{$a}", $actions))
            ->merge(Menu::whereNotNull('permission_name')->pluck('permission_name'))
            ->unique();

        $names->each(fn($name) => Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));

        // 2) platform role: not shared with clients
        $role = Role::updateOrCreate(
            ['client_id' => null, 'name' => 'Master Admin', 'guard_name' => 'web'],
            ['name_kh' => 'អ្នកគ្រប់គ្រងមេ', 'is_system' => true, 'is_platform' => true, 'is_active' => true]
        );

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $role->syncPermissions(Permission::where('guard_name', 'web')->get());

        // 3) the user: not tied to any client
        $user = User::firstOrNew(['username' => 'admin']);

        // password is "0"; running this seeder again resets it to "0"
        $user->password = Hash::make('0');
        $user->name_en = 'Master Admin';
        $user->name_kh = 'អ្នកគ្រប់គ្រងមេ';

        // also repairs an existing "admin" account
        $user->client_id = null;
        $user->is_active = true;
        $user->save();

        $user->syncRoles([$role]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info("Master Admin has {$role->permissions()->count()} permissions.");
    }
}
