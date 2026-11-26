@extends('layouts.guest')

@section('title', 'Track Shipment — PORTIVA')

@section('content')
<div class="min-h-screen bg-[#F3F7FA]">
    <!-- Top Public Bar -->
    <header class="border-b border-white/10 bg-[#10243A] text-white">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6">
            <a href="{{ route('home') }}"><x-logo :dark="true" size="sm" /></a>
            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-lg bg-[#22B8B5] px-4 py-2 text-xs font-semibold text-[#10243A] transition hover:bg-[#1ea6a3]">
                        Open Portal Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="rounded-lg border border-white/20 px-4 py-2 text-xs font-medium text-white transition hover:border-[#22B8B5]">
                        Sign In
                    </a>
                    <a href="{{ route('register') }}" class="rounded-lg bg-[#22B8B5] px-4 py-2 text-xs font-semibold text-[#10243A] transition hover:bg-[#1ea6a3]">
                        Customer Register
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Search Hero -->
    <section class="bg-[#172F4A] py-12 text-white">
        <div class="mx-auto max-w-4xl px-4 text-center sm:px-6">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#22B8B5]/15 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-[#22B8B5]">
                Live Shipment Visibility
            </span>
            <h1 class="mt-3 text-2xl font-bold tracking-tight sm:text-4xl">Track Your International Shipment</h1>
            <p class="mt-2 text-sm text-slate-300">Enter a PORTIVA shipment number to inspect live lifecycle status, ETA variance, route map, and chronological milestones.</p>

            <form action="{{ route('public.track') }}" method="GET" class="mx-auto mt-7 flex max-w-2xl flex-col gap-2 sm:flex-row">
                <input type="text" name="shipment_number" value="{{ $shipmentNumber }}"
                       placeholder="e.g. PTV-2026-1001"
                       class="flex-1 rounded-lg border border-white/20 bg-white px-4 py-3 font-mono text-sm text-[#10243A] placeholder-slate-400 focus:border-[#22B8B5] focus:outline-none">
                <button type="submit" class="rounded-lg bg-[#22B8B5] px-6 py-3 text-sm font-semibold text-[#10243A] transition hover:bg-[#1ea6a3]">
                    Track Shipment
                </button>
            </form>

            <p class="mt-3 text-xs text-slate-400">
                Sample active shipments: <a href="{{ route('public.track', ['shipment_number' => 'PTV-2026-1001']) }}" class="font-mono text-[#22B8B5] underline">PTV-2026-1001</a>,
                <a href="{{ route('public.track', ['shipment_number' => 'PTV-2026-1003']) }}" class="font-mono text-[#22B8B5] underline">PTV-2026-1003</a>,
                <a href="{{ route('public.track', ['shipment_number' => 'PTV-2026-1004']) }}" class="font-mono text-[#22B8B5] underline">PTV-2026-1004</a>
            </p>
        </div>
    </section>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
        @if($error)
            <div class="mx-auto max-w-2xl rounded-xl border border-red-200 bg-white p-6 text-center shadow-xs">
                <p class="text-sm font-semibold text-red-700">{{ $error }}</p>
                <p class="mt-1 text-xs text-[#718096]">Verify your shipment number or sign in with the authorized customer account.</p>
            </div>
        @endif

        @if($shipment)
            @php
                $statuses = \App\Models\Shipment::STATUSES;
                $currentIndex = array_search($shipment->status, $statuses, true);
                $etaService = app(\App\Services\EtaService::class);
            @endphp

            <!-- Summary Header Card -->
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-5">
                    <div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="font-mono text-xl font-bold text-[#10243A]">{{ $shipment->shipment_number }}</span>
                            <x-status-badge :status="$shipment->status" />
                            <x-delay-badge :shipment="$shipment" />
                        </div>
                        <p class="mt-1.5 text-sm text-[#718096]">
                            {{ $shipment->originLocation->city }}, {{ $shipment->originLocation->country }}
                            &rarr;
                            {{ $shipment->destinationLocation->city }}, {{ $shipment->destinationLocation->country }}
                            &middot; Carrier: <span class="font-medium text-[#10243A]">{{ $shipment->carrier->name }} ({{ $shipment->carrier->service_type }})</span>
                        </p>
                    </div>
                    <div class="text-left sm:text-right">
                        <p class="text-xs font-semibold uppercase tracking-wider text-[#718096]">Estimated Arrival (ETA)</p>
                        <p class="mt-0.5 font-mono text-base font-bold text-[#10243A]">
                            {{ $shipment->estimated_arrival ? $shipment->estimated_arrival->format('d M Y, H:i') . ' UTC' : 'Pending' }}
                        </p>
                        <p class="text-xs text-[#718096]">Expected: {{ $shipment->expected_arrival->format('d M Y, H:i') }} UTC</p>
                    </div>
                </div>

                <!-- Lifecycle Stepper -->
                <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-5">
                    @foreach($statuses as $idx => $step)
                        @php
                            $completed = $currentIndex !== false && $idx < $currentIndex;
                            $active = $currentIndex !== false && $idx === $currentIndex;
                        @endphp
                        <div class="rounded-lg border p-3 {{ $active ? 'border-[#22B8B5] bg-[#E8F9F8]' : ($completed ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-slate-50') }}">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-bold uppercase tracking-wider {{ $active ? 'text-[#117A78]' : ($completed ? 'text-emerald-700' : 'text-slate-400') }}">
                                    Step {{ $idx + 1 }}
                                </span>
                                @if($completed || ($active && $step === 'DELIVERED'))
                                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                @elseif($active)
                                    <span class="h-2 w-2 animate-pulse rounded-full bg-[#22B8B5]"></span>
                                @else
                                    <span class="h-2 w-2 rounded-full bg-slate-300"></span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs font-semibold text-[#10243A]">{{ str_replace('_', ' ', $step) }}</p>
                        </div>
                    @endforeach
                </div>

                @if($shipment->delay_reason)
                    <div class="mt-4 rounded-lg border {{ $shipment->is_delayed ? 'border-amber-200 bg-amber-50/60' : 'border-slate-200 bg-slate-50' }} px-4 py-2.5 text-xs text-[#10243A]">
                        <span class="font-semibold">ETA Assessment:</span> {{ $shipment->delay_reason }}
                    </div>
                @endif
            </div>

            <!-- Map + Timeline Grid -->
            <div class="mt-6 grid gap-6 lg:grid-cols-12">
                <div class="space-y-6 lg:col-span-7">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                        <div class="mb-3 flex items-center justify-between">
                            <div>
                                <h2 class="text-sm font-bold text-[#10243A]">Interactive Route &amp; Checkpoint Map</h2>
                                <p class="text-xs text-[#718096]">Real database coordinates rendered on OpenStreetMap via Leaflet.js</p>
                            </div>
                            @if($shipment->currentLocation)
                                <span class="rounded-md bg-[#E8F9F8] px-2.5 py-1 font-mono text-xs font-semibold text-[#117A78]">
                                    Current: {{ $shipment->currentLocation->code }}
                                </span>
                            @endif
                        </div>
                        <div id="public-shipment-map" class="h-[380px] w-full overflow-hidden rounded-lg border border-slate-200"></div>
                    </div>

                    @if($weather)
                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-sm font-bold text-[#10243A]">Checkpoint Weather Observation</h3>
                                    <p class="text-xs text-[#718096]">Observational atmospheric data at current/destination coordinates (not causal delay proof).</p>
                                </div>
                                @if($weather['available'])
                                    <div class="flex items-center gap-4 text-xs">
                                        <span class="font-mono font-bold text-[#10243A]">{{ $weather['temperature_c'] }}&deg;C</span>
                                        <span class="text-[#718096]">{{ $weather['condition'] }}</span>
                                        <span class="text-[#718096]">Wind {{ $weather['wind_speed_kmh'] }} km/h</span>
                                    </div>
                                @else
                                    <span class="text-xs text-amber-600">{{ $weather['condition'] }}</span>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Timeline -->
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-5">
                    <h2 class="text-sm font-bold text-[#10243A]">Chronological Tracking Timeline</h2>
                    <p class="mt-0.5 text-xs text-[#718096]">Immutable milestone and exception history</p>

                    <div class="mt-5 space-y-5">
                        @forelse($shipment->trackingEvents as $event)
                            @php
                                $isLatest = $loop->last;
                            @endphp
                            <div class="relative flex gap-3.5 pl-1">
                                @if(!$loop->last)
                                    <div class="absolute left-[13px] top-7 bottom-[-20px] w-0.5 bg-slate-200"></div>
                                @endif
                                <div class="relative z-10 flex h-6 w-6 shrink-0 items-center justify-center rounded-full border-2 {{ $event->is_exception ? 'border-red-500 bg-red-50 text-red-600' : ($isLatest ? 'border-[#22B8B5] bg-[#E8F9F8] text-[#117A78]' : 'border-emerald-500 bg-emerald-50 text-emerald-600') }}">
                                    @if($event->is_exception)
                                        <span class="text-[10px] font-bold">!</span>
                                    @elseif($isLatest)
                                        <span class="h-2 w-2 rounded-full bg-[#22B8B5]"></span>
                                    @else
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    @endif
                                </div>
                                <div class="flex-1 rounded-lg border {{ $event->is_exception ? 'border-red-200 bg-red-50/40' : ($isLatest ? 'border-[#22B8B5]/40 bg-[#F3F7FA]' : 'border-slate-100 bg-white') }} p-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-[#10243A]">
                                            {{ str_replace('_', ' ', $event->event_type) }}
                                            @if($event->shipment_status)
                                                &middot; <span class="text-[#22B8B5]">{{ str_replace('_', ' ', $event->shipment_status) }}</span>
                                            @endif
                                        </span>
                                        <span class="font-mono text-[11px] text-[#718096]">{{ $event->event_timestamp->format('d M Y H:i') }}</span>
                                    </div>
                                    <p class="mt-1 text-xs font-medium text-[#172F4A]">{{ $event->location_name }}</p>
                                    <p class="mt-1 text-xs text-[#718096]">{{ $event->description }}</p>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-[#718096]">No tracking events recorded yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif
    </main>
</div>
@endsection

@if($shipment)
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
                'description' => 'Scheduled departure terminal',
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

    window.PortivaMap.init('public-shipment-map', {
        tileUrl: @json($mapTileUrl),
        attribution: @json($mapAttribution),
        isDelivered: @json($shipment->isDelivered()),
        points: @json($mapPoints),
    });
});
</script>
@endpush
@endif
