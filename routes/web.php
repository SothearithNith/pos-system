<?php


use App\Livewire\Auth;
use Illuminate\Support\Facades\Auth as AuthFacade;
use Illuminate\Support\Facades\Route;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Setting\Clients\ClientList;

Route::get('/locale/{locale}', function (string $locale) {
    abort_unless(in_array($locale, \App\Http\Middleware\SetLocale::SUPPORTED, true), 404);
    session(['locale' => $locale]);
    return back();
})->name('locale.switch');
Route::redirect('/', '/dashboard');

// Guests only (logged-in users are sent to /dashboard)
Route::get('/login', Auth::class)->middleware('guest')->name('login');

// Logged-in users only
Route::middleware('auth')->prefix('admin')->group(function () {

    Route::get('/dashboard', Dashboard::class)
        ->middleware('permission:dashboard.view')
        ->name('admin.dashboard');

    Route::get('/clients', ClientList::class)
        ->middleware('permission:clients.view')
        ->name('admin.clients');

    Route::post('/logout', function () {
        AuthFacade::guard('web')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});
