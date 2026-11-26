@extends('layouts.app')

@section('title', 'Operations Dashboard')
@section('page-title', match($data['role']) {
    'admin' => 'Executive Control Tower',
    'operator' => 'Operations Dispatch Center',
    default => 'Customer Shipment Overview',
})
@section('page-subtitle', 'Live metrics calculated directly from PORTIVA operational records')

@section('content')
@php
    $m = $data['metrics'];
@endphp

<!-- KPI Strip -->
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5">
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-[#718096]">
            {{ $data['role'] === 'customer' ? 'My Total Shipments' : 'Total Shipments' }}
        </p>
        <p class="mt-2 font-mono text-2xl font-bold text-[#10243A]">{{ number_format($m['total_shipments']) }}</p>
        <p class="mt-1 text-xs text-[#718096]">Across active &amp; completed orders</p>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-[#718096]">In Transit</p>
        <p class="mt-2 font-mono text-2xl font-bold text-[#22B8B5]">{{ number_format($m['in_transit']) }}</p>
        <p class="mt-1 text-xs text-[#718096]">Actively moving on route</p>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-[#718096]">Delivered</p>
        <p class="mt-2 font-mono text-2xl font-bold text-emerald-600">{{ number_format($m['delivered']) }}</p>
        <p class="mt-1 text-xs text-[#718096]">Completed with POD</p>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-[#718096]">Delayed</p>
        <p class="mt-2 font-mono text-2xl font-bold text-red-600">{{ number_format($m['delayed']) }}</p>
        <p class="mt-1 text-xs text-[#718096]">
            @if(isset($m['delay_rate']))
                {{ $m['delay_rate'] }}% fleet delay rate
            @else
                Exceeding expected arrival
            @endif
        </p>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs sm:col-span-2 lg:col-span-1">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-[#718096]">Open Exceptions</p>
        <p class="mt-2 font-mono text-2xl font-bold text-amber-600">{{ number_format($m['open_exceptions']) }}</p>
        <p class="mt-1 text-xs text-[#718096]">
            @if(isset($m['exception_rate']))
                {{ $m['exception_rate'] }}% exception incidence
            @else
                Active disruptions
            @endif
        </p>
    </div>
</div>

@if($data['role'] === 'admin')
    <!-- Admin Secondary KPIs -->
    <div class="mt-4 grid gap-4 sm:grid-cols-3">
        <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-[#10243A] px-5 py-4 text-white">
            <div>
                <p class="text-xs text-slate-300">Registered Customers</p>
                <p class="mt-1 font-mono text-xl font-bold">{{ $m['total_customers'] }}</p>
            </div>
            <a href="{{ route('admin.users.index') }}" class="rounded-lg bg-white/10 px-3 py-1.5 text-xs font-medium text-[#22B8B5] hover:bg-white/15">Manage Users</a>
        </div>
        <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-[#172F4A] px-5 py-4 text-white">
            <div>
                <p class="text-xs text-slate-300">Contracted Carriers</p>
                <p class="mt-1 font-mono text-xl font-bold">{{ $m['total_carriers'] }}</p>
            </div>
            <a href="{{ route('carriers.index') }}" class="rounded-lg bg-white/10 px-3 py-1.5 text-xs font-medium text-[#22B8B5] hover:bg-white/15">View Carriers</a>
        </div>
        <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-white px-5 py-4">
            <div>
                <p class="text-xs text-[#718096]">Delay &amp; SLA Configuration</p>
                <p class="mt-1 text-sm font-bold text-[#10243A]">Configurable Thresholds</p>
            </div>
            <a href="{{ route('admin.settings.edit') }}" class="rounded-lg bg-[#10243A] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#172F4A]">Configure</a>
        </div>
    </div>
@endif

@if($data['role'] === 'operator')
    <!-- Operator Quick Actions -->
    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-5 py-3.5">
        <div class="text-xs text-[#718096]">
            <span class="font-semibold text-[#10243A]">Active Operational Queue:</span>
            {{ $m['active_operational'] }} shipments currently require monitoring prior to final delivery.
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('shipments.create') }}" class="rounded-lg bg-[#10243A] px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-[#172F4A]">
                + Create Shipment
            </a>
            <a href="{{ route('shipments.index') }}" class="rounded-lg border border-slate-200 px-3.5 py-2 text-xs font-semibold text-[#10243A] transition hover:bg-slate-50">
                Add Tracking Event
            </a>
            <a href="{{ route('exceptions.index') }}" class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs font-semibold text-amber-800 transition hover:bg-amber-100">
                Review Exceptions
            </a>
        </div>
    </div>
@endif

<!-- Charts Row -->
<div class="mt-6 grid gap-6 lg:grid-cols-12">
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-5">
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-[#10243A]">Shipment Status Distribution</h2>
                <p class="text-xs text-[#718096]">Lifecycle stage breakdown</p>
            </div>
        </div>
        <div class="h-64">
            <canvas id="statusDistributionChart"></canvas>
        </div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-7">
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-[#10243A]">Shipment Volume by Carrier</h2>
                <p class="text-xs text-[#718096]">Active &amp; historical allocation across logistics partners</p>
            </div>
        </div>
        <div class="h-64">
            <canvas id="carrierDistributionChart"></canvas>
        </div>
    </div>
</div>

<!-- Role-Specific Operational Panels -->
<div class="mt-6 grid gap-6 lg:grid-cols-12">
    @if($data['role'] === 'admin')
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-7">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-sm font-bold text-[#10243A]">Recent Shipments</h2>
                <a href="{{ route('shipments.index') }}" class="text-xs font-semibold text-[#22B8B5] hover:underline">View All &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-slate-200 text-[11px] uppercase tracking-wider text-[#718096]">
                        <tr>
                            <th class="pb-2.5">Shipment</th>
                            <th class="pb-2.5">Route</th>
                            <th class="pb-2.5">Status</th>
                            <th class="pb-2.5">Schedule</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($data['recent_shipments'] as $s)
                            <tr class="hover:bg-slate-50/80">
                                <td class="py-3">
                                    <a href="{{ route('shipments.show', $s) }}" class="font-mono font-semibold text-[#10243A] hover:text-[#22B8B5]">{{ $s->shipment_number }}</a>
                                    <p class="text-[11px] text-[#718096]">{{ $s->customer->company_name ?? $s->customer->name }}</p>
                                </td>
                                <td class="py-3 text-[#172F4A]">{{ $s->originLocation->code }} &rarr; {{ $s->destinationLocation->code }}</td>
                                <td class="py-3"><x-status-badge :status="$s->status" /></td>
                                <td class="py-3"><x-delay-badge :shipment="$s" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-[#718096]">No shipments recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-5">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-sm font-bold text-[#10243A]">Recent Operational Activities</h2>
                <a href="{{ route('admin.audit-logs') }}" class="text-xs font-semibold text-[#22B8B5] hover:underline">Audit Logs &rarr;</a>
            </div>
            <div class="space-y-3">
                @forelse($data['recent_activities'] as $log)
                    <div class="flex items-start justify-between gap-3 rounded-lg border border-slate-100 bg-[#F3F7FA]/60 px-3 py-2.5 text-xs">
                        <div>
                            <span class="font-mono text-[11px] font-semibold text-[#172F4A]">{{ $log->action }}</span>
                            <p class="mt-0.5 text-[#718096]">{{ $log->entity_label ?? $log->entity_type }} &middot; {{ $log->user->name ?? 'System' }}</p>
                        </div>
                        <span class="shrink-0 font-mono text-[10px] text-[#718096]">{{ $log->created_at->diffForHumans() }}</span>
                    </div>
                @empty
                    <p class="text-xs text-[#718096]">No audit activity recorded yet.</p>
                @endforelse
            </div>
        </div>
    @elseif($data['role'] === 'operator')
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-7">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-[#10243A]">Shipments Requiring Attention</h2>
                    <p class="text-xs text-[#718096]">Active shipments with delays or unresolved exceptions</p>
                </div>
                <a href="{{ route('shipments.index', ['delay_status' => 'delayed']) }}" class="text-xs font-semibold text-[#22B8B5] hover:underline">Filter Delayed &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-slate-200 text-[11px] uppercase tracking-wider text-[#718096]">
                        <tr>
                            <th class="pb-2.5">Shipment</th>
                            <th class="pb-2.5">Carrier</th>
                            <th class="pb-2.5">Status</th>
                            <th class="pb-2.5">Delay</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($data['attention_shipments'] as $s)
                            <tr class="hover:bg-slate-50/80">
                                <td class="py-3">
                                    <a href="{{ route('shipments.show', $s) }}" class="font-mono font-semibold text-[#10243A] hover:text-[#22B8B5]">{{ $s->shipment_number }}</a>
                                    <p class="text-[11px] text-[#718096]">{{ $s->originLocation->city }} &rarr; {{ $s->destinationLocation->city }}</p>
                                </td>
                                <td class="py-3">{{ $s->carrier->code }}</td>
                                <td class="py-3"><x-status-badge :status="$s->status" /></td>
                                <td class="py-3"><x-delay-badge :shipment="$s" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-[#718096]">All active shipments are currently on schedule.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-5">
            <h2 class="mb-4 text-sm font-bold text-[#10243A]">Recent Tracking Updates</h2>
            <div class="space-y-3">
                @forelse($data['recent_tracking'] as $ev)
                    <a href="{{ route('shipments.show', $ev->shipment_id) }}" class="block rounded-lg border border-slate-100 bg-[#F3F7FA]/60 p-3 text-xs transition hover:border-[#22B8B5]">
                        <div class="flex items-center justify-between">
                            <span class="font-mono font-semibold text-[#10243A]">{{ $ev->shipment->shipment_number }}</span>
                            <span class="font-mono text-[10px] text-[#718096]">{{ $ev->event_timestamp->format('d M H:i') }}</span>
                        </div>
                        <p class="mt-1 font-medium text-[#172F4A]">{{ $ev->location_name }}</p>
                        <p class="mt-0.5 line-clamp-2 text-[#718096]">{{ $ev->description }}</p>
                    </a>
                @empty
                    <p class="text-xs text-[#718096]">No recent tracking events.</p>
                @endforelse
            </div>
        </div>
    @else
        <!-- Customer Panels -->
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-7">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-sm font-bold text-[#10243A]">My Active &amp; Recent Shipments</h2>
                <a href="{{ route('shipments.index') }}" class="text-xs font-semibold text-[#22B8B5] hover:underline">View All &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-slate-200 text-[11px] uppercase tracking-wider text-[#718096]">
                        <tr>
                            <th class="pb-2.5">Shipment</th>
                            <th class="pb-2.5">Route</th>
                            <th class="pb-2.5">Status</th>
                            <th class="pb-2.5">ETA</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($data['recent_shipments'] as $s)
                            <tr class="hover:bg-slate-50/80">
                                <td class="py-3">
                                    <a href="{{ route('shipments.show', $s) }}" class="font-mono font-semibold text-[#10243A] hover:text-[#22B8B5]">{{ $s->shipment_number }}</a>
                                    <p class="text-[11px] text-[#718096]">{{ $s->cargo_type }}</p>
                                </td>
                                <td class="py-3">{{ $s->originLocation->city }} &rarr; {{ $s->destinationLocation->city }}</td>
                                <td class="py-3"><x-status-badge :status="$s->status" /></td>
                                <td class="py-3">
                                    <div class="font-mono text-[11px]">{{ $s->estimated_arrival?->format('d M Y') }}</div>
                                    <x-delay-badge :shipment="$s" />
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-[#718096]">You have no shipments yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-5">
            <h2 class="mb-4 text-sm font-bold text-[#10243A]">Latest Tracking Milestones</h2>
            <div class="space-y-3">
                @forelse($data['recent_updates'] as $ev)
                    <a href="{{ route('shipments.show', $ev->shipment_id) }}" class="block rounded-lg border border-slate-100 bg-[#F3F7FA]/60 p-3 text-xs transition hover:border-[#22B8B5]">
                        <div class="flex items-center justify-between">
                            <span class="font-mono font-semibold text-[#10243A]">{{ $ev->shipment->shipment_number }}</span>
                            <span class="font-mono text-[10px] text-[#718096]">{{ $ev->event_timestamp->format('d M H:i') }}</span>
                        </div>
                        <p class="mt-1 font-medium text-[#172F4A]">{{ $ev->location_name }}</p>
                        <p class="mt-0.5 text-[#718096]">{{ $ev->description }}</p>
                    </a>
                @empty
                    <p class="text-xs text-[#718096]">No milestone updates yet.</p>
                @endforelse
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    window.PortivaCharts.initStatusChart('statusDistributionChart', @json($data['charts']['status_distribution']));
    window.PortivaCharts.initCarrierChart('carrierDistributionChart', @json($data['charts']['carrier_distribution']));
});
</script>
@endpush
