<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocationRequest;
use App\Models\Location;
use App\Services\AuditLogService;
use App\Services\GeocodingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LocationController extends Controller
{
    public function __construct(
        protected GeocodingService $geocodingService,
        protected AuditLogService $auditLogService
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Location::class);

        $query = Location::query();

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);
        $paginator = $query->orderBy('country')->orderBy('city')->paginate($perPage);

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

    public function store(StoreLocationRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        if (($data['latitude'] ?? null) === null || ($data['longitude'] ?? null) === null) {
            if ($request->boolean('auto_geocode', false)) {
                $geo = $this->geocodingService->geocode("{$data['name']}, {$data['city']}, {$data['country']}");
                if ($geo['success']) {
                    $data['latitude'] = $geo['latitude'];
                    $data['longitude'] = $geo['longitude'];
                }
            }
        }

        unset($data['auto_geocode']);
        $location = Location::create($data);

        $this->auditLogService->log(
            $request->user(),
            'API_LOCATION_CREATED',
            'Location',
            $location->id,
            $location->fullLabel()
        );

        return response()->json([
            'success' => true,
            'message' => 'Location created successfully.',
            'data' => $location,
        ], 201);
    }
}
