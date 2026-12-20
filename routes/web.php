<?php

use App\Livewire\Admin\Catalog\BrandList;
use App\Livewire\Admin\Catalog\CategoryList;
use App\Livewire\Admin\Catalog\ColorList;
use App\Livewire\Admin\Catalog\ProductFormPage;
use App\Livewire\Admin\Catalog\ProductList;
use Illuminate\Support\Facades\Auth as AuthFacade;
use Illuminate\Support\Facades\Route;

use App\Livewire\Auth;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Catalog\SizeList;
use App\Livewire\Admin\Customer\CustomerList;
use App\Livewire\Admin\Customer\DiscoutList;
use App\Livewire\Admin\Customer\GroupCustomerList;
use App\Livewire\Admin\Inventory\StockAdjustmentList;
use App\Livewire\Admin\Inventory\StockCheckDetail;
use App\Livewire\Admin\Inventory\StockCheckList;
use App\Livewire\Admin\Inventory\StockList;
use App\Livewire\Admin\Inventory\StockMovementList;
use App\Livewire\Admin\Inventory\StockTransferList;
use App\Livewire\Admin\Purchase\PurchaseForm;
use App\Livewire\Admin\Purchase\PurchaseList;
use App\Livewire\Admin\Purchase\SupplierList;
use App\Livewire\Admin\Sale\CashList;
use App\Livewire\Admin\Sale\SaleFormPage;
use App\Livewire\Admin\Sale\SaleShowPage;
use App\Livewire\Admin\Sale\SalesPage;
use App\Livewire\Admin\Sale\ShiftList;
use App\Livewire\Admin\Setting\Branch\BranchList;
use App\Livewire\Admin\Setting\Clients\ClientList;
use App\Livewire\Admin\Setting\PaymentMethod\PayMethodList;
use App\Livewire\Admin\Setting\Roles\RoleList;
use App\Livewire\Admin\Setting\StockLocation\StockLocationList;
use App\Livewire\Admin\Setting\System\SettingPage;
use App\Livewire\Admin\Setting\Users\UserList;

// Locale switching
Route::get('/locale/{locale}', function (string $locale) {
    abort_unless(
        in_array($locale, \App\Http\Middleware\SetLocale::SUPPORTED, true),
        404
    );

    session(['locale' => $locale]);

    return back();
})->name('locale.switch');

// Default redirect
Route::redirect('/', '/admin/dashboard');

// Authentication
Route::get('/login', Auth::class)
    ->middleware('guest')
    ->name('login');

// Admin routes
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
        Route::get('/sales/create', SaleFormPage::class)->name('sales.create');
        Route::get('/sales/{sale}', SaleShowPage::class)->name('sales.show');
        Route::get('/sales/{sale}/edit', SaleFormPage::class)->name('sales.edit');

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
        Route::get('/suppliers', SupplierList::class)
            ->middleware('permission:suppliers.view')
            ->name('suppliers');

        // ---------- Inventory ----------
        Route::get('/stocks', StockList::class)
            ->middleware('permission:stocks.view')
            ->name('stocks');

        Route::get('/stock-movements', StockMovementList::class)
            ->middleware('permission:stock-movements.view')
            ->name('stock-movements');

        Route::get('/stock-checks', StockCheckList::class)
            ->middleware('permission:stock-checks.view')
            ->name('stock-checks');
        Route::get('stock-checks/{stockCheck}', StockCheckDetail::class)->name('stock-checks.show');

        Route::get('/stock-adjustments', StockAdjustmentList::class)
            ->middleware('permission:stock-adjustments.view')
            ->name('stock-adjustments');

        Route::get('/stock-transfers', StockTransferList::class)
            ->middleware('permission:stock-transfers.view')
            ->name('stock-transfers');

        // ---------- Catalog ----------
        Route::prefix('products')->group(function () {
            Route::get('/', ProductList::class)
                ->middleware('permission:products.view')
                ->name('products');

            Route::get('/create', ProductFormPage::class)
                ->middleware('permission:products.create')
                ->name('products.create');

            Route::get('/{product}/edit', ProductFormPage::class)
                ->middleware('permission:products.update')
                ->name('products.edit');
        });


        Route::get('/brands', BrandList::class)
            ->middleware('permission:brands.view')
            ->name('brands');

        Route::get('/categories', CategoryList::class)
            ->middleware('permission:categories.view')
            ->name('categories');

        Route::get('/colors', ColorList::class)
            ->middleware('permission:colors.view')
            ->name('colors');

        Route::get('/sizes', SizeList::class)
            ->middleware('permission:sizes.view')
            ->name('sizes');
        Route::get('/customers', CustomerList::class)
            ->middleware('permission:customers.view')
            ->name('customers');

        Route::get('/customer-groups', GroupCustomerList::class)
            ->middleware('permission:customer-groups.view')
            ->name('customer-groups');

        Route::get('/discounts', DiscoutList::class)
            ->middleware('permission:discounts.view')
            ->name('discounts');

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

                // Route::get('/profit', ProfitReport::class)
                //     ->middleware('permission:profit-report.view')
                //     ->name('profit');

                // Route::get('/stock', StockReport::class)
                //     ->middleware('permission:stock-report.view')
                //     ->name('stock');

                // Route::get('/purchases', PurchaseReport::class)
                //     ->middleware('permission:purchase-report.view')
                //     ->name('purchases');

                // Route::get('/cash', CashReport::class)
                //     ->middleware('permission:cash-report.view')
                //     ->name('cash');

                // Route::get('/payments', PaymentReport::class)
                //     ->middleware('permission:payment-report.view')
                //     ->name('payments');

                // Route::get('/customers', CustomerReport::class)
                //     ->middleware('permission:customer-report.view')
                //     ->name('customers');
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

                Route::get('/users', UserList::class)
                    ->middleware('permission:users.view')
                    ->name('users');

                Route::get('/roles', RoleList::class)
                    ->middleware('permission:roles.view')
                    ->name('roles');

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
