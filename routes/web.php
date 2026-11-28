<?php

use App\Http\Controllers\AdminVoltTestController;
use App\Http\Controllers\WebDashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware('otel')->group(function () {
    Route::get('/', [WebDashboardController::class, 'portal'])->name('portal');
    Route::post('/guest/api-key', [WebDashboardController::class, 'generateGuestApiKeyWeb'])
        ->middleware('throttle:10,1')
        ->name('guest.api_key');

    Route::get('/login', [WebDashboardController::class, 'showLogin'])->name('login');
    Route::post('/login', [WebDashboardController::class, 'login'])->name('login.submit');
    Route::post('/logout', [WebDashboardController::class, 'logout'])->middleware('auth')->name('logout');

    // Dashboard kasir & admin
    Route::middleware(['auth', 'role:kasir,admin'])->prefix('kasir')->group(function () {
        Route::get('/dashboard', [WebDashboardController::class, 'kasirDashboard'])->name('kasir.dashboard');
        Route::post('/credentials', [WebDashboardController::class, 'generateWebCredentials'])->name('kasir.credentials');
        Route::post('/sales', [WebDashboardController::class, 'storeSaleWeb'])->name('kasir.sales.store');
    });

    // Dashboard admin
    Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
        Route::get('/dashboard', [WebDashboardController::class, 'adminDashboard'])->name('admin.dashboard');
        Route::put('/sales/{id}', [WebDashboardController::class, 'updateSaleWeb'])->name('admin.sales.update');
        Route::delete('/sales/{id}', [WebDashboardController::class, 'destroySaleWeb'])->name('admin.sales.destroy');
        Route::post('/users', [WebDashboardController::class, 'storeKasirWeb'])->name('admin.users.store');
        Route::patch('/users/{id}/toggle', [WebDashboardController::class, 'toggleKasirWeb'])->name('admin.users.toggle');
        Route::patch('/credentials/{id}/revoke', [WebDashboardController::class, 'revokeCredentialWeb'])->name('admin.credentials.revoke');

        // VoltTest Load Testing (Admin Only)
        Route::post('/volttest/run', [AdminVoltTestController::class, 'runScenario'])->name('admin.volttest.run');
        Route::post('/volttest/run-url', [AdminVoltTestController::class, 'runQuickUrl'])->name('admin.volttest.run_url');
        Route::post('/volttest/generate', [AdminVoltTestController::class, 'generateFromRoutes'])->name('admin.volttest.generate');
        Route::get('/volttest/reports/{filename}', [AdminVoltTestController::class, 'downloadReport'])->name('admin.volttest.download');
        Route::delete('/volttest/reports/{filename}', [AdminVoltTestController::class, 'destroyReport'])->name('admin.volttest.destroy');
    });
});

// Dikecualikan dari `otel` agar aksi reset benar-benar mengosongkan tabel telemetry_logs
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::delete('/telemetry/clear', [WebDashboardController::class, 'clearTelemetryWeb'])->name('admin.telemetry.clear');
});
