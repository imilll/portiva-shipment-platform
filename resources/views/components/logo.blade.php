@props(['dark' => false, 'size' => 'md'])

@php
    $iconClass = $size === 'lg' ? 'h-10 w-10' : ($size === 'sm' ? 'h-7 w-7' : 'h-8 w-8');
    $textClass = $size === 'lg' ? 'text-xl' : ($size === 'sm' ? 'text-base' : 'text-lg');
    $subClass = $size === 'lg' ? 'text-[11px]' : 'text-[9px]';
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 select-none']) }}>
    <svg class="{{ $iconClass }} shrink-0" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <rect x="2" y="2" width="36" height="36" rx="9" fill="{{ $dark ? '#172F4A' : '#10243A' }}" stroke="#22B8B5" stroke-width="1.5"/>
        <path d="M11 26.5L17.5 14L24 21.5L29.5 13" stroke="#22B8B5" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
        <circle cx="11" cy="26.5" r="2.2" fill="#FFFFFF"/>
        <circle cx="17.5" cy="14" r="2" fill="#22B8B5"/>
        <circle cx="24" cy="21.5" r="2" fill="#22B8B5"/>
        <circle cx="29.5" cy="13" r="2.5" fill="#10B981" stroke="#FFFFFF" stroke-width="1"/>
        <path d="M10 30H30" stroke="#475569" stroke-width="1.2" stroke-linecap="round" stroke-dasharray="2 2.5"/>
    </svg>
    <div class="leading-none">
        <span class="{{ $textClass }} font-bold tracking-tight {{ $dark ? 'text-white' : 'text-[#10243A]' }}">PORTIVA</span>
        <span class="block {{ $subClass }} font-semibold uppercase tracking-[0.18em] text-[#22B8B5] mt-0.5">Shipment Intelligence</span>
    </div>
</div>
