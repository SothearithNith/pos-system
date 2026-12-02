<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BranchesController;
use App\Http\Controllers\Api\V1\BrandController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\ClientController;
use App\Http\Controllers\Api\V1\ColorController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\CustomerGroupController;
use App\Http\Controllers\Api\V1\DiscountController;
use App\Http\Controllers\Api\V1\PaymentMethodController;
use App\Http\Controllers\Api\V1\ProdcutController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\SizeController;
use App\Http\Controllers\Api\V1\StockLocationController;
use App\Http\Controllers\Api\V1\SupplierController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\VariantController;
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

        // ---------------- Platform / shared lists (unchanged) ----------------
        Route::patch('/colors/{color}/toggle-status', [ColorController::class, 'toggleStatus']);
        Route::apiResource('/colors', ColorController::class);

        Route::patch('/sizes/{size}/toggle-status', [SizeController::class, 'toggleStatus']);
        Route::apiResource('/sizes', SizeController::class);

        Route::patch('/clients/{client}/toggle-status', [ClientController::class, 'toggleStatus']);
        Route::apiResource('/clients', ClientController::class);

        // ---------------- Catalog (unchanged, brand parameter fixed) ----------------
        Route::patch('/brands/{brand}/toggle-status', [BrandController::class, 'toggleStatus']);
        Route::apiResource('/brands', BrandController::class);

        Route::patch('/categories/{category}/toggle-status', [CategoryController::class, 'toggleStatus']);
        Route::apiResource('/categories', CategoryController::class);

        Route::patch('/products/{product}/toggle-status', [ProdcutController::class, 'toggleStatus']);
        Route::apiResource('/products', ProdcutController::class);

        Route::apiResource('/variants', VariantController::class);
        Route::patch('/variants/{variant}/toggle-status', [VariantController::class, 'toggleStatus']);

        Route::patch('/payment-method/{payment_method}/toggle-status', [PaymentMethodController::class, 'toggleStatus']);
        Route::apiResource('/payment-method', PaymentMethodController::class);

        Route::apiResource('/customer-groups', CustomerGroupController::class);
        Route::patch('/customer-groups/{customer_group}/toggle-status', [CustomerGroupController::class, 'toggleStatus']);

        Route::get('customers/lookup', [CustomerController::class, 'lookup']);
        Route::apiResource('/customers', CustomerController::class);

        Route::post('discounts/validate', [DiscountController::class, 'validateCoupon']);
        Route::apiResource('discounts', DiscountController::class);
    });
});
