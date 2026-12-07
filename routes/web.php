
<?php

use App\Livewire\Admin\Customer\CustomerList;
use App\Livewire\Admin\Customer\DiscoutList;
use App\Livewire\Admin\Customer\GroupCustomerList;
use App\Livewire\Auth;
use Illuminate\Support\Facades\Auth as AuthFacade;
use Illuminate\Support\Facades\Route;

use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Setting\Branch\BranchList;
use App\Livewire\Admin\Setting\Clients\ClientList;
use App\Livewire\Admin\Setting\PaymentMethod\PayMethodList;
use App\Livewire\Admin\Setting\Roles\RoleList;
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

        // Dashboard
        Route::get('/dashboard', Dashboard::class)
            ->middleware('permission:dashboard.view')
            ->name('dashboard');

        Route::get('/discounts', DiscoutList::class)->name('discounts');
        Route::get('/customer-groups', GroupCustomerList::class)->name('customer-groups');
        Route::get('/customers', CustomerList::class)->name('customers');
        // Settings
        Route::prefix('settings')
            ->name('settings.')
            ->group(function () {

                Route::get('/clients', ClientList::class)
                    ->middleware('permission:clients.view')
                    ->name('clients');

                Route::get('/branches', BranchList::class)
                    ->middleware('permission:branches.view')
                    ->name('branches');

                Route::get('/stock-locations', \App\Livewire\Admin\Setting\StockLocation\StockLocationList::class)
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

                // Route::get('/system-configuration', SystemConfigurationList::class)
                //     ->middleware('permission:system-configuration.view')
                //     ->name('system-configuration');
            });
        // Logout
        Route::post('/logout', function () {
            AuthFacade::guard('web')->logout();

            request()->session()->invalidate();
            request()->session()->regenerateToken();

            return redirect()->route('login');
        })->name('logout');
    });
