<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Shipment;
use App\Services\ShipmentFilterService;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected ShipmentFilterService $filterService
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Shipment::class);

        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);
        $paginator = $this->filterService
            ->buildQuery($request, $request->user())
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ], 200);
    }

    public function store(StoreShipmentRequest $request): JsonResponse
    {
        $shipment = $this->shipmentService->createShipment($request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Shipment created successfully.',
            'data' => $shipment,
        ], 201);
    }

    public function show(Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'customer:id,name,email,company_name',
            'carrier',
            'originLocation',
            'destinationLocation',
            'currentLocation',
            'items',
            'trackingEvents.location',
            'exceptions',
        ]);

        return response()->json([
            'success' => true,
            'data' => $shipment,
        ], 200);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): JsonResponse
    {
        $updated = $this->shipmentService->updateShipment($shipment, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Shipment updated successfully.',
            'data' => $updated,
        ], 200);
    }

    public function destroy(Request $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('delete', $shipment);

        $this->shipmentService->deleteShipment($shipment, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Shipment deleted successfully.',
        ], 200);
    }

    public function transition(Request $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('update', $shipment);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(Shipment::STATUSES)],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = $this->shipmentService->transitionStatus(
            $shipment,
            $validated['status'],
            $request->user(),
            $validated['note'] ?? null,
            $validated['location_id'] ?? null
        );

        return response()->json([
            'success' => true,
            'message' => "Shipment transitioned to {$updated->status}.",
            'data' => $updated,
        ], 200);
    }
}
