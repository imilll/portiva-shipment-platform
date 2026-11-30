<?php

use App\Http\Controllers\Web\AdminUserController;
use App\Http\Controllers\Web\AuditLogController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CarrierController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DelaySettingController;
use App\Http\Controllers\Web\ExceptionController;
use App\Http\Controllers\Web\GlobalIntelligenceController;
use App\Http\Controllers\Web\LocationController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\PublicTrackingController;
use App\Http\Controllers\Web\ShipmentController;
use Illuminate\Support\Facades\Route;

// Public Tracking Landing Page
Route::get('/', [PublicTrackingController::class, 'index'])->name('home');
Route::get('/track', [PublicTrackingController::class, 'index'])->name('public.track');

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

// Authenticated Portal Routes
Route::middleware(['auth', 'role:admin,operator,customer'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Global Intelligence Primary Pages (Currency, Global News, Global Weather)
    Route::get('/currency', [GlobalIntelligenceController::class, 'currencyPage'])->name('currency.index');
    Route::get('/news', [GlobalIntelligenceController::class, 'newsPage'])->name('news.index');
    Route::get('/weather', [GlobalIntelligenceController::class, 'weatherPage'])->name('weather.index');

    // Global Intelligence Legacy Hub Redirect & Internal JSON Data Endpoints
    Route::prefix('intelligence')->name('intelligence.')->group(function () {
        Route::get('/', [GlobalIntelligenceController::class, 'index'])->name('index');
        Route::get('/currency', [GlobalIntelligenceController::class, 'currencyRates'])->name('currency');
        Route::get('/currency/convert', [GlobalIntelligenceController::class, 'convertCurrency'])->name('currency.convert');
        Route::get('/news', [GlobalIntelligenceController::class, 'news'])->name('news');
        Route::get('/weather/locations', [GlobalIntelligenceController::class, 'searchWeatherLocations'])->name('weather.locations');
        Route::get('/weather', [GlobalIntelligenceController::class, 'weather'])->name('weather');
    });

    // Notifications (all authenticated users, scoped to self)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    // Shipments — viewing allowed for all roles (Customer scoped by policy & query)
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');

    // Staff-only Shipment mutations (must precede /shipments/{shipment} wildcard)
    Route::middleware('role:admin,operator')->group(function () {
        Route::get('/shipments/create', [ShipmentController::class, 'create'])->name('shipments.create');
        Route::post('/shipments', [ShipmentController::class, 'store'])->name('shipments.store');
        Route::get('/shipments/{shipment}/edit', [ShipmentController::class, 'edit'])->name('shipments.edit');
        Route::put('/shipments/{shipment}', [ShipmentController::class, 'update'])->name('shipments.update');
        Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy'])->name('shipments.destroy');
        Route::post('/shipments/{shipment}/transition', [ShipmentController::class, 'transitionStatus'])->name('shipments.transition');
        Route::post('/shipments/{shipment}/tracking', [ShipmentController::class, 'storeTrackingEvent'])->name('shipments.tracking.store');
        Route::post('/shipments/{shipment}/exceptions', [ShipmentController::class, 'storeException'])->name('shipments.exceptions.store');
    });

    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])->name('shipments.show');

    // Exceptions (Customers view own; Admin/Operator manage all)
    Route::get('/exceptions', [ExceptionController::class, 'index'])->name('exceptions.index');
    Route::patch('/exceptions/{shipmentException}', [ExceptionController::class, 'update'])
        ->middleware('role:admin,operator')
        ->name('exceptions.update');

    // Carriers & Locations (Operators can view; Admins can manage)
    Route::middleware('role:admin,operator')->group(function () {
        Route::get('/carriers', [CarrierController::class, 'index'])->name('carriers.index');
        Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');
    });

    // Administrator-Only Management Routes
    Route::middleware('role:admin')->group(function () {
        Route::post('/carriers', [CarrierController::class, 'store'])->name('carriers.store');
        Route::put('/carriers/{carrier}', [CarrierController::class, 'update'])->name('carriers.update');
        Route::delete('/carriers/{carrier}', [CarrierController::class, 'destroy'])->name('carriers.destroy');

        Route::post('/locations/geocode', [LocationController::class, 'geocode'])->name('locations.geocode');
        Route::post('/locations', [LocationController::class, 'store'])->name('locations.store');
        Route::put('/locations/{location}', [LocationController::class, 'update'])->name('locations.update');
        Route::delete('/locations/{location}', [LocationController::class, 'destroy'])->name('locations.destroy');

        Route::get('/admin/users', [AdminUserController::class, 'index'])->name('admin.users.index');
        Route::post('/admin/users', [AdminUserController::class, 'store'])->name('admin.users.store');
        Route::put('/admin/users/{user}', [AdminUserController::class, 'update'])->name('admin.users.update');

        Route::get('/admin/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit-logs');

        Route::get('/admin/settings', [DelaySettingController::class, 'edit'])->name('admin.settings.edit');
        Route::put('/admin/settings', [DelaySettingController::class, 'update'])->name('admin.settings.update');
    });
});
