<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    private const CRUD = ['view', 'create', 'update', 'delete'];

    /** module => actions. Permission name = "module.action". */
    public const MODULES = [
        // menu groups
        'dashboard' => ['view'],
        'sales-cash' => ['view'],
        'purchasing' => ['view'],
        'accounting' => ['view'],
        'inventory' => ['view'],
        'catalog' => ['view'],
        'customer-management' => ['view'],
        'reports' => ['view'],
        'inventory-reports' => ['view'],
        'finance-reports' => ['view'],
        'settings' => ['view'],
        'organization' => ['view'],
        'authentication' => ['view'],

        // sales & cash register
        'sales' => ['view', 'create', 'update', 'void'],
        'quotations' => self::CRUD,
        'sale-returns' => ['view', 'create', 'approve'],
        'customer-dues' => ['view'],
        'customer-payments' => ['view', 'create', 'void'],
        'shifts' => ['view', 'create', 'update'],      // create = open shift, update = close shift
        'cash-registers' => self::CRUD,

        // purchasing
        'purchase-orders' => ['view', 'create', 'update', 'delete', 'receive'],
        'goods-receiving' => ['view', 'create'],
        'purchase-returns' => ['view', 'create', 'approve'],
        'supplier-dues' => ['view'],
        'supplier-payments' => ['view', 'create', 'void'],
        'suppliers' => self::CRUD,

        // expenses & income
        'expenses' => self::CRUD,
        'expense-categories' => self::CRUD,
        'incomes' => self::CRUD,
        'accounts' => self::CRUD,

        // inventory
        'stocks' => ['view', 'create', 'update'],      // create = opening stock, update = min_quantity
        'stock-alerts' => ['view'],
        'stock-movements' => ['view'],
        'stock-checks' => ['view', 'create', 'update', 'delete', 'approve'],
        'stock-adjustments' => ['view', 'create', 'update', 'delete', 'approve'],
        'stock-transfers' => ['view', 'create', 'update', 'delete', 'receive'],

        // catalog (variants use the products.* permissions)
        'products' => self::CRUD,
        'brands' => self::CRUD,
        'categories' => self::CRUD,
        'units' => self::CRUD,
        'taxes' => self::CRUD,
        'warranties' => self::CRUD,
        'barcode-labels' => ['view'],
        'product-import' => ['view', 'create'],
        'colors' => ['view', 'manage'],   // shared lists, managed by the platform
        'sizes' => ['view', 'manage'],

        // customers & pricing
        'customers' => self::CRUD,
        'customer-groups' => self::CRUD,
        'discounts' => self::CRUD,
        'coupons' => self::CRUD,
        'price-groups' => self::CRUD,

        // reports (export = download as Excel / PDF)
        'sales-report' => ['view', 'export'],
        'product-report' => ['view', 'export'],
        'sale-return-report' => ['view', 'export'],
        'customer-report' => ['view', 'export'],
        'cashier-report' => ['view', 'export'],
        'stock-report' => ['view', 'export'],
        'stock-valuation-report' => ['view', 'export'],   // shows cost
        'purchase-report' => ['view', 'export'],
        'supplier-due-report' => ['view', 'export'],
        'profit-report' => ['view', 'export'],            // shows cost and margin
        'expense-report' => ['view', 'export'],
        'customer-due-report' => ['view', 'export'],
        'payment-report' => ['view', 'export'],
        'cash-report' => ['view', 'export'],
        'tax-report' => ['view', 'export'],

        // settings
        'branches' => self::CRUD,
        'stock-locations' => self::CRUD,
        'payment-methods' => self::CRUD,
        'currencies' => self::CRUD,
        'receipt-settings' => ['view', 'update'],
        'users' => self::CRUD,
        'roles' => self::CRUD,
        'activity-logs' => ['view'],
        'system-configuration' => ['view', 'update'],
        'clients' => self::CRUD,
        'plans' => self::CRUD,                              // platform owner only
    ];

    /**
     * Never given to client roles.
     * clients.view / clients.update ARE given to Admin, but only for their own client
     * (enforced in ClientPolicy / controller, not here).
     */
    public const PLATFORM_ONLY = [
        'clients.create',
        'clients.delete',
        'colors.manage',
        'sizes.manage',
        'plans.view',
        'plans.create',
        'plans.update',
        'plans.delete'
    ];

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
            'Platform Admin' => [
                'name_kh' => 'អ្នកគ្រប់គ្រងប្រព័ន្ធ',
                'is_platform' => true,
                'allow' => ['*'],
            ],

            'Admin' => [
                'name_kh' => 'អ្នកគ្រប់គ្រង',
                'allow' => ['*'],
                'except' => self::PLATFORM_ONLY,
            ],

            'Accountant' => [
                'name_kh' => 'គណនេយ្យករ',
                'allow' => [
                    'dashboard.view',
                    'sales-cash.view',
                    'sales.view',
                    'quotations.view',
                    'sale-returns.view',
                    'customer-dues.view',
                    'customer-payments.*',
                    'shifts.view',
                    'cash-registers.view',

                    'purchasing.view',
                    'purchase-orders.view',
                    'purchase-orders.create',
                    'purchase-orders.update',
                    'goods-receiving.view',
                    'purchase-returns.view',
                    'supplier-dues.view',
                    'supplier-payments.*',
                    'suppliers.view',
                    'suppliers.create',
                    'suppliers.update',

                    'accounting.view',
                    'expenses.*',
                    'expense-categories.*',
                    'incomes.*',
                    'accounts.*',

                    'inventory.view',
                    'stocks.view',
                    'stock-alerts.view',
                    'stock-movements.view',
                    'stock-checks.view',
                    'stock-checks.approve',
                    'stock-adjustments.view',
                    'stock-adjustments.approve',
                    'stock-transfers.view',
                    'stock-locations.view',

                    'catalog.view',
                    'products.view',
                    'taxes.*',
                    'customer-management.view',
                    'customers.view',
                    'customer-groups.view',
                    'discounts.view',

                    // all reports, with export
                    'reports.view',
                    'inventory-reports.view',
                    'finance-reports.view',
                    'sales-report.*',
                    'product-report.*',
                    'sale-return-report.*',
                    'customer-report.*',
                    'cashier-report.*',
                    'stock-report.*',
                    'stock-valuation-report.*',
                    'purchase-report.*',
                    'supplier-due-report.*',
                    'profit-report.*',
                    'expense-report.*',
                    'customer-due-report.*',
                    'payment-report.*',
                    'cash-report.*',
                    'tax-report.*',

                    'settings.view',
                    'payment-methods.view',
                    'currencies.view',
                ],
            ],

            'Stock' => [
                'name_kh' => 'អ្នកគ្រប់គ្រងស្តុក',
                'allow' => [
                    'dashboard.view',
                    'purchasing.view',
                    'purchase-orders.view',
                    'purchase-orders.create',
                    'purchase-orders.update',
                    'purchase-orders.receive',
                    'goods-receiving.*',
                    'purchase-returns.view',
                    'purchase-returns.create',
                    'suppliers.view',
                    'suppliers.create',
                    'suppliers.update',

                    'inventory.view',
                    'stocks.view',
                    'stocks.create',
                    'stocks.update',
                    'stock-alerts.view',
                    'stock-movements.view',
                    'stock-checks.view',
                    'stock-checks.create',
                    'stock-checks.update',
                    'stock-adjustments.view',
                    'stock-adjustments.create',
                    'stock-adjustments.update',
                    'stock-transfers.*',
                    'stock-locations.view',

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
                    'units.view',
                    'units.create',
                    'units.update',
                    'warranties.view',
                    'barcode-labels.view',
                    'product-import.*',
                    'colors.view',
                    'sizes.view',

                    // stock-related reports only (no profit / sales / cash)
                    'reports.view',
                    'product-report.view',
                    'inventory-reports.view',
                    'stock-report.*',
                    'purchase-report.*',
                ],
            ],

            'Cashier' => [
                'name_kh' => 'អ្នកគិតលុយ',
                'allow' => [
                    'sales-cash.view',
                    'sales.view',
                    'sales.create',
                    'quotations.view',
                    'quotations.create',
                    'quotations.update',
                    'sale-returns.view',
                    'customer-dues.view',
                    'customer-payments.view',
                    'customer-payments.create',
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
                    'stock-locations.view',

                    // own shift / cash summary only (restrict to their own shifts in the report query)
                    'finance-reports.view',
                    'cash-report.view',

                    'settings.view',
                    'payment-methods.view',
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
                'name_kh' => $def['name_kh'],
                'is_system' => true,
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
