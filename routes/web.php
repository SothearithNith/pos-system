<?php


use App\Livewire\Auth;
use Illuminate\Support\Facades\Auth as AuthFacade;
use Illuminate\Support\Facades\Route;
use App\Livewire\Admin\Dashboard;

Route::redirect('/', '/dashboard');

// Guests only (logged-in users are sent to /dashboard)
Route::get('/login', Auth::class)->middleware('guest')->name('login');

// Logged-in users only
Route::middleware('auth')->group(function () {
    Route::get('/dashboard',  Dashboard::class)
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    Route::post('/logout', function () {
        AuthFacade::guard('web')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});
