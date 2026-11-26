@props(['status'])

@php
    $styles = match ($status) {
        'CREATED' => 'bg-slate-100 text-slate-700 border-slate-200',
        'BOOKED' => 'bg-blue-50 text-blue-700 border-blue-200',
        'PICKED_UP' => 'bg-amber-50 text-amber-700 border-amber-200',
        'IN_TRANSIT' => 'bg-[#E8F9F8] text-[#117A78] border-[#22B8B5]/40',
        'DELIVERED' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        default => 'bg-slate-100 text-slate-700 border-slate-200',
    };

    $dot = match ($status) {
        'CREATED' => 'bg-slate-400',
        'BOOKED' => 'bg-blue-500',
        'PICKED_UP' => 'bg-amber-500',
        'IN_TRANSIT' => 'bg-[#22B8B5]',
        'DELIVERED' => 'bg-emerald-500',
        default => 'bg-slate-400',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold tracking-wide {$styles}"]) }}>
    <span class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>
    {{ str_replace('_', ' ', $status) }}
</span>
