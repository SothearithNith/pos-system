<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BranchesController;
use App\Http\Controllers\Api\V1\BrandController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\ClientController;
use App\Http\Controllers\Api\V1\ColorController;
use App\Http\Controllers\Api\V1\PaymentMethodController;
use App\Http\Controllers\Api\V1\ProdcutController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\SizeController;
use App\Http\Controllers\Api\V1\StockLocationController;
use App\Http\Controllers\Api\V1\UserController;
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
        Route::apiResource('/users', UserController::class);

        Route::apiResource('/roles', RoleController::class);
        Route::get('permissions', [RoleController::class, 'permissions'])
            ->middleware('permission:roles.view|roles.create|roles.update');
        // roles for the user form dropdown (must be before roles/{role})
        Route::get('roles/options', [RoleController::class, 'options'])
            ->middleware('permission:users.create|users.update|roles.view');
        Route::patch('roles/{role}/toggle-status', [RoleController::class, 'toggleStatus'])
            ->middleware('permission:roles.update');

        Route::apiResource('/colors', ColorController::class);
        Route::patch('/colors/{color}/toggle-status', [ColorController::class, 'toggleStatus']);

        Route::apiResource('/sizes', SizeController::class);
        Route::patch('/sizes/{size}/toggle-status', [SizeController::class, 'toggleStatus']);

        Route::apiResource('/clients', ClientController::class);
        Route::patch('/clients/{client}/toggle-status',   [ClientController::class, 'toggleStatus']);

        Route::apiResource('/branches', BranchesController::class);
        Route::patch('/branches/{branch}/toggle-status', [BranchesController::class, 'toggleStatus']);
        Route::get('branches/location-options', [BranchesController::class, 'locationOptions']);

        Route::apiResource('/brands', BrandController::class);
        Route::patch('/brands/{branch}/toggle-status', [BrandController::class, 'toggleStatus']);

        Route::apiResource('/payment-method', PaymentMethodController::class);
        Route::patch('payment-method/{payment_method}/toggle-status', [PaymentMethodController::class, 'toggleStatus']);

        Route::apiResource('/categories', CategoryController::class);
        Route::patch('categories/{category}/toggle-status',   [CategoryController::class, 'toggleStatus']);

        Route::apiResource('/products', ProdcutController::class);
        Route::patch('products/{product}/toggle-status',   [ProdcutController::class, 'toggleStatus']);

        // Stock
        Route::patch('stock-locations/{stock_location}/toggle-status', [StockLocationController::class, 'toggleStatus']);
        Route::apiResource('stock-locations', StockLocationController::class);

        // ---- protect each route with its permission ----
        // Route::get('/products', [ProductController::class, 'index'])->middleware('permission:products.view');
        // Route::post('/sales', [SaleController::class, 'store'])->middleware('permission:sales.create');
    });
});
