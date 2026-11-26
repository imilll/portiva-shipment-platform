@extends('layouts.app')

@section('title', $shipment->shipment_number)
@section('page-title', 'Shipment ' . $shipment->shipment_number)
@section('page-subtitle', $shipment->originLocation->fullLabel() . ' → ' . $shipment->destinationLocation->fullLabel())

@section('content')
@php
    $statuses = \App\Models\Shipment::STATUSES;
    $currentIndex = array_search($shipment->status, $statuses, true);
    $nextStatus = $shipment->nextAllowedStatus();
    $etaService = app(\App\Services\EtaService::class);
    $snap = $shipment->delay_threshold_snapshot ?? [];
@endphp

<!-- Top Summary & Actions -->
<div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-5">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="font-mono text-2xl font-bold text-[#10243A]">{{ $shipment->shipment_number }}</span>
                <x-status-badge :status="$shipment->status" />
                <x-delay-badge :shipment="$shipment" />
                @if($shipment->reference_number)
                    <span class="rounded-md bg-slate-100 px-2.5 py-0.5 font-mono text-xs text-[#718096]">Ref: {{ $shipment->reference_number }}</span>
                @endif
            </div>
            <p class="mt-2 text-xs text-[#718096]">
                Customer: <span class="font-semibold text-[#10243A]">{{ $shipment->customer->company_name ?? $shipment->customer->name }}</span>
                &middot; Carrier: <span class="font-semibold text-[#10243A]">{{ $shipment->carrier->name }} ({{ $shipment->carrier->service_type }})</span>
                &middot; Cargo: <span class="font-semibold text-[#10243A]">{{ $shipment->cargo_type }}</span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @can('update', $shipment)
                <a href="{{ route('shipments.edit', $shipment) }}" class="rounded-lg border border-slate-200 px-3.5 py-2 text-xs font-semibold text-[#10243A] hover:bg-slate-50">
                    Edit Details
                </a>
            @endcan
            @can('delete', $shipment)
                <form action="{{ route('shipments.destroy', $shipment) }}" method="POST" onsubmit="return confirm('Archive shipment {{ $shipment->shipment_number }}?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-lg border border-red-200 px-3.5 py-2 text-xs font-semibold text-red-700 hover:bg-red-50">
                        Archive
                    </button>
                </form>
            @endcan
        </div>
    </div>

    <!-- 5-Stage Lifecycle Stepper -->
    <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-5">
        @foreach($statuses as $idx => $step)
            @php
                $completed = $currentIndex !== false && $idx < $currentIndex;
                $active = $currentIndex !== false && $idx === $currentIndex;
            @endphp
            <div class="rounded-lg border p-3 {{ $active ? 'border-[#22B8B5] bg-[#E8F9F8]' : ($completed ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-slate-50') }}">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold uppercase tracking-wider {{ $active ? 'text-[#117A78]' : ($completed ? 'text-emerald-700' : 'text-slate-400') }}">
                        Stage {{ $idx + 1 }}
                    </span>
                    @if($completed || ($active && $step === 'DELIVERED'))
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    @elseif($active)
                        <span class="h-2 w-2 animate-pulse rounded-full bg-[#22B8B5]"></span>
                    @else
                        <span class="h-2 w-2 rounded-full bg-slate-300"></span>
                    @endif
                </div>
                <p class="mt-1 text-xs font-bold text-[#10243A]">{{ str_replace('_', ' ', $step) }}</p>
            </div>
        @endforeach
    </div>
</div>

<!-- ETA Intelligence & Observational Weather Row -->
<div class="mt-6 grid gap-6 lg:grid-cols-12">
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-7">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-[#10243A]">ETA &amp; Deterministic Delay Analysis</h2>
            <span class="font-mono text-xs font-semibold {{ $shipment->is_delayed ? 'text-red-600' : 'text-emerald-600' }}">
                {{ $shipment->is_delayed ? 'DELAYED (+'.$etaService->formatDuration((int)$shipment->delay_minutes).')' : 'ON SCHEDULE' }}
            </span>
        </div>

        <div class="mt-4 grid gap-3 sm:grid-cols-3">
            <div class="rounded-lg bg-[#F3F7FA] p-3">
                <p class="text-[10px] font-semibold uppercase text-[#718096]">Expected Departure</p>
                <p class="mt-1 font-mono text-xs font-bold text-[#10243A]">{{ $shipment->expected_departure->format('d M Y H:i') }}</p>
            </div>
            <div class="rounded-lg bg-[#F3F7FA] p-3">
                <p class="text-[10px] font-semibold uppercase text-[#718096]">Expected Arrival (SLA)</p>
                <p class="mt-1 font-mono text-xs font-bold text-[#10243A]">{{ $shipment->expected_arrival->format('d M Y H:i') }}</p>
            </div>
            <div class="rounded-lg bg-[#F3F7FA] p-3">
                <p class="text-[10px] font-semibold uppercase text-[#718096]">Estimated Arrival (ETA)</p>
                <p class="mt-1 font-mono text-xs font-bold text-[#10243A]">{{ $shipment->estimated_arrival?->format('d M Y H:i') ?? 'Pending' }}</p>
            </div>
        </div>

        <div class="mt-3 rounded-lg border {{ $shipment->is_delayed ? 'border-amber-200 bg-amber-50/60' : 'border-emerald-200 bg-emerald-50/50' }} p-3 text-xs text-[#10243A]">
            <p class="font-semibold">Calculation Result &amp; Reason:</p>
            <p class="mt-0.5 text-[#172F4A]">{{ $shipment->delay_reason }}</p>
            @if(!empty($snap))
                <p class="mt-1.5 font-mono text-[11px] text-[#718096]">
                    Thresholds Applied: Grace {{ $snap['grace_minutes'] ?? 0 }}m &middot; Low &le; {{ $snap['low_max_hours'] ?? 6 }}h &middot; Medium &le; {{ $snap['medium_max_hours'] ?? 24 }}h &middot; Variance: {{ $snap['calculated_delay_hours'] ?? 0 }}h
                </p>
            @endif
        </div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-5">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-[#10243A]">Checkpoint Weather Observation</h2>
            <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-[10px] text-[#718096]">
                {{ $weatherLocation?->code ?? 'N/A' }}
            </span>
        </div>

        @if($weather && $weather['available'])
            <div class="mt-4 grid grid-cols-3 gap-3">
                <div class="rounded-lg bg-[#F3F7FA] p-3 text-center">
                    <p class="text-[10px] font-semibold uppercase text-[#718096]">Temp</p>
                    <p class="mt-1 font-mono text-lg font-bold text-[#10243A]">{{ $weather['temperature_c'] }}&deg;C</p>
                </div>
                <div class="rounded-lg bg-[#F3F7FA] p-3 text-center">
                    <p class="text-[10px] font-semibold uppercase text-[#718096]">Wind</p>
                    <p class="mt-1 font-mono text-lg font-bold text-[#10243A]">{{ $weather['wind_speed_kmh'] ?? '-' }}<span class="text-xs"> km/h</span></p>
                </div>
                <div class="rounded-lg bg-[#F3F7FA] p-3 text-center">
                    <p class="text-[10px] font-semibold uppercase text-[#718096]">Precip</p>
                    <p class="mt-1 font-mono text-lg font-bold text-[#10243A]">{{ $weather['precipitation_mm'] ?? 0 }}<span class="text-xs"> mm</span></p>
                </div>
            </div>
            <p class="mt-3 text-xs font-medium text-[#172F4A]">Condition: {{ $weather['condition'] }} ({{ $weatherLocation?->city }})</p>
            <p class="mt-1 text-[11px] text-[#718096]">Observational weather telemetry via {{ $weather['provider'] }}. Displayed for operational situational awareness only.</p>
        @else
            <div class="mt-4 rounded-lg border border-dashed border-slate-200 bg-slate-50 p-4 text-xs text-[#718096]">
                <p class="font-semibold text-[#10243A]">Live Weather Unavailable</p>
                <p class="mt-1">{{ $weather['error'] ?? 'Coordinates unavailable or weather provider unreachable. Shipment tracking remains unaffected.' }}</p>
            </div>
        @endif
    </div>
</div>

<!-- Map + Timeline Main Grid -->
<div class="mt-6 grid gap-6 lg:grid-cols-12">
    <div class="space-y-6 lg:col-span-7">
        <!-- Leaflet Interactive Map -->
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-[#10243A]">Interactive Route &amp; Location Map</h2>
                    <p class="text-xs text-[#718096]">Origin, Destination, Current Position &amp; Tracking Checkpoints</p>
                </div>
                <div class="flex flex-wrap gap-2 text-[10px] font-semibold">
                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-[#10243A]"></span> Origin</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-[#22B8B5]"></span> Current</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-[#EF4444]"></span> Exception</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-[#10B981]"></span> Destination</span>
                </div>
            </div>
            <div id="shipment-detail-map" class="h-[400px] w-full overflow-hidden rounded-lg border border-slate-200"></div>
            <div class="mt-3 flex flex-wrap justify-between gap-2 font-mono text-[11px] text-[#718096]">
                <span>Origin: {{ $shipment->originLocation->latitude }}, {{ $shipment->originLocation->longitude }}</span>
                @if($shipment->currentLocation)
                    <span>Current: {{ $shipment->currentLocation->latitude }}, {{ $shipment->currentLocation->longitude }}</span>
                @endif
                <span>Destination: {{ $shipment->destinationLocation->latitude }}, {{ $shipment->destinationLocation->longitude }}</span>
            </div>
        </div>

        <!-- Cargo Manifest -->
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-sm font-bold text-[#10243A]">Cargo Manifest ({{ $shipment->items->count() }} items)</h2>
                <span class="font-mono text-xs text-[#718096]">
                    Total: {{ number_format($shipment->total_weight, 2) }} kg &middot; {{ number_format($shipment->total_volume, 3) }} m&sup3;
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-slate-200 text-[10px] uppercase tracking-wider text-[#718096]">
                        <tr>
                            <th class="pb-2">SKU</th>
                            <th class="pb-2">Description</th>
                            <th class="pb-2">Qty</th>
                            <th class="pb-2">Weight</th>
                            <th class="pb-2">HS Code</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($shipment->items as $item)
                            <tr>
                                <td class="py-2.5 font-mono text-[11px] text-[#172F4A]">{{ $item->sku ?? '-' }}</td>
                                <td class="py-2.5 font-medium text-[#10243A]">
                                    {{ $item->name }}
                                    @if($item->is_hazardous)
                                        <span class="ml-1 rounded bg-red-100 px-1.5 py-0.5 text-[10px] font-bold text-red-700">DG</span>
                                    @endif
                                </td>
                                <td class="py-2.5 font-mono">{{ $item->quantity }} {{ $item->unit }}</td>
                                <td class="py-2.5 font-mono">{{ number_format($item->weight, 2) }} kg</td>
                                <td class="py-2.5 font-mono text-[#718096]">{{ $item->hs_code ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-4 text-center text-[#718096]">No itemized cargo lines recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Exceptions List for this Shipment -->
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="mb-3 text-sm font-bold text-[#10243A]">Shipment Exceptions ({{ $shipment->exceptions->count() }})</h2>
            <div class="space-y-3">
                @forelse($shipment->exceptions as $ex)
                    <div class="rounded-lg border border-slate-200 bg-[#F3F7FA]/50 p-3.5 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="font-mono font-bold text-[#10243A]">{{ str_replace('_', ' ', $ex->exception_type) }}</span>
                                <x-exception-badge :value="$ex->severity" />
                                <x-exception-badge :value="$ex->status" />
                            </div>
                            <span class="font-mono text-[11px] text-[#718096]">Detected {{ $ex->detected_at->format('d M Y H:i') }}</span>
                        </div>
                        <p class="mt-1.5 text-[#172F4A]">{{ $ex->description }}</p>
                        @if($ex->resolution_notes)
                            <p class="mt-1.5 rounded bg-emerald-50 px-2.5 py-1.5 text-emerald-800">
                                <strong>Resolution:</strong> {{ $ex->resolution_notes }}
                            </p>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-[#718096]">No exceptions reported for this shipment.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Right Column: Timeline + Operator Actions -->
    <div class="space-y-6 lg:col-span-5">
        @can('update', $shipment)
            <!-- Lifecycle Status Transition Card -->
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="text-sm font-bold text-[#10243A]">Lifecycle Transition</h2>
                @if($shipment->isDelivered())
                    <p class="mt-2 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-xs font-medium text-emerald-800">
                        This shipment has reached terminal status <strong>DELIVERED</strong> ({{ $shipment->actual_arrival?->format('d M Y H:i') }}). Lifecycle transitions are locked.
                    </p>
                @elseif($nextStatus)
                    <p class="mt-1 text-xs text-[#718096]">Next valid transition: <strong class="text-[#10243A]">{{ $shipment->status }} &rarr; {{ $nextStatus }}</strong></p>
                    <form action="{{ route('shipments.transition', $shipment) }}" method="POST" class="mt-3 space-y-3">
                        @csrf
                        <input type="hidden" name="status" value="{{ $nextStatus }}">
                        <div>
                            <label class="block text-[11px] font-semibold uppercase text-[#718096]">Checkpoint Location</label>
                            <select name="location_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                                <option value="">Keep current / destination</option>
                                @foreach($locations as $loc)
                                    <option value="{{ $loc->id }}">{{ $loc->fullLabel() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase text-[#718096]">Transition Note</label>
                            <input type="text" name="note" placeholder="Optional operational remark..." class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                        </div>
                        <button type="submit" class="w-full rounded-lg bg-[#22B8B5] px-4 py-2 text-xs font-bold text-[#10243A] transition hover:bg-[#1ea6a3]">
                            Advance to {{ str_replace('_', ' ', $nextStatus) }}
                        </button>
                    </form>
                @endif
            </div>

            <!-- Add Historical Tracking Event -->
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="text-sm font-bold text-[#10243A]">Append Tracking Event</h2>
                <p class="mt-0.5 text-xs text-[#718096]">Historical records are immutable and chronologically validated.</p>
                <form action="{{ route('shipments.tracking.store', $shipment) }}" method="POST" class="mt-3 space-y-3">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold uppercase text-[#718096]">Event Type</label>
                            <select name="event_type" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                                @foreach($eventTypes as $et)
                                    <option value="{{ $et }}">{{ str_replace('_', ' ', $et) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase text-[#718096]">Timestamp</label>
                            <input type="datetime-local" name="event_timestamp" value="{{ now()->format('Y-m-d\TH:i') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono text-xs">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold uppercase text-[#718096]">Location Hub</label>
                        <select name="location_id" class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                            <option value="">Custom Location Below</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->fullLabel() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold uppercase text-[#718096]">Custom Location Name (if no hub)</label>
                        <input type="text" name="location_name" placeholder="e.g. Strait of Malacca Waypoint" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold uppercase text-[#718096]">Latitude</label>
                            <input type="number" step="0.0000001" name="latitude" class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase text-[#718096]">Longitude</label>
                            <input type="number" step="0.0000001" name="longitude" class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono text-xs">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold uppercase text-[#718096]">Revised ETA (Optional)</label>
                        <input type="datetime-local" name="estimated_arrival" class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono text-xs">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold uppercase text-[#718096]">Event Description *</label>
                        <textarea name="description" rows="2" required placeholder="Vessel cleared customs inspection..." class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
                    </div>

                    <button type="submit" class="w-full rounded-lg bg-[#10243A] px-4 py-2 text-xs font-semibold text-white hover:bg-[#172F4A]">
                        Record Tracking Event
                    </button>
                </form>
            </div>

            <!-- Report Shipment Exception -->
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="text-sm font-bold text-[#10243A]">Report Disruption / Exception</h2>
                <form action="{{ route('shipments.exceptions.store', $shipment) }}" method="POST" class="mt-3 space-y-3">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold uppercase text-[#718096]">Exception Type</label>
                            <select name="exception_type" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                                @foreach($exceptionTypes as $type)
                                    <option value="{{ $type }}">{{ str_replace('_', ' ', $type) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase text-[#718096]">Severity</label>
                            <select name="severity" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                                @foreach($exceptionSeverities as $sev)
                                    <option value="{{ $sev }}">{{ $sev }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold uppercase text-[#718096]">Revised ETA (Optional)</label>
                        <input type="datetime-local" name="revised_eta" class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold uppercase text-[#718096]">Description *</label>
                        <textarea name="description" rows="2" required placeholder="Describe operational exception..." class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
                    </div>
                    <button type="submit" class="w-full rounded-lg border border-red-300 bg-red-50 px-4 py-2 text-xs font-bold text-red-700 hover:bg-red-100">
                        Flag Exception &amp; Notify
                    </button>
                </form>
            </div>
        @endcan

        <!-- Historical Chronological Tracking Timeline -->
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-sm font-bold text-[#10243A]">Chronological Tracking Timeline</h2>
            <p class="mt-0.5 text-xs text-[#718096]">{{ $shipment->trackingEvents->count() }} immutable events recorded</p>

            <div class="mt-5 space-y-5">
                @forelse($shipment->trackingEvents as $event)
                    @php
                        $isCurrent = $loop->last && ! $shipment->isDelivered();
                    @endphp
                    <div class="relative flex gap-3.5 pl-1">
                        @if(!$loop->last)
                            <div class="absolute left-[13px] top-7 bottom-[-20px] w-0.5 bg-slate-200"></div>
                        @endif
                        <div class="relative z-10 flex h-6 w-6 shrink-0 items-center justify-center rounded-full border-2 {{ $event->is_exception ? 'border-red-500 bg-red-50 text-red-600' : ($isCurrent ? 'border-[#22B8B5] bg-[#E8F9F8] text-[#117A78]' : 'border-emerald-500 bg-emerald-50 text-emerald-600') }}">
                            @if($event->is_exception)
                                <span class="text-[10px] font-bold">!</span>
                            @elseif($isCurrent)
                                <span class="h-2 w-2 rounded-full bg-[#22B8B5]"></span>
                            @else
                                <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            @endif
                        </div>
                        <div class="flex-1 rounded-lg border {{ $event->is_exception ? 'border-red-200 bg-red-50/40' : ($isCurrent ? 'border-[#22B8B5]/40 bg-[#F3F7FA]' : 'border-slate-100 bg-white') }} p-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-bold text-[#10243A]">
                                    {{ str_replace('_', ' ', $event->event_type) }}
                                    @if($event->shipment_status)
                                        &middot; <span class="text-[#22B8B5]">{{ str_replace('_', ' ', $event->shipment_status) }}</span>
                                    @endif
                                </span>
                                <span class="font-mono text-[11px] text-[#718096]">{{ $event->event_timestamp->format('d M Y H:i') }}</span>
                            </div>
                            <p class="mt-1 text-xs font-semibold text-[#172F4A]">{{ $event->location_name }}</p>
                            <p class="mt-1 text-xs text-[#718096]">{{ $event->description }}</p>
                            @if($event->latitude !== null && $event->longitude !== null)
                                <p class="mt-1 font-mono text-[10px] text-slate-400">
                                    Coords: {{ number_format($event->latitude, 4) }}, {{ number_format($event->longitude, 4) }}
                                    @if($event->creator)
                                        &middot; By {{ $event->creator->name }}
                                    @endif
                                </p>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-[#718096]">No tracking events recorded yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    @php
        $mapPoints = [];
        if ($shipment->originLocation?->hasCoordinates()) {
            $mapPoints[] = [
                'role' => 'origin',
                'badge' => 'ORIGIN',
                'location' => $shipment->originLocation->fullLabel(),
                'status' => 'ORIGIN',
                'timestamp' => $shipment->expected_departure->format('d M Y H:i'),
                'description' => 'Origin terminal',
                'lat' => $shipment->originLocation->latitude,
                'lng' => $shipment->originLocation->longitude,
                'isException' => false,
            ];
        }
        $lastEventIndex = $shipment->trackingEvents->count() - 1;
        foreach ($shipment->trackingEvents as $idx => $ev) {
            if ($ev->latitude !== null && $ev->longitude !== null) {
                $isLastEvent = ($idx === $lastEventIndex);
                $mapPoints[] = [
                    'role' => $isLastEvent ? 'current' : 'checkpoint',
                    'badge' => $ev->is_exception ? 'EXCEPTION' : ($isLastEvent ? 'CURRENT' : 'CHECKPOINT'),
                    'location' => $ev->location_name,
                    'status' => $ev->shipment_status ?? $shipment->status,
                    'timestamp' => $ev->event_timestamp->format('d M Y H:i'),
                    'description' => $ev->description,
                    'lat' => $ev->latitude,
                    'lng' => $ev->longitude,
                    'isException' => (bool) $ev->is_exception,
                ];
            }
        }
        if ($shipment->destinationLocation?->hasCoordinates()) {
            $mapPoints[] = [
                'role' => 'destination',
                'badge' => 'DESTINATION',
                'location' => $shipment->destinationLocation->fullLabel(),
                'status' => $shipment->isDelivered() ? 'DELIVERED' : 'TARGET',
                'timestamp' => ($shipment->estimated_arrival ?? $shipment->expected_arrival)->format('d M Y H:i'),
                'description' => 'Target destination facility',
                'lat' => $shipment->destinationLocation->latitude,
                'lng' => $shipment->destinationLocation->longitude,
                'isException' => false,
            ];
        }
    @endphp

    window.PortivaMap.init('shipment-detail-map', {
        tileUrl: @json($mapTileUrl),
        attribution: @json($mapAttribution),
        isDelivered: @json($shipment->isDelivered()),
        points: @json($mapPoints),
    });
});
</script>
@endpush
