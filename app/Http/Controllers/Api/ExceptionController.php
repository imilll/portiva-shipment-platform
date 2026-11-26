<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ExceptionController extends Controller
{
    public function __construct(
        protected ExceptionService $exceptionService
    ) {}

    public function index(Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $exceptions = $shipment->exceptions()
            ->with(['reporter:id,name,role', 'assignee:id,name,role', 'resolver:id,name,role'])
            ->get();

        return response()->json([
            'success' => true,
            'data' => $exceptions,
        ], 200);
    }

    public function store(StoreExceptionRequest $request, Shipment $shipment): JsonResponse
    {
        $exception = $this->exceptionService->reportException($shipment, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Shipment exception recorded successfully.',
            'data' => $exception,
        ], 201);
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $shipmentException): JsonResponse
    {
        $updated = $this->exceptionService->updateException($shipmentException, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Shipment exception updated successfully.',
            'data' => $updated,
        ], 200);
    }
}
