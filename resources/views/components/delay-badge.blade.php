@props(['shipment'])

@php
    $etaService = app(\App\Services\EtaService::class);
@endphp

@if($shipment->is_delayed)
    @php
        $badgeClass = match ($shipment->delay_severity) {
            'HIGH' => 'bg-red-50 text-red-700 border-red-200',
            'MEDIUM' => 'bg-amber-50 text-amber-700 border-amber-200',
            default => 'bg-yellow-50 text-yellow-700 border-yellow-200',
        };
        $duration = $etaService->formatDuration((int) $shipment->delay_minutes);
    @endphp
    <span class="inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[11px] font-semibold {{ $badgeClass }}">
        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        DELAYED +{{ $duration }} ({{ $shipment->delay_severity }})
    </span>
@else
    <span class="inline-flex items-center gap-1 rounded-md border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">
        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
        </svg>
        ON SCHEDULE
    </span>
@endif
