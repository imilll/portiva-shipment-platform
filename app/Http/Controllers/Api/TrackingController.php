<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class TrackingController extends Controller
{
    public function __construct(
        protected TrackingService $trackingService
    ) {}

    public function index(Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $events = $shipment->trackingEvents()->with(['location', 'creator:id,name,role'])->get();

        return response()->json([
            'success' => true,
            'data' => [
                'shipment_number' => $shipment->shipment_number,
                'current_status' => $shipment->status,
                'current_location' => $shipment->currentLocation,
                'events' => $events,
            ],
        ], 200);
    }

    public function store(StoreTrackingEventRequest $request, Shipment $shipment): JsonResponse
    {
        $event = $this->trackingService->addEvent(
            $shipment,
            $request->validated(),
            $request->user(),
            $request->boolean('capture_weather', false)
        );

        return response()->json([
            'success' => true,
            'message' => 'Tracking event created successfully.',
            'data' => $event,
        ], 201);
    }
}
