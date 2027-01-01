<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BranchesController;
use App\Http\Controllers\Api\V1\BrandController;
use App\Http\Controllers\Api\V1\CashRegisterController;
use App\Http\Controllers\Api\V1\CashShiftController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\ClientController;
use App\Http\Controllers\Api\V1\ColorController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\CustomerGroupController;
use App\Http\Controllers\Api\V1\DiscountController;
use App\Http\Controllers\Api\V1\PaymentMethodController;
use App\Http\Controllers\Api\V1\ProdcutController;
use App\Http\Controllers\Api\V1\PurchaseController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\SaleController;
use App\Http\Controllers\Api\V1\SerialNumberController;
use App\Http\Controllers\Api\V1\SizeController;
use App\Http\Controllers\Api\V1\StockAdjustmentController;
use App\Http\Controllers\Api\V1\StockCheckController;
use App\Http\Controllers\Api\V1\StockController;
use App\Http\Controllers\Api\V1\StockLocationController;
use App\Http\Controllers\Api\V1\StockMovementController;
use App\Http\Controllers\Api\V1\StockTransferController;
use App\Http\Controllers\Api\V1\SupplierController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\UserLocationController;
use App\Http\Controllers\Api\V1\VariantController;
use App\Models\SerialNumber;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // Sign in (max 5 attempts per minute per IP)
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('api.v1.login');

    // Get a new access token. Only a REFRESH token is accepted here.
    Route::post('/refresh', [AuthController::class, 'refresh'])
        ->middleware(['auth:sanctum', 'abilities:refresh', 'throttle:10,1'])
        ->name('api.v1.refresh');

    // Everything else needs an ACCESS token (a refresh token is rejected).
    Route::middleware(['auth:sanctum', 'abilities:access'])->group(function () {

        Route::post('/logout', [AuthController::class, 'logout'])->name('api.v1.logout');
        Route::get('/me', [AuthController::class, 'me'])->name('api.v1.me');
        Route::get('/user', [AuthController::class, 'me'])->name('api.v1.user');   // old URL

        // ---------------- Users ----------------
        Route::controller(UserController::class)->prefix('users')->group(function () {
            Route::get('/', 'index')->middleware('permission:users.view');
            Route::post('/', 'store')->middleware('permission:users.create');
            Route::get('/{user}', 'show')->middleware('permission:users.view');
            Route::match(['put', 'patch'], '/{user}', 'update')->middleware('permission:users.update');
            Route::delete('/{user}', 'destroy')->middleware('permission:users.delete');
        });

        // Which locations a user may work in
        Route::get('users/{user}/locations', [UserLocationController::class, 'show'])
            ->middleware('permission:users.view');
        Route::put('users/{user}/locations', [UserLocationController::class, 'update'])
            ->middleware('permission:users.update');

        // ---------------- Roles & permissions ----------------
        // custom routes FIRST, so "options" is not read as {role}
        Route::get('/permissions', [RoleController::class, 'permissions'])
            ->middleware('permission:roles.view|roles.create|roles.update');

        Route::controller(RoleController::class)->prefix('roles')->group(function () {
            Route::get('/options', 'options')->middleware('permission:users.create|users.update|roles.view');
            Route::patch('/{role}/toggle-status', 'toggleStatus')->middleware('permission:roles.update');

            Route::get('/', 'index')->middleware('permission:roles.view');
            Route::post('/', 'store')->middleware('permission:roles.create');
            Route::get('/{role}', 'show')->middleware('permission:roles.view');
            Route::match(['put', 'patch'], '/{role}', 'update')->middleware('permission:roles.update');
            Route::delete('/{role}', 'destroy')->middleware('permission:roles.delete');
        });

        // ---------------- Branches ----------------
        Route::controller(BranchesController::class)->prefix('branches')->group(function () {
            Route::get('/location-options', 'locationOptions')
                ->middleware('permission:users.create|users.update|branches.view');
            Route::patch('/{branch}/toggle-status', 'toggleStatus')->middleware('permission:branches.update');

            Route::get('/', 'index')->middleware('permission:branches.view');
            Route::post('/', 'store')->middleware('permission:branches.create');
            Route::get('/{branch}', 'show')->middleware('permission:branches.view');
            Route::match(['put', 'patch'], '/{branch}', 'update')->middleware('permission:branches.update');
            Route::delete('/{branch}', 'destroy')->middleware('permission:branches.delete');
        });

        // ---------------- Stock locations ----------------
        Route::controller(StockLocationController::class)->prefix('stock-locations')->group(function () {
            Route::patch('/{stock_location}/toggle-status', 'toggleStatus')->middleware('permission:stock-locations.update');

            Route::get('/', 'index')->middleware('permission:stock-locations.view');
            Route::post('/', 'store')->middleware('permission:stock-locations.create');
            Route::get('/{stock_location}', 'show')->middleware('permission:stock-locations.view');
            Route::match(['put', 'patch'], '/{stock_location}', 'update')->middleware('permission:stock-locations.update');
            Route::delete('/{stock_location}', 'destroy')->middleware('permission:stock-locations.delete');
        });

        // ---------------- Suppliers ----------------
        Route::controller(SupplierController::class)->prefix('suppliers')->group(function () {
            Route::patch('/{supplier}/toggle-status', 'toggleStatus')->middleware('permission:suppliers.update');

            Route::get('/', 'index')->middleware('permission:suppliers.view');
            Route::post('/', 'store')->middleware('permission:suppliers.create');
            Route::get('/{supplier}', 'show')->middleware('permission:suppliers.view');
            Route::match(['put', 'patch'], '/{supplier}', 'update')->middleware('permission:suppliers.update');
            Route::delete('/{supplier}', 'destroy')->middleware('permission:suppliers.delete');
        });

        // ---------------- Platform / shared lists ----------------
        // colors & sizes: everyone can read, only the platform can write
        Route::controller(ColorController::class)->prefix('colors')->group(function () {
            Route::patch('/{color}/toggle-status', 'toggleStatus')->middleware('permission:colors.manage');
            Route::get('/', 'index')->middleware('permission:colors.view');
            Route::post('/', 'store')->middleware('permission:colors.manage');
            Route::get('/{color}', 'show')->middleware('permission:colors.view');
            Route::match(['put', 'patch'], '/{color}', 'update')->middleware('permission:colors.manage');
            Route::delete('/{color}', 'destroy')->middleware('permission:colors.manage');
        });

        Route::controller(SizeController::class)->prefix('sizes')->group(function () {
            Route::patch('/{size}/toggle-status', 'toggleStatus')->middleware('permission:sizes.manage');
            Route::get('/', 'index')->middleware('permission:sizes.view');
            Route::post('/', 'store')->middleware('permission:sizes.manage');
            Route::get('/{size}', 'show')->middleware('permission:sizes.view');
            Route::match(['put', 'patch'], '/{size}', 'update')->middleware('permission:sizes.manage');
            Route::delete('/{size}', 'destroy')->middleware('permission:sizes.manage');
        });

        Route::controller(ClientController::class)->prefix('clients')->group(function () {
            Route::patch('/{client}/toggle-status', 'toggleStatus')->middleware('permission:clients.update');
            Route::get('/', 'index')->middleware('permission:clients.view');
            Route::post('/', 'store')->middleware('permission:clients.create');
            Route::get('/{client}', 'show')->middleware('permission:clients.view');
            Route::match(['put', 'patch'], '/{client}', 'update')->middleware('permission:clients.update');
            Route::delete('/{client}', 'destroy')->middleware('permission:clients.delete');
        });

        // ---------------- Catalog ----------------
        Route::controller(BrandController::class)->prefix('brands')->group(function () {
            Route::patch('/{brand}/toggle-status', 'toggleStatus')->middleware('permission:brands.update');
            Route::get('/', 'index')->middleware('permission:brands.view');
            Route::post('/', 'store')->middleware('permission:brands.create');
            Route::get('/{brand}', 'show')->middleware('permission:brands.view');
            Route::match(['put', 'patch'], '/{brand}', 'update')->middleware('permission:brands.update');
            Route::delete('/{brand}', 'destroy')->middleware('permission:brands.delete');
        });

        Route::controller(CategoryController::class)->prefix('categories')->group(function () {
            Route::patch('/{category}/toggle-status', 'toggleStatus')->middleware('permission:categories.update');
            Route::get('/', 'index')->middleware('permission:categories.view');
            Route::post('/', 'store')->middleware('permission:categories.create');
            Route::get('/{category}', 'show')->middleware('permission:categories.view');
            Route::match(['put', 'patch'], '/{category}', 'update')->middleware('permission:categories.update');
            Route::delete('/{category}', 'destroy')->middleware('permission:categories.delete');
        });

        // Route::controller(ProdcutController::class)->prefix('products')->group(function () {
        //     Route::patch('/{product}/toggle-status', 'toggleStatus')->middleware('permission:products.update');
        //     Route::get('/', 'index')->middleware('permission:products.view');
        //     Route::post('/', 'store')->middleware('permission:products.create');
        //     Route::get('/{product}', 'show')->middleware('permission:products.view');
        //     Route::match(['put', 'patch'], '/{product}', 'update')->middleware('permission:products.update');
        //     Route::delete('/{product}', 'destroy')->middleware('permission:products.delete');
        // });

        // // variants are managed through the products permissions
        // Route::controller(VariantController::class)->prefix('variants')->group(function () {
        //     Route::patch('/{variant}/toggle-status', 'toggleStatus')->middleware('permission:products.update');
        //     Route::get('/', 'index')->middleware('permission:products.view');
        //     Route::post('/', 'store')->middleware('permission:products.create');
        //     Route::get('/{variant}', 'show')->middleware('permission:products.view');
        //     Route::match(['put', 'patch'], '/{variant}', 'update')->middleware('permission:products.update');
        //     Route::delete('/{variant}', 'destroy')->middleware('permission:products.delete');
        // });

        Route::controller(ProdcutController::class)->prefix('products')->group(function () {
            // fixed paths must come before /{product}
            Route::get('/summary', 'summary')->middleware('permission:products.view');
            Route::patch('/bulk-status', 'bulkStatus')->middleware('permission:products.update');
            Route::patch('/{product}/toggle-status', 'toggleStatus')->middleware('permission:products.update');
            Route::get('/', 'index')->middleware('permission:products.view');
            Route::post('/', 'store')->middleware('permission:products.create');
            Route::get('/{product}', 'show')->middleware('permission:products.view');
            Route::match(['put', 'patch'], '/{product}', 'update')->middleware('permission:products.update');
            Route::delete('/{product}', 'destroy')->middleware('permission:products.delete');
        });

        // variants are managed through the products permissions
        Route::controller(VariantController::class)->prefix('variants')->group(function () {
            Route::patch('/{variant}/toggle-status', 'toggleStatus')->middleware('permission:products.update');
            Route::get('/', 'index')->middleware('permission:products.view');
            Route::post('/', 'store')->middleware('permission:products.create');
            Route::get('/{variant}', 'show')->middleware('permission:products.view');
            Route::match(['put', 'patch'], '/{variant}', 'update')->middleware('permission:products.update');
            Route::delete('/{variant}', 'destroy')->middleware('permission:products.delete');
        });

        Route::controller(SerialNumberController::class)->prefix('variants/{variant}/serials')->group(function () {
            Route::get('/', 'index')->middleware('permission:products.view');
            Route::post('/', 'store')->middleware('permission:products.update');
            Route::delete('/{serial}', 'destroy')->middleware('permission:products.update');
        });

        // ---------------- Settings ----------------
        // renamed from /payment-method to plural, to match the permission name "payment-methods"
        Route::controller(PaymentMethodController::class)->prefix('payment-methods')->group(function () {
            Route::patch('/{payment_method}/toggle-status', 'toggleStatus')->middleware('permission:payment-methods.update');
            Route::get('/', 'index')->middleware('permission:payment-methods.view');
            Route::post('/', 'store')->middleware('permission:payment-methods.create');
            Route::get('/{payment_method}', 'show')->middleware('permission:payment-methods.view');
            Route::match(['put', 'patch'], '/{payment_method}', 'update')->middleware('permission:payment-methods.update');
            Route::delete('/{payment_method}', 'destroy')->middleware('permission:payment-methods.delete');
        });

        // ---------------- Customers ----------------
        Route::controller(CustomerGroupController::class)->prefix('customer-groups')->group(function () {
            Route::patch('/{customer_group}/toggle-status', 'toggleStatus')->middleware('permission:customer-groups.update');
            Route::get('/', 'index')->middleware('permission:customer-groups.view');
            Route::post('/', 'store')->middleware('permission:customer-groups.create');
            Route::get('/{customer_group}', 'show')->middleware('permission:customer-groups.view');
            Route::match(['put', 'patch'], '/{customer_group}', 'update')->middleware('permission:customer-groups.update');
            Route::delete('/{customer_group}', 'destroy')->middleware('permission:customer-groups.delete');
        });

        Route::controller(CustomerController::class)->prefix('customers')->group(function () {
            // lookup FIRST, so "lookup" is not read as {customer}
            Route::get('/lookup', 'lookup')->middleware('permission:customers.view|sales.create');

            Route::get('/', 'index')->middleware('permission:customers.view');
            Route::post('/', 'store')->middleware('permission:customers.create');
            Route::get('/{customer}', 'show')->middleware('permission:customers.view');
            Route::match(['put', 'patch'], '/{customer}', 'update')->middleware('permission:customers.update');
            Route::delete('/{customer}', 'destroy')->middleware('permission:customers.delete');
        });

        Route::controller(DiscountController::class)->prefix('discounts')->group(function () {
            // validate FIRST, so "validate" is not read as {discount}
            Route::post('/validate', 'validateCoupon')->middleware('permission:sales.create|discounts.view');

            Route::get('/', 'index')->middleware('permission:discounts.view');
            Route::post('/', 'store')->middleware('permission:discounts.create');
            Route::get('/{discount}', 'show')->middleware('permission:discounts.view');
            Route::get('/code/{code}', [DiscountController::class, 'showByCode'])->middleware('permission:discounts.view');
            Route::match(['put', 'patch'], '/{discount}', 'update')->middleware('permission:discounts.update');
            Route::delete('/{discount}', 'destroy')->middleware('permission:discounts.delete');
        });

        // ---------------- Inventory ----------------
        Route::controller(StockController::class)->prefix('stocks')->group(function () {
            Route::get('/summary', 'summary')->middleware('permission:stocks.view');
            Route::get('/lookup/products', 'lookupProducts')->middleware('permission:stocks.create');
            Route::get('/lookup/products/{product}/variants', 'lookupVariants')->middleware('permission:stocks.create');
            Route::post('/opening', 'opening')->middleware('permission:stocks.create');
            Route::get('/', 'index')->middleware('permission:stocks.view');
            Route::get('/{stock}', 'show')->middleware('permission:stocks.view');
            Route::patch('/{stock}', 'update')->middleware('permission:stocks.update');
        });

        Route::get('/stock-movements', [StockMovementController::class, 'index'])
            ->middleware('permission:stock-movements.view');
        Route::get('stock-movements/summary', [StockMovementController::class, 'summary'])->middleware('permission:stock-movements.view');
        Route::get('stock-movements/{stockMovement}', [StockMovementController::class, 'show'])->middleware('permission:stock-movements.view');

        Route::controller(StockCheckController::class)->prefix('stock-checks')->group(function () {
            Route::get('/', 'index')->middleware('permission:stock-checks.view');
            Route::post('/', 'store')->middleware('permission:stock-checks.create');
            Route::get('/{stockCheck}', 'show')->middleware('permission:stock-checks.view');
            Route::match(['put', 'patch'], '/{stockCheck}', 'update')->middleware('permission:stock-checks.update');
            Route::delete('/{stockCheck}', 'destroy')->middleware('permission:stock-checks.delete');

            Route::post('/{stockCheck}/start', 'start')->middleware('permission:stock-checks.update');
            Route::put('/{stockCheck}/counts', 'saveCounts')->middleware('permission:stock-checks.update');
            Route::post('/{stockCheck}/complete', 'complete')->middleware('permission:stock-checks.approve');
            Route::post('/{stockCheck}/cancel', 'cancel')->middleware('permission:stock-checks.update');
        });

        Route::controller(StockAdjustmentController::class)->prefix('stock-adjustments')->group(function () {
            Route::get('/', 'index')->middleware('permission:stock-adjustments.view');
            Route::post('/', 'store')->middleware('permission:stock-adjustments.create');
            Route::get('/{stockAdjustment}', 'show')->middleware('permission:stock-adjustments.view');
            Route::match(['put', 'patch'], '/{stockAdjustment}', 'update')->middleware('permission:stock-adjustments.update');
            Route::delete('/{stockAdjustment}', 'destroy')->middleware('permission:stock-adjustments.delete');

            Route::post('/{stockAdjustment}/approve', 'approve')->middleware('permission:stock-adjustments.approve');
            Route::post('/{stockAdjustment}/cancel', 'cancel')->middleware('permission:stock-adjustments.update');
        });

        Route::controller(StockTransferController::class)->prefix('stock-transfers')->group(function () {
            Route::get('/', 'index')->middleware('permission:stock-transfers.view');
            Route::post('/', 'store')->middleware('permission:stock-transfers.create');
            Route::get('/{stockTransfer}', 'show')->middleware('permission:stock-transfers.view');
            Route::match(['put', 'patch'], '/{stockTransfer}', 'update')->middleware('permission:stock-transfers.update');
            Route::delete('/{stockTransfer}', 'destroy')->middleware('permission:stock-transfers.delete');

            Route::post('/{stockTransfer}/ship', 'ship')->middleware('permission:stock-transfers.update');
            Route::post('/{stockTransfer}/receive', 'receive')->middleware('permission:stock-transfers.receive');
            Route::post('/{stockTransfer}/cancel', 'cancel')->middleware('permission:stock-transfers.update');
        });

        // ---------------- Purchasing ----------------
        // Which locations a user may work in
        Route::get('users/{user}/locations', [UserLocationController::class, 'show'])->middleware('permission:users.view');
        Route::put('users/{user}/locations', [UserLocationController::class, 'update'])->middleware('permission:users.update');

        // ================= PURCHASING =================
        // Route::controller(PurchaseController::class)->prefix('purchases')->group(function () {
        //     Route::get('/summary', 'summary')->middleware('permission:purchase-orders.view');
        //     Route::get('/', 'index')->middleware('permission:purchase-orders.view');
        //     Route::post('/', 'store')->middleware('permission:purchase-orders.create');
        //     Route::get('/{purchase}', 'show')->middleware('permission:purchase-orders.view');
        //     Route::match(['put', 'patch'], '/{purchase}', 'update')->middleware('permission:purchase-orders.update');
        //     Route::delete('/{purchase}', 'destroy')->middleware('permission:purchase-orders.delete');
        //     Route::get('lookup/products', [PurchaseController::class, 'products']);
        //     Route::get('lookup/products/{product}/variants', [PurchaseController::class, 'productVariants']);
        //     Route::get('lookup/payment-methods', [PurchaseController::class, 'paymentMethods']);

        //     Route::post('/{purchase}/order', 'order')->middleware('permission:purchase-orders.update');
        //     Route::post('/{purchase}/receive', 'receive')->middleware('permission:purchase-orders.receive');
        //     Route::post('/{purchase}/payments', 'pay')->middleware('permission:purchase-orders.update');
        //     Route::post('/{purchase}/cancel', 'cancel')->middleware('permission:purchase-orders.update');
        // });

        Route::controller(PurchaseController::class)->prefix('purchases')->group(function () {
            Route::middleware('permission:purchase-orders.view')->group(function () {
                Route::get('/summary', 'summary');
                Route::get('/lookup/form', 'formData');
                Route::get('/lookup/products', 'products');
                Route::get('/lookup/products/{product}/variants', 'productVariants');
                Route::get('/lookup/payment-methods', 'paymentMethods');
                Route::get('/', 'index');
                Route::get('/{purchase}', 'show');
            });

            Route::post('/', 'store')->middleware('permission:purchase-orders.create');
            Route::match(['put', 'patch'], '/{purchase}', 'update')->middleware('permission:purchase-orders.update');
            Route::delete('/{purchase}', 'destroy')->middleware('permission:purchase-orders.delete');
            Route::post('/{purchase}/order', 'order')->middleware('permission:purchase-orders.update');
            Route::post('/{purchase}/receive', 'receive')->middleware('permission:purchase-orders.receive');
            Route::post('/{purchase}/payments', 'pay')->middleware('permission:purchase-orders.update');
            Route::post('/{purchase}/cancel', 'cancel')->middleware('permission:purchase-orders.update');
        });

        // ---------------- Cash registers & shifts ----------------
        Route::controller(CashRegisterController::class)->prefix('cash-registers')->group(function () {
            Route::patch('/{cashRegister}/toggle-status', 'toggleStatus')->middleware('permission:cash-registers.update');
            Route::get('/', 'index')->middleware('permission:cash-registers.view');
            Route::post('/', 'store')->middleware('permission:cash-registers.create');
            Route::get('/{cashRegister}', 'show')->middleware('permission:cash-registers.view');
            Route::match(['put', 'patch'], '/{cashRegister}', 'update')->middleware('permission:cash-registers.update');
            Route::delete('/{cashRegister}', 'destroy')->middleware('permission:cash-registers.delete');
        });

        Route::controller(CashShiftController::class)->prefix('shifts')->group(function () {
            Route::get('/current', 'current')->middleware('permission:shifts.view|sales.create');
            Route::get('/', 'index')->middleware('permission:shifts.view');
            Route::post('/open', 'open')->middleware('permission:shifts.create');
            Route::get('/{cashShift}', 'show')->middleware('permission:shifts.view');
            Route::post('/{cashShift}/close', 'close')->middleware('permission:shifts.update');
        });

        // ---------------- Sales ----------------
        Route::controller(SaleController::class)->prefix('sales')->group(function () {
            Route::get('/', 'index')->middleware('permission:sales.view');
            Route::post('/quote', 'quote')->middleware('permission:sales.create');
            Route::post('/', 'store')->middleware('permission:sales.create');
            Route::get('/{sale}', 'show')->middleware('permission:sales.view');
            Route::put('/{sale}/update', 'update')->middleware('permission:sales.create');
            Route::delete('/{sale}', 'destroy')->middleware('permission:sales.create');
            Route::post('/{sale}/checkout', 'checkout')->middleware('permission:sales.create');
            Route::post('/{sale}/void', 'void')->middleware('permission:sales.void');
        });
    });
});
