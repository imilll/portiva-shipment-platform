<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\ExceptionService;
use App\Services\ShipmentFilterService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use App\Services\WeatherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected ShipmentFilterService $filterService,
        protected TrackingService $trackingService,
        protected ExceptionService $exceptionService,
        protected WeatherService $weatherService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Shipment::class);

        $shipments = $this->filterService
            ->buildQuery($request, $request->user())
            ->paginate(10)
            ->withQueryString();

        return view('shipments.index', [
            'shipments' => $shipments,
            'carriers' => Carrier::orderBy('name')->get(),
            'locations' => Location::orderBy('city')->get(),
            'statuses' => Shipment::STATUSES,
            'filters' => $request->all(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Shipment::class);

        return view('shipments.create', [
            'customers' => User::where('role', User::ROLE_CUSTOMER)->where('is_active', true)->orderBy('name')->get(),
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::where('is_active', true)->orderBy('city')->get(),
        ]);
    }

    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        $shipment = $this->shipmentService->createShipment($request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', "Shipment {$shipment->shipment_number} created successfully.");
    }

    public function show(Shipment $shipment): View
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'customer',
            'creator',
            'carrier',
            'originLocation',
            'destinationLocation',
            'currentLocation',
            'items',
            'trackingEvents.location',
            'trackingEvents.creator',
            'exceptions.reporter',
            'exceptions.assignee',
            'exceptions.resolver',
        ]);

        $weatherTarget = $shipment->currentLocation ?? $shipment->destinationLocation ?? $shipment->originLocation;
        $weather = ($weatherTarget && $weatherTarget->hasCoordinates())
            ? $this->weatherService->currentConditions((float) $weatherTarget->latitude, (float) $weatherTarget->longitude)
            : null;

        return view('shipments.show', [
            'shipment' => $shipment,
            'locations' => Location::where('is_active', true)->orderBy('city')->get(),
            'operators' => User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_OPERATOR])->where('is_active', true)->orderBy('name')->get(),
            'eventTypes' => TrackingEvent::TYPES,
            'exceptionTypes' => ShipmentException::TYPES,
            'exceptionSeverities' => ShipmentException::SEVERITIES,
            'weather' => $weather,
            'weatherLocation' => $weatherTarget,
            'mapTileUrl' => config('portiva.map.tile_url'),
            'mapAttribution' => config('portiva.map.attribution'),
        ]);
    }

    public function edit(Shipment $shipment): View
    {
        Gate::authorize('update', $shipment);

        $shipment->load('items');

        return view('shipments.edit', [
            'shipment' => $shipment,
            'customers' => User::where('role', User::ROLE_CUSTOMER)->where('is_active', true)->orderBy('name')->get(),
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::where('is_active', true)->orderBy('city')->get(),
        ]);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->shipmentService->updateShipment($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', "Shipment {$shipment->shipment_number} updated.");
    }

    public function destroy(Request $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('delete', $shipment);

        $number = $shipment->shipment_number;
        $this->shipmentService->deleteShipment($shipment, $request->user());

        return redirect()
            ->route('shipments.index')
            ->with('success', "Shipment {$number} archived.");
    }

    public function transitionStatus(Request $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('update', $shipment);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(Shipment::STATUSES)],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->shipmentService->transitionStatus(
            $shipment,
            $validated['status'],
            $request->user(),
            $validated['note'] ?? null,
            $validated['location_id'] ?? null
        );

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', "Shipment status transitioned to {$validated['status']}.");
    }

    public function storeTrackingEvent(StoreTrackingEventRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->trackingService->addEvent(
            $shipment,
            $request->validated(),
            $request->user(),
            $request->boolean('capture_weather', true)
        );

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Tracking event appended to shipment timeline.');
    }

    public function storeException(StoreExceptionRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->exceptionService->reportException($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Shipment exception recorded and stakeholders notified.');
    }
}
