<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        // Groups hold children. sort_order follows the position in this list.
        $tree = [
            ['slug' => 'dashboard', 'en' => 'Dashboard', 'kh' => 'ផ្ទាំងគ្រប់គ្រង', 'icon' => 'bi bi-speedometer2', 'route' => 'admin.dashboard', 'perm' => 'dashboard.view'],

            // ---------- Sales ----------
            [
                'slug' => 'sales-cash',
                'en' => 'Sales',
                'kh' => 'ការលក់',
                'icon' => 'bi bi-receipt',
                'perm' => 'sales-cash.view',
                'children' => [
                    ['slug' => 'pos', 'en' => 'POS / New Sale', 'kh' => 'លក់ទំនិញ (POS)', 'icon' => 'bi bi-cart3', 'route' => 'admin.sales.create', 'perm' => 'sales.create'],
                    ['slug' => 'sales', 'en' => 'Sales List', 'kh' => 'បញ្ជីការលក់', 'icon' => 'bi bi-receipt-cutoff', 'route' => 'admin.sales', 'perm' => 'sales.view'],
                    ['slug' => 'quotations', 'en' => 'Quotations', 'kh' => 'សម្រង់តម្លៃ', 'icon' => 'bi bi-file-earmark-text', 'route' => 'admin.quotations', 'perm' => 'quotations.view'],
                    ['slug' => 'sale-returns', 'en' => 'Sale Returns & Exchange', 'kh' => 'ការត្រឡប់ និងប្តូរទំនិញ', 'icon' => 'bi bi-arrow-counterclockwise', 'route' => 'admin.sale-returns', 'perm' => 'sale-returns.view'],
                    ['slug' => 'customer-dues', 'en' => 'Customer Dues', 'kh' => 'ប្រាក់អតិថិជនជំពាក់', 'icon' => 'bi bi-hourglass-split', 'route' => 'admin.customer-dues', 'perm' => 'customer-dues.view'],
                    ['slug' => 'customer-payments', 'en' => 'Customer Payments', 'kh' => 'ការទទួលប្រាក់ពីអតិថិជន', 'icon' => 'bi bi-box-arrow-in-down', 'route' => 'admin.customer-payments', 'perm' => 'customer-payments.view'],
                    ['slug' => 'shifts', 'en' => 'Shifts', 'kh' => 'វេន', 'icon' => 'bi bi-clock-history', 'route' => 'admin.shifts', 'perm' => 'shifts.view'],
                    ['slug' => 'cash-registers', 'en' => 'Cash Registers', 'kh' => 'ម៉ាស៊ីនគិតលុយ', 'icon' => 'bi bi-pc-display', 'route' => 'admin.cash-registers', 'perm' => 'cash-registers.view'],
                ],
            ],

            // ---------- Purchasing ----------
            [
                'slug' => 'purchasing',
                'en' => 'Purchasing',
                'kh' => 'ការទិញចូល',
                'icon' => 'bi bi-cart-plus',
                'perm' => 'purchasing.view',
                'children' => [
                    ['slug' => 'purchase-orders', 'en' => 'Purchase Orders', 'kh' => 'ការបញ្ជាទិញ', 'icon' => 'bi bi-bag-check', 'route' => 'admin.purchase-orders', 'perm' => 'purchase-orders.view'],
                    ['slug' => 'goods-receiving', 'en' => 'Goods Receiving', 'kh' => 'ការទទួលទំនិញ', 'icon' => 'bi bi-box-arrow-in-down', 'route' => 'admin.goods-receiving', 'perm' => 'goods-receiving.view'],
                    ['slug' => 'purchase-returns', 'en' => 'Purchase Returns', 'kh' => 'ការបង្វិលទំនិញទៅអ្នកផ្គត់ផ្គង់', 'icon' => 'bi bi-arrow-return-left', 'route' => 'admin.purchase-returns', 'perm' => 'purchase-returns.view'],
                    ['slug' => 'supplier-dues', 'en' => 'Supplier Dues', 'kh' => 'ប្រាក់ជំពាក់អ្នកផ្គត់ផ្គង់', 'icon' => 'bi bi-hourglass', 'route' => 'admin.supplier-dues', 'perm' => 'supplier-dues.view'],
                    ['slug' => 'supplier-payments', 'en' => 'Supplier Payments', 'kh' => 'ការទូទាត់ឱ្យអ្នកផ្គត់ផ្គង់', 'icon' => 'bi bi-send-check', 'route' => 'admin.supplier-payments', 'perm' => 'supplier-payments.view'],
                    ['slug' => 'suppliers', 'en' => 'Suppliers', 'kh' => 'អ្នកផ្គត់ផ្គង់', 'icon' => 'bi bi-truck', 'route' => 'admin.suppliers', 'perm' => 'suppliers.view'],
                ],
            ],

            // ---------- Expenses ----------
            [
                'slug' => 'accounting',
                'en' => 'Expenses & Income',
                'kh' => 'ចំណាយ និងចំណូល',
                'icon' => 'bi bi-wallet',
                'perm' => 'accounting.view',
                'children' => [
                    ['slug' => 'expenses', 'en' => 'Expenses', 'kh' => 'ចំណាយ', 'icon' => 'bi bi-cash', 'route' => 'admin.expenses', 'perm' => 'expenses.view'],
                    ['slug' => 'expense-categories', 'en' => 'Expense Categories', 'kh' => 'ប្រភេទចំណាយ', 'icon' => 'bi bi-folder', 'route' => 'admin.expense-categories', 'perm' => 'expense-categories.view'],
                    ['slug' => 'incomes', 'en' => 'Other Income', 'kh' => 'ចំណូលផ្សេងៗ', 'icon' => 'bi bi-plus-circle', 'route' => 'admin.incomes', 'perm' => 'incomes.view'],
                    ['slug' => 'accounts', 'en' => 'Cash & Bank Accounts', 'kh' => 'គណនីសាច់ប្រាក់ និងធនាគារ', 'icon' => 'bi bi-bank', 'route' => 'admin.accounts', 'perm' => 'accounts.view'],
                ],
            ],

            // ---------- Products ----------
            [
                'slug' => 'catalog',
                'en' => 'Products',
                'kh' => 'ផលិតផល',
                'icon' => 'bi bi-box-seam',
                'perm' => 'catalog.view',
                'children' => [
                    ['slug' => 'products', 'en' => 'Product List', 'kh' => 'បញ្ជីផលិតផល', 'icon' => 'bi bi-box-seam', 'route' => 'admin.products', 'perm' => 'products.view'],
                    ['slug' => 'categories', 'en' => 'Categories', 'kh' => 'ប្រភេទផលិតផល', 'icon' => 'bi bi-grid', 'route' => 'admin.categories', 'perm' => 'categories.view'],
                    ['slug' => 'brands', 'en' => 'Brands', 'kh' => 'ម៉ាកផលិតផល', 'icon' => 'bi bi-tags', 'route' => 'admin.brands', 'perm' => 'brands.view'],
                    ['slug' => 'units', 'en' => 'Units', 'kh' => 'ឯកតា', 'icon' => 'bi bi-box', 'route' => 'admin.units', 'perm' => 'units.view'],
                    ['slug' => 'colors', 'en' => 'Colors', 'kh' => 'ពណ៌', 'icon' => 'bi bi-palette', 'route' => 'admin.colors', 'perm' => 'colors.view'],
                    ['slug' => 'sizes', 'en' => 'Sizes', 'kh' => 'ទំហំ', 'icon' => 'bi bi-rulers', 'route' => 'admin.sizes', 'perm' => 'sizes.view'],
                    ['slug' => 'taxes', 'en' => 'Taxes', 'kh' => 'ពន្ធ', 'icon' => 'bi bi-percent', 'route' => 'admin.taxes', 'perm' => 'taxes.view'],
                    ['slug' => 'warranties', 'en' => 'Warranties', 'kh' => 'ការធានា', 'icon' => 'bi bi-shield-check', 'route' => 'admin.warranties', 'perm' => 'warranties.view'],
                    ['slug' => 'barcode-labels', 'en' => 'Barcode Labels', 'kh' => 'បោះពុម្ពបាកូដ', 'icon' => 'bi bi-upc-scan', 'route' => 'admin.barcode-labels', 'perm' => 'barcode-labels.view'],
                    ['slug' => 'product-import', 'en' => 'Import Products', 'kh' => 'នាំចូលផលិតផល', 'icon' => 'bi bi-upload', 'route' => 'admin.product-import', 'perm' => 'product-import.view'],
                ],
            ],

            // ---------- Inventory ----------
            [
                'slug' => 'inventory',
                'en' => 'Inventory',
                'kh' => 'ស្តុកទំនិញ',
                'icon' => 'bi bi-boxes',
                'perm' => 'inventory.view',
                'children' => [
                    ['slug' => 'stocks', 'en' => 'Stock', 'kh' => 'ស្តុក', 'icon' => 'bi bi-box2', 'route' => 'admin.stocks', 'perm' => 'stocks.view'],
                    ['slug' => 'stock-alerts', 'en' => 'Low Stock & Expiry', 'kh' => 'ស្តុកជិតអស់ និងផុតកំណត់', 'icon' => 'bi bi-exclamation-triangle', 'route' => 'admin.stock-alerts', 'perm' => 'stock-alerts.view'],
                    ['slug' => 'stock-movements', 'en' => 'Stock Movements', 'kh' => 'ចលនាស្តុក', 'icon' => 'bi bi-arrow-left-right', 'route' => 'admin.stock-movements', 'perm' => 'stock-movements.view'],
                    ['slug' => 'stock-checks', 'en' => 'Stock Checks', 'kh' => 'ការរាប់ស្តុក', 'icon' => 'bi bi-clipboard-check', 'route' => 'admin.stock-checks', 'perm' => 'stock-checks.view'],
                    ['slug' => 'stock-adjustments', 'en' => 'Stock Adjustments', 'kh' => 'ការកែតម្រូវស្តុក', 'icon' => 'bi bi-pencil-square', 'route' => 'admin.stock-adjustments', 'perm' => 'stock-adjustments.view'],
                    ['slug' => 'stock-transfers', 'en' => 'Stock Transfers', 'kh' => 'ការផ្ទេរស្តុក', 'icon' => 'bi bi-truck-flatbed', 'route' => 'admin.stock-transfers', 'perm' => 'stock-transfers.view'],
                    ['slug' => 'stock-locations', 'en' => 'Stock Locations', 'kh' => 'ទីតាំងស្តុក', 'icon' => 'bi bi-geo-alt', 'route' => 'admin.settings.stock-locations', 'perm' => 'stock-locations.view'],
                ],
            ],

            // ---------- Customers & discounts ----------
            [
                'slug' => 'customer-management',
                'en' => 'Customers & Discounts',
                'kh' => 'អតិថិជន និងការបញ្ចុះតម្លៃ',
                'icon' => 'bi bi-people',
                'perm' => 'customer-management.view',
                'children' => [
                    ['slug' => 'customers', 'en' => 'Customers', 'kh' => 'អតិថិជន', 'icon' => 'bi bi-person-lines-fill', 'route' => 'admin.customers', 'perm' => 'customers.view'],
                    ['slug' => 'customer-groups', 'en' => 'Customer Groups', 'kh' => 'ក្រុមអតិថិជន', 'icon' => 'bi bi-award', 'route' => 'admin.customer-groups', 'perm' => 'customer-groups.view'],
                    ['slug' => 'discounts', 'en' => 'Discounts', 'kh' => 'ការបញ្ចុះតម្លៃ', 'icon' => 'bi bi-percent', 'route' => 'admin.discounts', 'perm' => 'discounts.view'],
                    ['slug' => 'coupons', 'en' => 'Coupons', 'kh' => 'គូប៉ុង', 'icon' => 'bi bi-ticket-perforated', 'route' => 'admin.coupons', 'perm' => 'coupons.view'],
                    ['slug' => 'price-groups', 'en' => 'Price Groups', 'kh' => 'ក្រុមតម្លៃ', 'icon' => 'bi bi-currency-dollar', 'route' => 'admin.price-groups', 'perm' => 'price-groups.view'],
                ],
            ],

            // ---------- Sales reports ----------
            [
                'slug' => 'reports',
                'en' => 'Sales Reports',
                'kh' => 'របាយការណ៍លក់',
                'icon' => 'bi bi-bar-chart-line',
                'perm' => 'reports.view',
                'children' => [
                    ['slug' => 'sales-report', 'en' => 'Sales Summary', 'kh' => 'សង្ខេបការលក់', 'icon' => 'bi bi-graph-up-arrow', 'route' => 'admin.reports.sales', 'perm' => 'sales-report.view'],
                    ['slug' => 'product-report', 'en' => 'Product Performance', 'kh' => 'ផលិតផលលក់ដាច់', 'icon' => 'bi bi-trophy', 'route' => 'admin.reports.products', 'perm' => 'product-report.view'],
                    ['slug' => 'sale-return-report', 'en' => 'Sale Return Report', 'kh' => 'របាយការណ៍ទំនិញត្រឡប់', 'icon' => 'bi bi-arrow-counterclockwise', 'route' => 'admin.reports.sale-returns', 'perm' => 'sale-return-report.view'],
                    ['slug' => 'customer-report', 'en' => 'Customer Report', 'kh' => 'របាយការណ៍អតិថិជន', 'icon' => 'bi bi-person-heart', 'route' => 'admin.reports.customers', 'perm' => 'customer-report.view'],
                    ['slug' => 'cashier-report', 'en' => 'Cashier Performance', 'kh' => 'របាយការណ៍អ្នកគិតលុយ', 'icon' => 'bi bi-person-badge', 'route' => 'admin.reports.cashiers', 'perm' => 'cashier-report.view'],
                ],
            ],

            // ---------- Stock reports ----------
            [
                'slug' => 'inventory-reports',
                'en' => 'Stock & Purchase Reports',
                'kh' => 'របាយការណ៍ស្តុក និងទិញចូល',
                'icon' => 'bi bi-clipboard-data',
                'perm' => 'inventory-reports.view',
                'children' => [
                    ['slug' => 'stock-report', 'en' => 'Stock Report', 'kh' => 'របាយការណ៍ស្តុក', 'icon' => 'bi bi-clipboard-data', 'route' => 'admin.reports.stock', 'perm' => 'stock-report.view'],
                    ['slug' => 'stock-valuation-report', 'en' => 'Stock Valuation', 'kh' => 'តម្លៃស្តុក', 'icon' => 'bi bi-calculator', 'route' => 'admin.reports.stock-valuation', 'perm' => 'stock-valuation-report.view'],
                    ['slug' => 'purchase-report', 'en' => 'Purchase Report', 'kh' => 'របាយការណ៍ទិញចូល', 'icon' => 'bi bi-bag-dash', 'route' => 'admin.reports.purchases', 'perm' => 'purchase-report.view'],
                    ['slug' => 'supplier-due-report', 'en' => 'Supplier Due Report', 'kh' => 'របាយការណ៍ជំពាក់អ្នកផ្គត់ផ្គង់', 'icon' => 'bi bi-calendar-x', 'route' => 'admin.reports.supplier-dues', 'perm' => 'supplier-due-report.view'],
                ],
            ],

            // ---------- Finance reports ----------
            [
                'slug' => 'finance-reports',
                'en' => 'Finance Reports',
                'kh' => 'របាយការណ៍ហិរញ្ញវត្ថុ',
                'icon' => 'bi bi-graph-up',
                'perm' => 'finance-reports.view',
                'children' => [
                    ['slug' => 'profit-report', 'en' => 'Profit & Loss', 'kh' => 'ចំណេញ និងខាត', 'icon' => 'bi bi-cash-coin', 'route' => 'admin.reports.profit', 'perm' => 'profit-report.view'],
                    ['slug' => 'expense-report', 'en' => 'Expense Report', 'kh' => 'របាយការណ៍ចំណាយ', 'icon' => 'bi bi-wallet', 'route' => 'admin.reports.expenses', 'perm' => 'expense-report.view'],
                    ['slug' => 'customer-due-report', 'en' => 'Customer Due Aging', 'kh' => 'អាយុកាលបំណុលអតិថិជន', 'icon' => 'bi bi-calendar-week', 'route' => 'admin.reports.customer-dues', 'perm' => 'customer-due-report.view'],
                    ['slug' => 'payment-report', 'en' => 'Payment Method Report', 'kh' => 'របាយការណ៍វិធីបង់ប្រាក់', 'icon' => 'bi bi-wallet2', 'route' => 'admin.reports.payments', 'perm' => 'payment-report.view'],
                    ['slug' => 'cash-report', 'en' => 'Shift & Cash Report', 'kh' => 'របាយការណ៍វេន និងសាច់ប្រាក់', 'icon' => 'bi bi-cash-stack', 'route' => 'admin.reports.cash', 'perm' => 'cash-report.view'],
                    ['slug' => 'tax-report', 'en' => 'Tax Report', 'kh' => 'របាយការណ៍ពន្ធ', 'icon' => 'bi bi-file-earmark-ruled', 'route' => 'admin.reports.tax', 'perm' => 'tax-report.view'],
                ],
            ],

            // ---------- Clients & Branches ----------
            [
                'slug' => 'organization',
                'en' => 'Clients & Branches',
                'kh' => 'អតិថិជនប្រព័ន្ធ និងសាខា',
                'icon' => 'bi bi-buildings',
                'perm' => 'organization.view',
                'children' => [
                    ['slug' => 'clients', 'en' => 'Clients', 'kh' => 'ម្ចាស់ហាង', 'icon' => 'bi bi-shop', 'route' => 'admin.settings.clients', 'perm' => 'clients.view'],
                    ['slug' => 'plans', 'en' => 'Subscription Plans', 'kh' => 'គម្រោងសេវាកម្ម', 'icon' => 'bi bi-gem', 'route' => 'admin.settings.plans', 'perm' => 'plans.view'],
                    ['slug' => 'branches', 'en' => 'Branches', 'kh' => 'សាខា', 'icon' => 'bi bi-building', 'route' => 'admin.settings.branches', 'perm' => 'branches.view'],
                ],
            ],

            // ---------- Authentication ----------
            [
                'slug' => 'authentication',
                'en' => 'Authentication',
                'kh' => 'ការផ្ទៀងផ្ទាត់ និងសិទ្ធិ',
                'icon' => 'bi bi-shield-lock',
                'perm' => 'authentication.view',
                'children' => [
                    ['slug' => 'users', 'en' => 'Users', 'kh' => 'អ្នកប្រើប្រាស់', 'icon' => 'bi bi-person-gear', 'route' => 'admin.settings.users', 'perm' => 'users.view'],
                    ['slug' => 'roles', 'en' => 'Roles & Permissions', 'kh' => 'តួនាទី និងសិទ្ធិ', 'icon' => 'bi bi-shield-lock', 'route' => 'admin.settings.roles', 'perm' => 'roles.view'],
                    ['slug' => 'activity-logs', 'en' => 'Activity Log', 'kh' => 'កំណត់ត្រាសកម្មភាព', 'icon' => 'bi bi-journal-text', 'route' => 'admin.settings.activity-logs', 'perm' => 'activity-logs.view'],
                ],
            ],

            // ---------- Settings ----------
            [
                'slug' => 'settings',
                'en' => 'Settings',
                'kh' => 'ការកំណត់',
                'icon' => 'bi bi-gear',
                'perm' => 'settings.view',
                'children' => [
                    ['slug' => 'payment-methods', 'en' => 'Payment Methods', 'kh' => 'វិធីបង់ប្រាក់', 'icon' => 'bi bi-credit-card', 'route' => 'admin.settings.payment-methods', 'perm' => 'payment-methods.view'],
                    ['slug' => 'currencies', 'en' => 'Currencies & Exchange Rate', 'kh' => 'រូបិយប័ណ្ណ និងអត្រាប្តូរប្រាក់', 'icon' => 'bi bi-currency-exchange', 'route' => 'admin.settings.currencies', 'perm' => 'currencies.view'],
                    ['slug' => 'receipt-settings', 'en' => 'Receipt Settings', 'kh' => 'ការកំណត់វិក្កយបត្រ', 'icon' => 'bi bi-printer', 'route' => 'admin.settings.receipts', 'perm' => 'receipt-settings.view'],
                    ['slug' => 'system-configuration', 'en' => 'System Configuration', 'kh' => 'ការកំណត់ប្រព័ន្ធ', 'icon' => 'bi bi-sliders', 'route' => 'admin.settings.system-configuration', 'perm' => 'system-configuration.view'],
                ],
            ],
        ];

        $order = 0;
        $slugs = [];

        foreach ($tree as $item) {
            $parent = $this->save($item, null, ++$order, $slugs);

            foreach ($item['children'] ?? [] as $child) {
                $this->save($child, $parent->id, ++$order, $slugs);
            }
        }

        // menus removed from this list are hidden instead of deleted
        Menu::whereNotIn('slug', $slugs)->update(['is_active' => false]);
    }

    private function save(array $item, ?int $parentId, int $order, array &$slugs): Menu
    {
        $slugs[] = $item['slug'];
        $route = $item['route'] ?? null;

        return Menu::updateOrCreate(
            ['slug' => $item['slug']],
            [
                'parent_id' => $parentId,
                'name_en' => $item['en'],
                'name_kh' => $item['kh'],
                'icon' => $item['icon'],
                'route_name' => $route,
                'permission_name' => $item['perm'],
                'sort_order' => $order,
                'is_active' => true,
            ]
        );
    }
}
