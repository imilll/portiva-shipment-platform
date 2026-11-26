<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ExceptionController extends Controller
{
    public function __construct(
        protected ExceptionService $exceptionService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ShipmentException::class);

        $user = $request->user();
        $query = ShipmentException::query()
            ->whereHas('shipment')
            ->with(['shipment.carrier', 'reporter', 'assignee', 'resolver']);

        if ($user->isCustomer()) {
            $query->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
        }

        if ($severity = $request->input('severity')) {
            $query->where('severity', $severity);
        }

        if ($type = $request->input('exception_type')) {
            $query->where('exception_type', $type);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($shipmentId = $request->input('shipment_id')) {
            $query->where('shipment_id', $shipmentId);
        }

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhereHas('shipment', fn ($sq) => $sq->where('shipment_number', 'like', "%{$search}%"));
            });
        }

        $shipmentsQuery = Shipment::orderByDesc('created_at');
        if ($user->isCustomer()) {
            $shipmentsQuery->where('customer_id', $user->id);
        }

        return view('exceptions.index', [
            'exceptions' => $query->latest('detected_at')->paginate(12)->withQueryString(),
            'shipments' => $shipmentsQuery->get(['id', 'shipment_number']),
            'operators' => User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_OPERATOR])->where('is_active', true)->orderBy('name')->get(),
            'types' => ShipmentException::TYPES,
            'severities' => ShipmentException::SEVERITIES,
            'statuses' => ShipmentException::STATUSES,
            'filters' => $request->all(),
        ]);
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $shipmentException): RedirectResponse
    {
        $this->exceptionService->updateException($shipmentException, $request->validated(), $request->user());

        return back()->with('success', "Exception #{$shipmentException->id} updated to {$shipmentException->fresh()->status}.");
    }
}
