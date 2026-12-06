<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /** module => actions. Permission name = "module.action". */
    public const MODULES = [
        // menu groups
        'dashboard' => ['view'],
        'sales-cash' => ['view'],
        'purchasing' => ['view'],
        'inventory' => ['view'],
        'catalog' => ['view'],
        'customer-management' => ['view'],
        'reports' => ['view'],
        'settings' => ['view'],

        // sales & cash register
        'sales' => ['view', 'create', 'void'],
        'shifts' => ['view', 'create', 'update'],      // create = open shift, update = close shift
        'cash-registers' => ['view', 'create', 'update', 'delete'],

        // purchasing
        'purchase-orders' => ['view', 'create', 'update', 'delete', 'receive'],
        'suppliers' => ['view', 'create', 'update', 'delete'],

        // inventory
        'stocks'            => ['view', 'create', 'update'],                          // create = opening stock, update = min_quantity
        'stock-movements'   => ['view'],
        'stock-checks'      => ['view', 'create', 'update', 'delete', 'approve'],     // start / counts / cancel = update, complete = approve
        'stock-adjustments' => ['view', 'create', 'update', 'delete', 'approve'],     // cancel = update
        'stock-transfers'   => ['view', 'create', 'update', 'delete', 'receive'],     // ship / cancel = update

        // catalog (variants use the products.* permissions)
        'products'   => ['view', 'create', 'update', 'delete'],
        'brands'     => ['view', 'create', 'update', 'delete'],
        'categories' => ['view', 'create', 'update', 'delete'],
        'colors'     => ['view', 'manage'],   // shared lists, managed by the platform
        'sizes'      => ['view', 'manage'],

        // customers
        'customers'       => ['view', 'create', 'update', 'delete'],
        'customer-groups' => ['view', 'create', 'update', 'delete'],
        'discounts'       => ['view', 'create', 'update', 'delete'],

        // reports (read-only; export = download as Excel / PDF)
        'sales-report'    => ['view', 'export'],
        'product-report'  => ['view', 'export'],
        'profit-report'   => ['view', 'export'],   // shows cost and margin: keep to Admin / Accountant
        'stock-report'    => ['view', 'export'],
        'purchase-report' => ['view', 'export'],
        'cash-report'     => ['view', 'export'],   // shifts, cash in/out, over/short
        'payment-report'  => ['view', 'export'],
        'customer-report' => ['view', 'export'],

        // settings
        'branches'             => ['view', 'create', 'update', 'delete'],
        'stock-locations'      => ['view', 'create', 'update', 'delete'],
        'payment-methods'      => ['view', 'create', 'update', 'delete'],
        'users'                => ['view', 'create', 'update', 'delete'],
        'roles'                => ['view', 'create', 'update', 'delete'],
        'system-configuration' => ['view', 'update'],
        'clients'              => ['view', 'create', 'update', 'delete'],   // lives under Settings in the menu
    ];

    /**
     * Never given to client roles.
     * Note: clients.view / clients.update ARE given to Admin, but only for their own client
     * (enforced in ClientPolicy / controller, not here).
     */
    public const PLATFORM_ONLY = ['clients.create', 'clients.delete', 'colors.manage', 'sizes.manage'];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 1) make sure every permission exists
        $all = [];
        foreach (self::MODULES as $module => $actions) {
            foreach ($actions as $action) {
                $all[] = "{$module}.{$action}";
                Permission::firstOrCreate(['name' => "{$module}.{$action}", 'guard_name' => 'web']);
            }
        }

        // 2) default roles
        $defaults = [
            // Platform owner: can manage clients, colors and sizes (everything else too).
            'Platform Admin' => [
                'name_kh'     => 'អ្នកគ្រប់គ្រងប្រព័ន្ធ',
                'is_platform' => true,
                'allow'       => ['*'],
            ],

            // Everything, including every report, except the platform-only permissions.
            'Admin' => [
                'name_kh' => 'អ្នកគ្រប់គ្រង',
                'allow'   => ['*'],
                'except'  => self::PLATFORM_ONLY,
            ],

            'Accountant' => [
                'name_kh' => 'គណនេយ្យករ',
                'allow'   => [
                    'dashboard.view',
                    'sales-cash.view',
                    'sales.view',
                    'shifts.view',
                    'cash-registers.view',
                    'purchasing.view',
                    'purchase-orders.view',
                    'purchase-orders.create',
                    'purchase-orders.update',
                    'suppliers.view',
                    'suppliers.create',
                    'suppliers.update',
                    'inventory.view',
                    'stocks.view',
                    'stock-movements.view',
                    'stock-checks.view',
                    'stock-checks.approve',
                    'stock-adjustments.view',
                    'stock-adjustments.approve',
                    'stock-transfers.view',
                    'catalog.view',
                    'products.view',
                    'customer-management.view',
                    'customers.view',
                    'customer-groups.view',
                    'discounts.view',

                    // all reports, with export
                    'reports.view',
                    'sales-report.*',
                    'product-report.*',
                    'profit-report.*',
                    'stock-report.*',
                    'purchase-report.*',
                    'cash-report.*',
                    'payment-report.*',
                    'customer-report.*',

                    'settings.view',
                    'payment-methods.view',
                    'stock-locations.view',
                ],
            ],

            'Stock' => [
                'name_kh' => 'អ្នកគ្រប់គ្រងស្តុក',
                'allow'   => [
                    'dashboard.view',
                    'purchasing.view',
                    'purchase-orders.view',
                    'purchase-orders.create',
                    'purchase-orders.update',
                    'purchase-orders.receive',
                    'suppliers.view',
                    'suppliers.create',
                    'suppliers.update',
                    'inventory.view',
                    'stocks.view',
                    'stocks.create',
                    'stocks.update',
                    'stock-movements.view',
                    'stock-checks.view',
                    'stock-checks.create',
                    'stock-checks.update',
                    'stock-adjustments.view',
                    'stock-adjustments.create',
                    'stock-adjustments.update',
                    'stock-transfers.*',
                    'catalog.view',
                    'products.view',
                    'products.create',
                    'products.update',
                    'brands.view',
                    'brands.create',
                    'brands.update',
                    'categories.view',
                    'categories.create',
                    'categories.update',
                    'colors.view',
                    'sizes.view',

                    // stock-related reports only (no profit / sales / cash)
                    'reports.view',
                    'stock-report.*',
                    'purchase-report.*',
                    'product-report.view',

                    'settings.view',
                    'stock-locations.view',
                ],
            ],

            'Cashier' => [
                'name_kh' => 'អ្នកគិតលុយ',
                'allow'   => [
                    'sales-cash.view',
                    'sales.view',
                    'sales.create',
                    'shifts.view',
                    'shifts.create',
                    'shifts.update',
                    'cash-registers.view',
                    'customer-management.view',
                    'customers.view',
                    'customers.create',
                    'customer-groups.view',
                    'discounts.view',
                    'catalog.view',
                    'products.view',
                    'inventory.view',
                    'stocks.view',

                    // own shift / cash summary only (restrict to their own shifts in the report query)
                    'reports.view',
                    'cash-report.view',

                    'settings.view',
                    'payment-methods.view',
                    'stock-locations.view',
                ],
            ],
        ];

        foreach ($defaults as $name => $def) {
            $isPlatform = $def['is_platform'] ?? false;

            $role = Role::firstOrCreate(
                ['client_id' => null, 'name' => $name, 'guard_name' => 'web'],
                ['is_system' => true, 'is_platform' => $isPlatform, 'is_active' => true]
            );
            $role->update([
                'name_kh'     => $def['name_kh'],
                'is_system'   => true,
                'is_platform' => $isPlatform,
            ]);

            $role->syncPermissions($this->expand($def['allow'], $def['except'] ?? [], $all));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function expand(array $allow, array $except, array $all): array
    {
        $match = fn(string $perm, array $patterns) => collect($patterns)
            ->contains(fn($p) => $p === '*' || $p === $perm
                || (str_ends_with($p, '.*') && str_starts_with($perm, substr($p, 0, -1))));

        return array_values(array_filter(
            $all,
            fn($perm) => $match($perm, $allow) && ! $match($perm, $except)
        ));
    }
}
