<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCarrierRequest;
use App\Http\Requests\UpdateCarrierRequest;
use App\Models\Carrier;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Carrier::class);

        $query = Carrier::query()->withCount('shipments');

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($serviceType = $request->input('service_type')) {
            $query->where('service_type', $serviceType);
        }

        return view('carriers.index', [
            'carriers' => $query->orderBy('name')->paginate(12)->withQueryString(),
            'serviceTypes' => Carrier::SERVICE_TYPES,
        ]);
    }

    public function store(StoreCarrierRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $carrier = Carrier::create($data);

        $this->auditLogService->log(
            $request->user(),
            'CARRIER_CREATED',
            'Carrier',
            $carrier->id,
            "{$carrier->name} ({$carrier->code})",
            null,
            $carrier->only(['name', 'code', 'service_type', 'is_active'])
        );

        return redirect()->route('carriers.index')->with('success', "Carrier {$carrier->name} created.");
    }

    public function update(UpdateCarrierRequest $request, Carrier $carrier): RedirectResponse
    {
        $old = $carrier->only(['name', 'code', 'service_type', 'is_active']);
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $carrier->update($data);

        $this->auditLogService->log(
            $request->user(),
            'CARRIER_UPDATED',
            'Carrier',
            $carrier->id,
            "{$carrier->name} ({$carrier->code})",
            $old,
            $carrier->only(['name', 'code', 'service_type', 'is_active'])
        );

        return redirect()->route('carriers.index')->with('success', "Carrier {$carrier->name} updated.");
    }

    public function destroy(Request $request, Carrier $carrier): RedirectResponse
    {
        Gate::authorize('delete', $carrier);

        if ($carrier->shipments()->exists()) {
            return back()->withErrors(['carrier' => 'Cannot delete a carrier assigned to existing shipments. Deactivate it instead.']);
        }

        $label = "{$carrier->name} ({$carrier->code})";
        $id = $carrier->id;
        $carrier->delete();

        $this->auditLogService->log($request->user(), 'CARRIER_DELETED', 'Carrier', $id, $label);

        return redirect()->route('carriers.index')->with('success', "Carrier {$label} removed.");
    }
}
