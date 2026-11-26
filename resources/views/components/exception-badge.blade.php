@props(['value', 'kind' => 'severity'])

@php
    $classes = match ($value) {
        'CRITICAL', 'HIGH' => 'bg-red-50 text-red-700 border-red-200',
        'MEDIUM', 'INVESTIGATING' => 'bg-amber-50 text-amber-700 border-amber-200',
        'OPEN' => 'bg-rose-50 text-rose-700 border-rose-200',
        'LOW' => 'bg-sky-50 text-sky-700 border-sky-200',
        'RESOLVED' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        default => 'bg-slate-100 text-slate-700 border-slate-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-semibold {$classes}"]) }}>
    {{ str_replace('_', ' ', $value) }}
</span>
