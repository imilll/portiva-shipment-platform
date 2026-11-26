@extends('layouts.app')

@section('title', 'Shipments')
@section('page-title', 'Shipment Operations')
@section('page-subtitle', 'Search, filter, sort, and inspect end-to-end cargo movements')

@section('content')
<!-- Filter Bar -->
<div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
    <form action="{{ route('shipments.index') }}" method="GET" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-8">
        <div class="xl:col-span-2">
            <label class="block text-[10px] font-semibold uppercase tracking-wider text-[#718096]">Search Number / Ref</label>
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="PTV-2026-... or PO-..."
                   class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-[#22B8B5] focus:outline-none">
        </div>

        <div>
            <label class="block text-[10px] font-semibold uppercase tracking-wider text-[#718096]">Status</label>
            <select name="status" class="mt-1 w-full rounded-lg border border-slate-200 px-2.5 py-2 text-xs focus:border-[#22B8B5] focus:outline-none">
                <option value="">All Statuses</option>
                @foreach($statuses as $st)
                    <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ str_replace('_', ' ', $st) }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[10px] font-semibold uppercase tracking-wider text-[#718096]">Carrier</label>
            <select name="carrier_id" class="mt-1 w-full rounded-lg border border-slate-200 px-2.5 py-2 text-xs focus:border-[#22B8B5] focus:outline-none">
                <option value="">All Carriers</option>
                @foreach($carriers as $c)
                    <option value="{{ $c->id }}" @selected((string)($filters['carrier_id'] ?? '') === (string)$c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[10px] font-semibold uppercase tracking-wider text-[#718096]">Origin</label>
            <select name="origin_location_id" class="mt-1 w-full rounded-lg border border-slate-200 px-2.5 py-2 text-xs focus:border-[#22B8B5] focus:outline-none">
                <option value="">All Origins</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}" @selected((string)($filters['origin_location_id'] ?? '') === (string)$loc->id)>{{ $loc->code }} — {{ $loc->city }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[10px] font-semibold uppercase tracking-wider text-[#718096]">Destination</label>
            <select name="destination_location_id" class="mt-1 w-full rounded-lg border border-slate-200 px-2.5 py-2 text-xs focus:border-[#22B8B5] focus:outline-none">
                <option value="">All Destinations</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}" @selected((string)($filters['destination_location_id'] ?? '') === (string)$loc->id)>{{ $loc->code }} — {{ $loc->city }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[10px] font-semibold uppercase tracking-wider text-[#718096]">Delay Status</label>
            <select name="delay_status" class="mt-1 w-full rounded-lg border border-slate-200 px-2.5 py-2 text-xs focus:border-[#22B8B5] focus:outline-none">
                <option value="">All Schedules</option>
                <option value="delayed" @selected(($filters['delay_status'] ?? '') === 'delayed')>Delayed Only</option>
                <option value="on_time" @selected(($filters['delay_status'] ?? '') === 'on_time')>On Schedule</option>
            </select>
        </div>

        <div>
            <label class="block text-[10px] font-semibold uppercase tracking-wider text-[#718096]">Sort By</label>
            <select name="sort_by" class="mt-1 w-full rounded-lg border border-slate-200 px-2.5 py-2 text-xs focus:border-[#22B8B5] focus:outline-none">
                <option value="created_at" @selected(($filters['sort_by'] ?? 'created_at') === 'created_at')>Newest Created</option>
                <option value="expected_arrival" @selected(($filters['sort_by'] ?? '') === 'expected_arrival')>Expected Arrival</option>
                <option value="estimated_arrival" @selected(($filters['sort_by'] ?? '') === 'estimated_arrival')>Estimated Arrival</option>
                <option value="delay_minutes" @selected(($filters['sort_by'] ?? '') === 'delay_minutes')>Delay Duration</option>
                <option value="shipment_number" @selected(($filters['sort_by'] ?? '') === 'shipment_number')>Shipment Number</option>
            </select>
        </div>

        <div class="flex flex-wrap items-end gap-2 sm:col-span-2 lg:col-span-4 xl:col-span-8">
            <div>
                <label class="block text-[10px] font-semibold uppercase tracking-wider text-[#718096]">Departure From</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="mt-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs focus:border-[#22B8B5] focus:outline-none">
            </div>
            <div>
                <label class="block text-[10px] font-semibold uppercase tracking-wider text-[#718096]">Departure To</label>
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="mt-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs focus:border-[#22B8B5] focus:outline-none">
            </div>
            <div>
                <label class="block text-[10px] font-semibold uppercase tracking-wider text-[#718096]">Order</label>
                <select name="sort_dir" class="mt-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs focus:border-[#22B8B5] focus:outline-none">
                    <option value="desc" @selected(($filters['sort_dir'] ?? 'desc') === 'desc')>Descending</option>
                    <option value="asc" @selected(($filters['sort_dir'] ?? '') === 'asc')>Ascending</option>
                </select>
            </div>
            <button type="submit" class="rounded-lg bg-[#10243A] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#172F4A]">
                Apply Filters
            </button>
            <a href="{{ route('shipments.index') }}" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-[#718096] hover:bg-slate-50">
                Reset
            </a>
            @can('create', \App\Models\Shipment::class)
                <a href="{{ route('shipments.create') }}" class="ml-auto rounded-lg bg-[#22B8B5] px-4 py-2 text-xs font-semibold text-[#10243A] transition hover:bg-[#1ea6a3]">
                    + New Shipment
                </a>
            @endcan
        </div>
    </form>
</div>

<!-- Shipments Data Table -->
<div class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-slate-200 bg-[#F3F7FA] text-[11px] font-semibold uppercase tracking-wider text-[#718096]">
                <tr>
                    <th class="px-4 py-3.5">Shipment / Ref</th>
                    <th class="px-4 py-3.5">Customer</th>
                    <th class="px-4 py-3.5">Carrier</th>
                    <th class="px-4 py-3.5">Route</th>
                    <th class="px-4 py-3.5">ETA &amp; Schedule</th>
                    <th class="px-4 py-3.5">Status</th>
                    <th class="px-4 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($shipments as $shipment)
                    <tr class="transition hover:bg-slate-50/80">
                        <td class="px-4 py-3.5">
                            <a href="{{ route('shipments.show', $shipment) }}" class="font-mono text-sm font-bold text-[#10243A] hover:text-[#22B8B5]">
                                {{ $shipment->shipment_number }}
                            </a>
                            <div class="mt-0.5 text-[11px] text-[#718096]">
                                {{ $shipment->reference_number ? "Ref: {$shipment->reference_number}" : $shipment->cargo_type }}
                            </div>
                        </td>
                        <td class="px-4 py-3.5">
                            <p class="font-medium text-[#10243A]">{{ $shipment->customer->company_name ?? $shipment->customer->name }}</p>
                            <p class="text-[11px] text-[#718096]">{{ $shipment->customer->name }}</p>
                        </td>
                        <td class="px-4 py-3.5">
                            <span class="font-semibold text-[#172F4A]">{{ $shipment->carrier->name }}</span>
                            <p class="font-mono text-[10px] text-[#718096]">{{ $shipment->carrier->service_type }}</p>
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="font-medium text-[#10243A]">
                                {{ $shipment->originLocation->city }} ({{ $shipment->originLocation->code }})
                                &rarr;
                                {{ $shipment->destinationLocation->city }} ({{ $shipment->destinationLocation->code }})
                            </div>
                            @if($shipment->currentLocation)
                                <p class="text-[11px] text-[#718096]">Current: {{ $shipment->currentLocation->city }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="font-mono text-[11px] font-medium text-[#10243A]">
                                {{ $shipment->estimated_arrival?->format('d M Y H:i') ?? 'Pending' }}
                            </div>
                            <div class="mt-1">
                                <x-delay-badge :shipment="$shipment" />
                            </div>
                        </td>
                        <td class="px-4 py-3.5">
                            <x-status-badge :status="$shipment->status" />
                        </td>
                        <td class="px-4 py-3.5 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('shipments.show', $shipment) }}" class="rounded-md border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-[#10243A] hover:border-[#22B8B5] hover:text-[#117A78]">
                                    Inspect
                                </a>
                                @can('update', $shipment)
                                    <a href="{{ route('shipments.edit', $shipment) }}" class="rounded-md border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-[#718096] hover:bg-slate-50 hover:text-[#10243A]">
                                        Edit
                                    </a>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center">
                            <p class="text-sm font-semibold text-[#10243A]">No shipments match your filters</p>
                            <p class="mt-1 text-xs text-[#718096]">Try clearing one or more filter criteria or create a new shipment.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($shipments->hasPages())
        <div class="border-t border-slate-200 px-4 py-3">
            {{ $shipments->links() }}
        </div>
    @endif
</div>
@endsection
