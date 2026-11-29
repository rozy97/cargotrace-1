<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarrierController;
use App\Http\Controllers\Api\ExceptionController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\ShipmentController;
use App\Http\Controllers\Api\TrackingController;
use Illuminate\Support\Facades\Route;

// Public Authentication Routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected Sanctum Routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Shipments & Tracking
    Route::get('/shipments', [ShipmentController::class, 'index']);
    Route::post('/shipments', [ShipmentController::class, 'store'])->middleware('role:admin,operator');
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show']);
    Route::match(['put', 'patch'], '/shipments/{shipment}', [ShipmentController::class, 'update'])->middleware('role:admin,operator');
    Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy'])->middleware('role:admin,operator');
    Route::post('/shipments/{shipment}/override-status', [ShipmentController::class, 'overrideStatus'])->middleware('role:admin');

    Route::get('/shipments/{shipment}/tracking', [TrackingController::class, 'index']);
    Route::post('/shipments/{shipment}/tracking', [TrackingController::class, 'store'])->middleware('role:admin,operator');

    // Exceptions
    Route::get('/shipments/{shipment}/exceptions', [ExceptionController::class, 'index']);
    Route::post('/shipments/{shipment}/exceptions', [ExceptionController::class, 'store'])->middleware('role:admin,operator');
    Route::patch('/exceptions/{exception}', [ExceptionController::class, 'update'])->middleware('role:admin,operator');

    // Carriers & Locations
    Route::get('/carriers', [CarrierController::class, 'index']);
    Route::post('/carriers', [CarrierController::class, 'store'])->middleware('role:admin');

    Route::get('/locations', [LocationController::class, 'index']);
    Route::post('/locations', [LocationController::class, 'store'])->middleware('role:admin');

    // Notifications
    Route::get('/notifications', function (\Illuminate\Http\Request $request) {
        $items = $request->user()->appNotifications()->with('shipment:id,shipment_number')->latest()->paginate(20);
        return response()->json([
            'success' => true,
            'message' => 'Notifications retrieved successfully.',
            'data' => $items->items(),
            'meta' => [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
            ],
        ]);
    });
    Route::patch('/notifications/{notification}/read', function (\Illuminate\Http\Request $request, \App\Models\Notification $notification) {
        if ($notification->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden.', 'data' => null], 403);
        }
        $notification->update(['read_at' => now()]);
        return response()->json(['success' => true, 'message' => 'Notification marked as read.', 'data' => $notification]);
    });
});
