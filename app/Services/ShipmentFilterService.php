<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ShipmentFilterService
{
    public const SORTABLE_COLUMNS = [
        'created_at',
        'shipment_number',
        'expected_departure',
        'expected_arrival',
        'estimated_arrival',
        'status',
        'delay_minutes',
    ];

    public function buildQuery(Request $request, User $user): Builder
    {
        $query = Shipment::query()
            ->with(['customer', 'carrier', 'originLocation', 'destinationLocation', 'currentLocation']);

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function (Builder $q) use ($search) {
                $q->where('shipment_number', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($carrierId = $request->input('carrier_id')) {
            $query->where('carrier_id', $carrierId);
        }

        if ($originId = $request->input('origin_location_id')) {
            $query->where('origin_location_id', $originId);
        }

        if ($destinationId = $request->input('destination_location_id')) {
            $query->where('destination_location_id', $destinationId);
        }

        $delayStatus = $request->input('delay_status');
        if ($delayStatus === 'delayed') {
            $query->where('is_delayed', true);
        } elseif ($delayStatus === 'on_time') {
            $query->where('is_delayed', false);
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('expected_departure', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('expected_departure', '<=', $dateTo);
        }

        $sortBy = in_array($request->input('sort_by'), self::SORTABLE_COLUMNS, true)
            ? $request->input('sort_by')
            : 'created_at';
        $sortDir = strtolower((string) $request->input('sort_dir')) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sortBy, $sortDir);
    }
}
