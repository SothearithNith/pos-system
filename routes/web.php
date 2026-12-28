<?php

use App\Http\Middleware\SetLocale;
use App\Livewire\Admin\Catalog\BarcodeLabelPage;
use App\Livewire\Admin\Catalog\BrandList;
use App\Livewire\Admin\Catalog\CategoryList;
use App\Livewire\Admin\Catalog\ColorList;
use App\Livewire\Admin\Catalog\ProductFormPage;
use App\Livewire\Admin\Catalog\ProductImportPage;
use App\Livewire\Admin\Catalog\ProductList;
use App\Livewire\Admin\Catalog\SizeList;
use App\Livewire\Admin\Catalog\TaxList;
use App\Livewire\Admin\Catalog\UnitList;
use App\Livewire\Admin\Catalog\WarrantyList;
use App\Livewire\Admin\Customer\CouponList;
use App\Livewire\Admin\Customer\CustomerList;
use App\Livewire\Admin\Customer\DiscoutList;
use App\Livewire\Admin\Customer\GroupCustomerList;
use App\Livewire\Admin\Customer\PriceGroupList;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Expense\AccountList;
use App\Livewire\Admin\Expense\ExpenseCategoryList;
use App\Livewire\Admin\Expense\ExpenseList;
use App\Livewire\Admin\Expense\IncomeList;
use App\Livewire\Admin\Inventory\StockAdjustmentList;
use App\Livewire\Admin\Inventory\StockAlertList;
use App\Livewire\Admin\Inventory\StockCheckDetail;
use App\Livewire\Admin\Inventory\StockCheckList;
use App\Livewire\Admin\Inventory\StockList;
use App\Livewire\Admin\Inventory\StockMovementList;
use App\Livewire\Admin\Inventory\StockTransferList;
use App\Livewire\Admin\Purchase\GoodsReceivingList;
use App\Livewire\Admin\Purchase\PurchaseForm;
use App\Livewire\Admin\Purchase\PurchaseList;
use App\Livewire\Admin\Purchase\PurchaseReturnList;
use App\Livewire\Admin\Purchase\SupplierDueList;
use App\Livewire\Admin\Purchase\SupplierList;
use App\Livewire\Admin\Purchase\SupplierPaymentList;
use App\Livewire\Admin\Report\CashReport;
use App\Livewire\Admin\Report\CashierReport;
use App\Livewire\Admin\Report\CustomerDueReport;
use App\Livewire\Admin\Report\CustomerReport;
use App\Livewire\Admin\Report\ExpenseReport;
use App\Livewire\Admin\Report\PaymentReport;
use App\Livewire\Admin\Report\ProductReport;
use App\Livewire\Admin\Report\ProfitReport;
use App\Livewire\Admin\Report\PurchaseReport;
use App\Livewire\Admin\Report\SaleReturnReport;
use App\Livewire\Admin\Report\SalesReport;
use App\Livewire\Admin\Report\StockReport;
use App\Livewire\Admin\Report\StockValuationReport;
use App\Livewire\Admin\Report\SupplierDueReport;
use App\Livewire\Admin\Report\TaxReport;
use App\Livewire\Admin\Sale\CashList;
use App\Livewire\Admin\Sale\CustomerDueList;
use App\Livewire\Admin\Sale\CustomerPaymentList;
use App\Livewire\Admin\Sale\QuotationList;
use App\Livewire\Admin\Sale\SaleFormPage;
use App\Livewire\Admin\Sale\SaleReturnList;
use App\Livewire\Admin\Sale\SaleShowPage;
use App\Livewire\Admin\Sale\SalesPage;
use App\Livewire\Admin\Sale\ShiftList;
use App\Livewire\Admin\Setting\ActivityLog\ActivityLogList;
use App\Livewire\Admin\Setting\Branch\BranchList;
use App\Livewire\Admin\Setting\Clients\ClientList;
use App\Livewire\Admin\Setting\Currency\CurrencyList;
use App\Livewire\Admin\Setting\PaymentMethod\PayMethodList;
use App\Livewire\Admin\Setting\Plan\PlanList;
use App\Livewire\Admin\Setting\Receipt\ReceiptSettingPage;
use App\Livewire\Admin\Setting\Roles\RoleList;
use App\Livewire\Admin\Setting\StockLocation\StockLocationList;
use App\Livewire\Admin\Setting\System\SettingPage;
use App\Livewire\Admin\Setting\Users\UserList;
use App\Livewire\Auth;
use Illuminate\Support\Facades\Auth as AuthFacade;
use Illuminate\Support\Facades\Route;

// Locale switching
Route::get('/locale/{locale}', function (string $locale) {
    abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 404);
    session(['locale' => $locale]);

    return back();
})->name('locale.switch');

Route::redirect('/', '/admin/dashboard');

Route::get('/login', Auth::class)
    ->middleware('guest')
    ->name('login');

Route::middleware(['auth'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // ---------- Dashboard ----------
        Route::get('/dashboard', Dashboard::class)
            ->middleware('permission:dashboard.view')
            ->name('dashboard');

        // ---------- Sales & Cash ----------
        Route::get('/sales', SalesPage::class)
            ->middleware('permission:sales.view')
            ->name('sales');
        Route::get('/sales/create', SaleFormPage::class)
            ->middleware('permission:sales.create')
            ->name('sales.create');
        Route::get('/sales/{sale}', SaleShowPage::class)
            ->middleware('permission:sales.view')
            ->name('sales.show');
        Route::get('/sales/{sale}/edit', SaleFormPage::class)
            ->middleware('permission:sales.update')
            ->name('sales.edit');
        // Route::get('/customer-dues', CustomerDueList::class)
        //     ->middleware('permission:customer-dues.view')
        //     ->name('customer-dues');
        // Route::get('/customer-payments', CustomerPaymentList::class)
        //     ->middleware('permission:customer-payments.view')
        //     ->name('customer-payments');
        // Route::get('/quotations', QuotationList::class)
        //     ->middleware('permission:quotations.view')
        //     ->name('quotations');
        // Route::get('/sale-returns', SaleReturnList::class)
        //     ->middleware('permission:sale-returns.view')
        //     ->name('sale-returns');
        Route::get('/shifts', ShiftList::class)
            ->middleware('permission:shifts.view')
            ->name('shifts');
        Route::get('/cash-registers', CashList::class)
            ->middleware('permission:cash-registers.view')
            ->name('cash-registers');

        // ---------- Purchasing ----------
        Route::get('/purchase-orders', PurchaseList::class)
            ->middleware('permission:purchase-orders.view')
            ->name('purchase-orders');
        Route::get('/purchase-orders/create', PurchaseForm::class)
            ->middleware('permission:purchase-orders.create')
            ->name('purchase-orders.create');
        Route::get('/purchase-orders/{purchase}/edit', PurchaseForm::class)
            ->middleware('permission:purchase-orders.update')
            ->name('purchase-orders.edit');
        // Route::get('/goods-receiving', GoodsReceivingList::class)
        //     ->middleware('permission:goods-receiving.view')
        //     ->name('goods-receiving');
        // Route::get('/purchase-returns', PurchaseReturnList::class)
        //     ->middleware('permission:purchase-returns.view')
        //     ->name('purchase-returns');
        // Route::get('/supplier-dues', SupplierDueList::class)
        //     ->middleware('permission:supplier-dues.view')
        //     ->name('supplier-dues');
        // Route::get('/supplier-payments', SupplierPaymentList::class)
        //     ->middleware('permission:supplier-payments.view')
        //     ->name('supplier-payments');
        Route::get('/suppliers', SupplierList::class)
            ->middleware('permission:suppliers.view')
            ->name('suppliers');

        // ---------- Expenses & Income ----------
        // Route::get('/expenses', ExpenseList::class)
        //     ->middleware('permission:expenses.view')
        //     ->name('expenses');
        // Route::get('/expense-categories', ExpenseCategoryList::class)
        //     ->middleware('permission:expense-categories.view')
        //     ->name('expense-categories');
        // Route::get('/incomes', IncomeList::class)
        //     ->middleware('permission:incomes.view')
        //     ->name('incomes');
        // Route::get('/accounts', AccountList::class)
        //     ->middleware('permission:accounts.view')
        //     ->name('accounts');

        // ---------- Inventory ----------
        Route::get('/stocks', StockList::class)
            ->middleware('permission:stocks.view')
            ->name('stocks');
        // Route::get('/stock-alerts', StockAlertList::class)
        //     ->middleware('permission:stock-alerts.view')
        //     ->name('stock-alerts');
        Route::get('/stock-movements', StockMovementList::class)
            ->middleware('permission:stock-movements.view')
            ->name('stock-movements');
        Route::get('/stock-checks', StockCheckList::class)
            ->middleware('permission:stock-checks.view')
            ->name('stock-checks');
        Route::get('/stock-checks/{stockCheck}', StockCheckDetail::class)
            ->middleware('permission:stock-checks.view')
            ->name('stock-checks.show');
        Route::get('/stock-adjustments', StockAdjustmentList::class)
            ->middleware('permission:stock-adjustments.view')
            ->name('stock-adjustments');
        Route::get('/stock-transfers', StockTransferList::class)
            ->middleware('permission:stock-transfers.view')
            ->name('stock-transfers');

        // ---------- Products ----------
        Route::get('/products', ProductList::class)
            ->middleware('permission:products.view')
            ->name('products');
        Route::get('/products/create', ProductFormPage::class)
            ->middleware('permission:products.create')
            ->name('products.create');
        Route::get('/products/{product}/edit', ProductFormPage::class)
            ->middleware('permission:products.update')
            ->name('products.edit');
        Route::get('/brands', BrandList::class)
            ->middleware('permission:brands.view')
            ->name('brands');
        Route::get('/categories', CategoryList::class)
            ->middleware('permission:categories.view')
            ->name('categories');
        // Route::get('/units', UnitList::class)
        //     ->middleware('permission:units.view')
        //     ->name('units');
        Route::get('/colors', ColorList::class)
            ->middleware('permission:colors.view')
            ->name('colors');
        Route::get('/sizes', SizeList::class)
            ->middleware('permission:sizes.view')
            ->name('sizes');
        // Route::get('/taxes', TaxList::class)
        //     ->middleware('permission:taxes.view')
        //     ->name('taxes');
        // Route::get('/warranties', WarrantyList::class)
        //     ->middleware('permission:warranties.view')
        //     ->name('warranties');
        // Route::get('/barcode-labels', BarcodeLabelPage::class)
        //     ->middleware('permission:barcode-labels.view')
        //     ->name('barcode-labels');
        // Route::get('/product-import', ProductImportPage::class)
        //     ->middleware('permission:product-import.view')
        //     ->name('product-import');

        // ---------- Customers & Discounts ----------
        Route::get('/customers', CustomerList::class)
            ->middleware('permission:customers.view')
            ->name('customers');
        Route::get('/customer-groups', GroupCustomerList::class)
            ->middleware('permission:customer-groups.view')
            ->name('customer-groups');
        Route::get('/discounts', DiscoutList::class)
            ->middleware('permission:discounts.view')
            ->name('discounts');
        // Route::get('/coupons', CouponList::class)
        //     ->middleware('permission:coupons.view')
        //     ->name('coupons');
        // Route::get('/price-groups', PriceGroupList::class)
        //     ->middleware('permission:price-groups.view')
        //     ->name('price-groups');

        // ---------- Reports ----------
        Route::prefix('reports')
            ->name('reports.')
            ->group(function () {
                // Route::get('/sales', SalesReport::class)
                //     ->middleware('permission:sales-report.view')
                //     ->name('sales');
                // Route::get('/products', ProductReport::class)
                //     ->middleware('permission:product-report.view')
                //     ->name('products');
                // Route::get('/sale-returns', SaleReturnReport::class)
                //     ->middleware('permission:sale-return-report.view')
                //     ->name('sale-returns');
                // Route::get('/customers', CustomerReport::class)
                //     ->middleware('permission:customer-report.view')
                //     ->name('customers');
                // Route::get('/cashiers', CashierReport::class)
                //     ->middleware('permission:cashier-report.view')
                //     ->name('cashiers');
                // Route::get('/stock', StockReport::class)
                //     ->middleware('permission:stock-report.view')
                //     ->name('stock');
                // Route::get('/stock-valuation', StockValuationReport::class)
                //     ->middleware('permission:stock-valuation-report.view')
                //     ->name('stock-valuation');
                // Route::get('/purchases', PurchaseReport::class)
                //     ->middleware('permission:purchase-report.view')
                //     ->name('purchases');
                // Route::get('/supplier-dues', SupplierDueReport::class)
                //     ->middleware('permission:supplier-due-report.view')
                //     ->name('supplier-dues');
                // Route::get('/profit', ProfitReport::class)
                //     ->middleware('permission:profit-report.view')
                //     ->name('profit');
                // Route::get('/expenses', ExpenseReport::class)
                //     ->middleware('permission:expense-report.view')
                //     ->name('expenses');
                // Route::get('/customer-dues', CustomerDueReport::class)
                //     ->middleware('permission:customer-due-report.view')
                //     ->name('customer-dues');
                // Route::get('/payments', PaymentReport::class)
                //     ->middleware('permission:payment-report.view')
                //     ->name('payments');
                // Route::get('/cash', CashReport::class)
                //     ->middleware('permission:cash-report.view')
                //     ->name('cash');
                // Route::get('/tax', TaxReport::class)
                //     ->middleware('permission:tax-report.view')
                //     ->name('tax');
            });

        // ---------- Settings ----------
        Route::prefix('settings')
            ->name('settings.')
            ->group(function () {
                Route::get('/clients', ClientList::class)
                    ->middleware('permission:clients.view')
                    ->name('clients');
                Route::get('/branches', BranchList::class)
                    ->middleware('permission:branches.view')
                    ->name('branches');
                Route::get('/stock-locations', StockLocationList::class)
                    ->middleware('permission:stock-locations.view')
                    ->name('stock-locations');
                Route::get('/payment-methods', PayMethodList::class)
                    ->middleware('permission:payment-methods.view')
                    ->name('payment-methods');
                // Route::get('/currencies', CurrencyList::class)
                //     ->middleware('permission:currencies.view')
                //     ->name('currencies');
                // Route::get('/receipts', ReceiptSettingPage::class)
                //     ->middleware('permission:receipt-settings.view')
                //     ->name('receipts');
                Route::get('/users', UserList::class)
                    ->middleware('permission:users.view')
                    ->name('users');
        Route::get('/plans', PlanList::class)
            ->middleware('permission:plans.view')
            ->name('plans');
                Route::get('/roles', RoleList::class)
                    ->middleware('permission:roles.view')
                    ->name('roles');
                Route::get('/activity-logs',  ActivityLogList::class)
                    ->middleware('permission:activity-logs.view')
                    ->name('activity-logs');
                Route::get('/system-configuration', SettingPage::class)
                    ->middleware('permission:system-configuration.view')
                    ->name('system-configuration');
            });

        // ---------- Logout ----------
        Route::post('/logout', function () {
            AuthFacade::guard('web')->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();

            return redirect()->route('login');
        })->name('logout');
    });

if (app()->isLocal()) {
    Route::get('/_errors/{code}', fn(int $code) => abort($code))
        ->whereIn('code', [401, 403, 404, 419, 429, 500, 503]);
}
