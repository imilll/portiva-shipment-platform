<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Policies\AuditLogPolicy;
use App\Policies\CarrierPolicy;
use App\Policies\LocationPolicy;
use App\Policies\ShipmentExceptionPolicy;
use App\Policies\ShipmentPolicy;
use App\Policies\UserPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useTailwind();

        Gate::policy(Shipment::class, ShipmentPolicy::class);
        Gate::policy(Carrier::class, CarrierPolicy::class);
        Gate::policy(Location::class, LocationPolicy::class);
        Gate::policy(ShipmentException::class, ShipmentExceptionPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
    }
}
