<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CarrierController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\ExceptionController;
use App\Http\Controllers\Web\LocationController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\SettingController;
use App\Http\Controllers\Web\ShipmentController;
use App\Http\Controllers\Web\TrackingController;
use Illuminate\Support\Facades\Route;

// Lightweight probe for Render health checks and keep-alive pings
Route::get('/health', fn () => response()->json(['status' => 'ok']));

// Public Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Authenticated Control Tower Routes
Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/map-data', [DashboardController::class, 'mapData'])->name('dashboard.map-data');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    // Shipments (Customer sees own; Operator/Admin see all & manage)
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('/shipments/export', [ShipmentController::class, 'export'])->name('shipments.export');
    Route::get('/shipments/create', [ShipmentController::class, 'create'])
        ->middleware('role:admin,operator')
        ->name('shipments.create');
    Route::post('/shipments', [ShipmentController::class, 'store'])
        ->middleware('role:admin,operator')
        ->name('shipments.store');
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])->name('shipments.show');

    // Dedicated Operations Views (Tracking, Exceptions, Carriers Directory, Reports)
    Route::get('/tracking', [TrackingController::class, 'index'])->name('tracking.index');
    Route::get('/exceptions', [ExceptionController::class, 'index'])->name('exceptions.index');
    Route::get('/carriers', [CarrierController::class, 'index'])->name('carriers.index');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export-exceptions', [ReportController::class, 'exportExceptions'])->name('reports.export-exceptions');
    Route::get('/shipments/{shipment}/edit', [ShipmentController::class, 'edit'])
        ->middleware('role:admin,operator')
        ->name('shipments.edit');
    Route::put('/shipments/{shipment}', [ShipmentController::class, 'update'])
        ->middleware('role:admin,operator')
        ->name('shipments.update');
    Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy'])
        ->middleware('role:admin,operator')
        ->name('shipments.destroy');

    // Tracking & Exceptions
    Route::post('/shipments/{shipment}/tracking', [ShipmentController::class, 'storeTracking'])
        ->middleware('role:admin,operator')
        ->name('shipments.tracking.store');
    Route::post('/shipments/{shipment}/exceptions', [ShipmentController::class, 'storeException'])
        ->middleware('role:admin,operator')
        ->name('shipments.exceptions.store');
    Route::patch('/exceptions/{exception}', [ShipmentController::class, 'updateException'])
        ->middleware('role:admin,operator')
        ->name('exceptions.update');

    // Admin Special Override
    Route::post('/shipments/{shipment}/override-status', [ShipmentController::class, 'overrideStatus'])
        ->middleware('role:admin')
        ->name('shipments.override-status');

    // Admin Master Data & Configuration
    Route::middleware('role:admin')->group(function () {
        Route::post('/carriers', [CarrierController::class, 'store'])->name('carriers.store');
        Route::patch('/carriers/{carrier}/toggle', [CarrierController::class, 'toggleActive'])->name('carriers.toggle');

        Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');
        Route::post('/locations', [LocationController::class, 'store'])->name('locations.store');
        Route::get('/locations/geocode', [LocationController::class, 'geocode'])->name('locations.geocode');

        Route::get('/admin/settings', [SettingController::class, 'index'])->name('admin.settings');
        Route::put('/admin/settings', [SettingController::class, 'update'])->name('admin.settings.update');
        Route::get('/admin/audit-logs', [SettingController::class, 'auditLogs'])->name('admin.audit-logs');
        Route::get('/admin/users', [SettingController::class, 'users'])->name('admin.users');
        Route::post('/admin/users', [SettingController::class, 'storeUser'])->name('admin.users.store');
        Route::patch('/admin/users/{user}/role', [SettingController::class, 'updateUserRole'])->name('admin.users.role');
    });
});
