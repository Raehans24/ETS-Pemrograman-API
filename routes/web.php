<?php

use App\Http\Controllers\WebDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebDashboardController::class, 'portal'])->name('portal');

Route::get('/login', [WebDashboardController::class, 'showLogin'])->name('login');
Route::post('/login', [WebDashboardController::class, 'login'])->name('login.submit');
Route::post('/logout', [WebDashboardController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::prefix('kasir')->group(function () {
        Route::get('/dashboard', [WebDashboardController::class, 'kasirDashboard'])->name('kasir.dashboard');
        Route::post('/credentials', [WebDashboardController::class, 'generateWebCredentials'])->name('kasir.credentials');
        Route::post('/sales', [WebDashboardController::class, 'storeSaleWeb'])->name('kasir.sales.store');
    });

    Route::prefix('admin')->group(function () {
        Route::get('/dashboard', [WebDashboardController::class, 'adminDashboard'])->name('admin.dashboard');
        Route::put('/sales/{id}', [WebDashboardController::class, 'updateSaleWeb'])->name('admin.sales.update');
        Route::delete('/sales/{id}', [WebDashboardController::class, 'destroySaleWeb'])->name('admin.sales.destroy');
        Route::post('/users', [WebDashboardController::class, 'storeKasirWeb'])->name('admin.users.store');
        Route::patch('/users/{id}/toggle', [WebDashboardController::class, 'toggleKasirWeb'])->name('admin.users.toggle');
        Route::patch('/credentials/{id}/revoke', [WebDashboardController::class, 'revokeCredentialWeb'])->name('admin.credentials.revoke');
    });
});
