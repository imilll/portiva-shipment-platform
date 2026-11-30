<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarrierController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExceptionController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\ShipmentController;
use App\Http\Controllers\Api\TrackingController;
use App\Http\Controllers\Web\GlobalIntelligenceController;
use Illuminate\Support\Facades\Route;

// Public API Auth Endpoints
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected Sanctum API Endpoints
Route::middleware(['auth:sanctum', 'role:admin,operator,customer'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::get('/dashboard/summary', [DashboardController::class, 'summary']);

    // Global Intelligence Center API Endpoints
    Route::prefix('intelligence')->group(function () {
        Route::get('/currency', [GlobalIntelligenceController::class, 'currencyRates']);
        Route::get('/currency/convert', [GlobalIntelligenceController::class, 'convertCurrency']);
        Route::get('/news', [GlobalIntelligenceController::class, 'news']);
        Route::get('/weather/locations', [GlobalIntelligenceController::class, 'searchWeatherLocations']);
        Route::get('/weather', [GlobalIntelligenceController::class, 'weather']);
    });

    // Shipments (Customer scoped via policy & query)
    Route::get('/shipments', [ShipmentController::class, 'index']);
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show']);
    Route::get('/shipments/{shipment}/tracking', [TrackingController::class, 'index']);
    Route::get('/shipments/{shipment}/exceptions', [ExceptionController::class, 'index']);

    // Operator & Admin Shipment / Tracking / Exception Operations
    Route::middleware('role:admin,operator')->group(function () {
        Route::post('/shipments', [ShipmentController::class, 'store']);
        Route::match(['put', 'patch'], '/shipments/{shipment}', [ShipmentController::class, 'update']);
        Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy']);
        Route::post('/shipments/{shipment}/transition', [ShipmentController::class, 'transition']);
        Route::post('/shipments/{shipment}/tracking', [TrackingController::class, 'store']);
        Route::post('/shipments/{shipment}/exceptions', [ExceptionController::class, 'store']);
        Route::patch('/exceptions/{shipmentException}', [ExceptionController::class, 'update']);

        Route::get('/carriers', [CarrierController::class, 'index']);
        Route::post('/carriers', [CarrierController::class, 'store'])->middleware('role:admin');

        Route::get('/locations', [LocationController::class, 'index']);
        Route::post('/locations', [LocationController::class, 'store'])->middleware('role:admin');
    });
});
