<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function getDashboardData(User $user): array
    {
        if ($user->isAdmin()) {
            return $this->adminDashboard();
        }

        if ($user->isOperator()) {
            return $this->operatorDashboard();
        }

        return $this->customerDashboard($user);
    }

    protected function adminDashboard(): array
    {
        $totalShipments = Shipment::count();
        $inTransit = Shipment::where('status', Shipment::STATUS_IN_TRANSIT)->count();
        $delivered = Shipment::where('status', Shipment::STATUS_DELIVERED)->count();
        $delayed = Shipment::where('is_delayed', true)->count();
        $openExceptions = ShipmentException::whereHas('shipment')
            ->where('status', '!=', ShipmentException::STATUS_RESOLVED)
            ->count();
        $totalCustomers = User::where('role', User::ROLE_CUSTOMER)->count();
        $totalCarriers = Carrier::count();

        $shipmentsWithException = Shipment::whereHas('exceptions')->count();
        $delayRate = $totalShipments > 0 ? round(($delayed / $totalShipments) * 100, 1) : 0.0;
        $exceptionRate = $totalShipments > 0 ? round(($shipmentsWithException / $totalShipments) * 100, 1) : 0.0;

        $statusDistribution = $this->statusDistribution(Shipment::query());
        $carrierDistribution = $this->carrierDistribution(Shipment::query());
        $exceptionByType = ShipmentException::query()
            ->whereHas('shipment')
            ->select('exception_type', DB::raw('count(*) as total'))
            ->groupBy('exception_type')
            ->pluck('total', 'exception_type')
            ->toArray();

        $recentActivities = AuditLog::with('user')
            ->latest()
            ->limit(10)
            ->get();

        $recentShipments = Shipment::with(['customer', 'carrier', 'originLocation', 'destinationLocation'])
            ->latest()
            ->limit(6)
            ->get();

        return [
            'role' => 'admin',
            'metrics' => [
                'total_shipments' => $totalShipments,
                'in_transit' => $inTransit,
                'delivered' => $delivered,
                'delayed' => $delayed,
                'open_exceptions' => $openExceptions,
                'total_customers' => $totalCustomers,
                'total_carriers' => $totalCarriers,
                'delay_rate' => $delayRate,
                'exception_rate' => $exceptionRate,
            ],
            'charts' => [
                'status_distribution' => $statusDistribution,
                'carrier_distribution' => $carrierDistribution,
                'exception_by_type' => $exceptionByType,
            ],
            'recent_activities' => $recentActivities,
            'recent_shipments' => $recentShipments,
        ];
    }

    protected function operatorDashboard(): array
    {
        $totalShipments = Shipment::count();
        $activeOperational = Shipment::where('status', '!=', Shipment::STATUS_DELIVERED)->count();
        $inTransit = Shipment::where('status', Shipment::STATUS_IN_TRANSIT)->count();
        $delivered = Shipment::where('status', Shipment::STATUS_DELIVERED)->count();
        $delayed = Shipment::where('is_delayed', true)->count();
        $openExceptions = ShipmentException::whereHas('shipment')
            ->where('status', '!=', ShipmentException::STATUS_RESOLVED)
            ->count();

        $attentionShipments = Shipment::with(['customer', 'carrier', 'originLocation', 'destinationLocation'])
            ->where(function ($q) {
                $q->where('is_delayed', true)
                    ->orWhereHas('exceptions', fn ($eq) => $eq->where('status', '!=', ShipmentException::STATUS_RESOLVED));
            })
            ->where('status', '!=', Shipment::STATUS_DELIVERED)
            ->orderByDesc('delay_minutes')
            ->limit(8)
            ->get();

        $recentTracking = TrackingEvent::with(['shipment', 'creator', 'location'])
            ->whereHas('shipment')
            ->latest('event_timestamp')
            ->limit(8)
            ->get();

        return [
            'role' => 'operator',
            'metrics' => [
                'total_shipments' => $totalShipments,
                'active_operational' => $activeOperational,
                'in_transit' => $inTransit,
                'delivered' => $delivered,
                'delayed' => $delayed,
                'open_exceptions' => $openExceptions,
            ],
            'charts' => [
                'status_distribution' => $this->statusDistribution(Shipment::query()),
                'carrier_distribution' => $this->carrierDistribution(Shipment::query()),
            ],
            'attention_shipments' => $attentionShipments,
            'recent_tracking' => $recentTracking,
        ];
    }

    protected function customerDashboard(User $customer): array
    {
        $base = Shipment::where('customer_id', $customer->id);

        $totalShipments = (clone $base)->count();
        $inTransit = (clone $base)->where('status', Shipment::STATUS_IN_TRANSIT)->count();
        $delivered = (clone $base)->where('status', Shipment::STATUS_DELIVERED)->count();
        $delayed = (clone $base)->where('is_delayed', true)->count();
        $openExceptions = ShipmentException::whereHas('shipment', fn ($q) => $q->where('customer_id', $customer->id))
            ->where('status', '!=', ShipmentException::STATUS_RESOLVED)
            ->count();

        $recentShipments = (clone $base)
            ->with(['carrier', 'originLocation', 'destinationLocation', 'currentLocation'])
            ->latest()
            ->limit(6)
            ->get();

        $recentUpdates = TrackingEvent::with(['shipment', 'location'])
            ->whereHas('shipment', fn ($q) => $q->where('customer_id', $customer->id))
            ->latest('event_timestamp')
            ->limit(8)
            ->get();

        return [
            'role' => 'customer',
            'metrics' => [
                'total_shipments' => $totalShipments,
                'in_transit' => $inTransit,
                'delivered' => $delivered,
                'delayed' => $delayed,
                'open_exceptions' => $openExceptions,
            ],
            'charts' => [
                'status_distribution' => $this->statusDistribution(Shipment::where('customer_id', $customer->id)),
                'carrier_distribution' => $this->carrierDistribution(Shipment::where('customer_id', $customer->id)),
            ],
            'recent_shipments' => $recentShipments,
            'recent_updates' => $recentUpdates,
        ];
    }

    protected function statusDistribution($query): array
    {
        $counts = $query->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $ordered = [];
        foreach (Shipment::STATUSES as $status) {
            $ordered[$status] = (int) ($counts[$status] ?? 0);
        }

        return $ordered;
    }

    protected function carrierDistribution($query): array
    {
        return $query->join('carriers', 'shipments.carrier_id', '=', 'carriers.id')
            ->select('carriers.name', DB::raw('count(shipments.id) as total'))
            ->groupBy('carriers.id', 'carriers.name')
            ->orderByDesc('total')
            ->pluck('total', 'carriers.name')
            ->toArray();
    }
}
