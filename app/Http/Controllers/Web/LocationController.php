<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocationRequest;
use App\Http\Requests\UpdateLocationRequest;
use App\Models\Location;
use App\Services\AuditLogService;
use App\Services\GeocodingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(
        protected GeocodingService $geocodingService,
        protected AuditLogService $auditLogService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Location::class);

        $query = Location::query()->withCount(['originShipments', 'destinationShipments']);

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('country', 'like', "%{$search}%");
            });
        }

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        return view('locations.index', [
            'locations' => $query->orderBy('country')->orderBy('city')->paginate(12)->withQueryString(),
            'types' => Location::TYPES,
        ]);
    }

    public function store(StoreLocationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $geocodeNote = '';
        if (($data['latitude'] ?? null) === null || ($data['longitude'] ?? null) === null) {
            if ($request->boolean('auto_geocode', true)) {
                $geo = $this->geocodingService->geocode("{$data['name']}, {$data['city']}, {$data['country']}");
                if ($geo['success']) {
                    $data['latitude'] = $geo['latitude'];
                    $data['longitude'] = $geo['longitude'];
                    $geocodeNote = " Coordinates resolved via {$geo['provider']}.";
                } else {
                    $geocodeNote = ' Coordinates left empty (geocoding unavailable).';
                }
            }
        }

        unset($data['auto_geocode']);
        $location = Location::create($data);

        $this->auditLogService->log(
            $request->user(),
            'LOCATION_CREATED',
            'Location',
            $location->id,
            $location->fullLabel(),
            null,
            $location->only(['name', 'code', 'type', 'city', 'country', 'latitude', 'longitude'])
        );

        return redirect()->route('locations.index')->with('success', "Location {$location->name} added.{$geocodeNote}");
    }

    public function update(UpdateLocationRequest $request, Location $location): RedirectResponse
    {
        $old = $location->only(['name', 'code', 'type', 'city', 'country', 'latitude', 'longitude', 'is_active']);
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        if (($data['latitude'] ?? null) === null || ($data['longitude'] ?? null) === null) {
            if ($request->boolean('auto_geocode', false)) {
                $geo = $this->geocodingService->geocode("{$data['city']}, {$data['country']}");
                if ($geo['success']) {
                    $data['latitude'] = $geo['latitude'];
                    $data['longitude'] = $geo['longitude'];
                }
            }
        }

        unset($data['auto_geocode']);
        $location->update($data);

        $this->auditLogService->log(
            $request->user(),
            'LOCATION_UPDATED',
            'Location',
            $location->id,
            $location->fullLabel(),
            $old,
            $location->only(['name', 'code', 'type', 'city', 'country', 'latitude', 'longitude', 'is_active'])
        );

        return redirect()->route('locations.index')->with('success', "Location {$location->name} updated.");
    }

    public function destroy(Request $request, Location $location): RedirectResponse
    {
        Gate::authorize('delete', $location);

        if ($location->originShipments()->exists() || $location->destinationShipments()->exists()) {
            return back()->withErrors(['location' => 'Cannot delete a location referenced by existing shipments.']);
        }

        $label = $location->fullLabel();
        $id = $location->id;
        $location->delete();

        $this->auditLogService->log($request->user(), 'LOCATION_DELETED', 'Location', $id, $label);

        return redirect()->route('locations.index')->with('success', "Location {$label} removed.");
    }

    public function geocode(Request $request): JsonResponse
    {
        Gate::authorize('create', Location::class);

        $validated = $request->validate([
            'query' => ['required', 'string', 'max:255'],
        ]);

        return response()->json($this->geocodingService->geocode($validated['query']));
    }
}
