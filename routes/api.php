<?php

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AdminVoltTestController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SupermarketSaleController;
use App\Http\Controllers\TelemetryController;
use Illuminate\Support\Facades\Route;

Route::name('api.')->middleware(['otel'])->group(function () {
    Route::prefix('sales')->group(function () {
        // Basic Auth (kasir / admin) untuk login & generate JWT Bearer Token
        Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');
        
        // Logout Bearer Token (kasir hanya miliknya, admin bebas)
        Route::post('/auth/logout', [AuthController::class, 'logout'])
            ->middleware(['jwt.auth', 'role:kasir,admin', 'activity.log'])
            ->name('auth.logout');

        // Guest generate API Key sendiri (rate limited)
        Route::post('/auth/guest-key', [AuthController::class, 'generateGuestApiKey'])
            ->middleware('throttle:10,1')
            ->name('auth.guest_key');

        // Endpoint GET (Role Guest via API Key + Rate Limit & Expiry)
        Route::middleware(['api.key', 'role:guest'])->group(function () {
            Route::get('/', [SupermarketSaleController::class, 'index'])->name('sales.index');
            Route::get('/{id}', [SupermarketSaleController::class, 'show'])->whereNumber('id')->name('sales.show');
        });

        // Endpoint Kasir & Admin (JWT Auth + Activity Log)
        Route::middleware(['jwt.auth', 'role:kasir,admin', 'activity.log'])->group(function () {
            Route::post('/search', [SupermarketSaleController::class, 'search'])->name('sales.search');
            Route::post('/store', [SupermarketSaleController::class, 'store'])->name('sales.store');
            Route::post('/statistics', [SupermarketSaleController::class, 'statistics'])->name('sales.statistics');
        });

        // Endpoint Manipulasi Data Khusus Admin (JWT Auth + Activity Log)
        Route::middleware(['jwt.auth', 'role:admin', 'activity.log'])->group(function () {
            Route::put('/{id}', [SupermarketSaleController::class, 'update'])->whereNumber('id')->name('sales.update');
            Route::patch('/{id}', [SupermarketSaleController::class, 'update'])->whereNumber('id')->name('sales.patch');
            Route::delete('/{id}', [SupermarketSaleController::class, 'destroy'])->whereNumber('id')->name('sales.destroy');
        });
    });

    // Endpoint Manajemen User Kasir, Kredensial, & Audit Log Khusus Admin
    Route::prefix('admin')->middleware(['jwt.auth', 'role:admin', 'activity.log'])->group(function () {

        // Endpoint manajemen user
        Route::get('/users', [AdminUserController::class, 'index'])->name('admin.users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('admin.users.store');
        Route::patch('/users/{id}/status', [AdminUserController::class, 'toggleStatus'])->whereNumber('id')->name('admin.users.status');

        // Endpoint logs
        Route::get('/logs', [AdminUserController::class, 'logs'])->name('admin.logs.index');

        // Endpoint credentials
        Route::get('/credentials', [AdminUserController::class, 'credentials'])->name('admin.credentials.index');
        Route::patch('/credentials/{id}/revoke', [AdminUserController::class, 'revokeCredential'])->whereNumber('id')->name('admin.credentials.revoke');

        // Endpoint OpenTelemmetry
        Route::get('/telemetry/summary', [TelemetryController::class, 'summary'])->name('admin.telemetry.summary');
        Route::get('/telemetry/traces', [TelemetryController::class, 'traces'])->name('admin.telemetry.traces');
        Route::delete('/telemetry/clear', [TelemetryController::class, 'clear'])->name('admin.telemetry.clear');

        // Endpoint VoltTest (Admin Only)
        Route::get('/volttest/scenarios', [AdminVoltTestController::class, 'apiScenarios'])->name('admin.volttest.scenarios');
        Route::get('/volttest/reports', [AdminVoltTestController::class, 'apiReports'])->name('admin.volttest.reports');
        Route::post('/volttest/run', [AdminVoltTestController::class, 'runScenario'])->name('admin.volttest.run');
        Route::post('/volttest/run-url', [AdminVoltTestController::class, 'runQuickUrl'])->name('admin.volttest.run_url');
    });
});
