@extends('layouts.app')

@section('title', 'Delay & System Configuration')
@section('page-title', 'Delay Thresholds & System Configuration')
@section('page-subtitle', 'Configure deterministic ETA variance rules used across all shipments')

@section('content')
<div class="grid gap-6 lg:grid-cols-12">
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs lg:col-span-7">
        <h2 class="text-sm font-bold text-[#10243A]">Delay Severity Threshold Rules</h2>
        <p class="mt-1 text-xs text-[#718096]">Updating these thresholds immediately recalculates delay flags and severities for all active shipments.</p>

        <form action="{{ route('admin.settings.update') }}" method="POST" class="mt-5 space-y-4">
            @csrf
            @method('PUT')

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="block text-xs font-semibold text-[#172F4A]">Grace Window (Minutes)</label>
                    <input type="number" min="0" max="1440" name="grace_minutes" value="{{ old('grace_minutes', $setting->grace_minutes) }}" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs">
                    <p class="mt-1 text-[11px] text-[#718096]">Variance within grace is not flagged delayed.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#172F4A]">LOW Severity Max (Hours)</label>
                    <input type="number" step="0.5" min="0.5" max="168" name="low_max_hours" value="{{ old('low_max_hours', $setting->low_max_hours) }}" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs">
                    <p class="mt-1 text-[11px] text-[#718096]">Up to this duration = LOW.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#172F4A]">MEDIUM Severity Max (Hours)</label>
                    <input type="number" step="0.5" min="1" max="720" name="medium_max_hours" value="{{ old('medium_max_hours', $setting->medium_max_hours) }}" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs">
                    <p class="mt-1 text-[11px] text-[#718096]">Above this duration = HIGH.</p>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#172F4A]">Default System Timezone</label>
                <select name="default_timezone" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    @foreach($timezones as $tz)
                        <option value="{{ $tz }}" @selected(old('default_timezone', $setting->default_timezone) === $tz)>{{ $tz }}</option>
                    @endforeach
                </select>
            </div>

            <label class="flex items-center gap-2 text-xs text-[#172F4A]">
                <input type="checkbox" name="auto_flag_delay" value="1" @checked(old('auto_flag_delay', $setting->auto_flag_delay)) class="rounded border-slate-300 text-[#22B8B5]">
                Automatically dispatch delay notifications when ETA exceeds expected arrival
            </label>

            <button type="submit" class="rounded-lg bg-[#10243A] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#172F4A]">
                Save &amp; Recalculate Active Shipments
            </button>
        </form>
    </div>

    <div class="rounded-xl border border-slate-200 bg-[#10243A] p-6 text-white lg:col-span-5">
        <h3 class="text-sm font-bold text-[#22B8B5]">Current Evaluation Formula</h3>
        <div class="mt-4 space-y-3 text-xs text-slate-300">
            <p><strong class="text-white">On Schedule:</strong> ETA &minus; Expected Arrival &le; {{ $setting->grace_minutes }} min</p>
            <p><strong class="text-yellow-300">LOW Delay:</strong> &gt; {{ $setting->grace_minutes }}m up to {{ $setting->low_max_hours }} hours</p>
            <p><strong class="text-amber-300">MEDIUM Delay:</strong> &gt; {{ $setting->low_max_hours }}h up to {{ $setting->medium_max_hours }} hours</p>
            <p><strong class="text-red-300">HIGH Delay:</strong> &gt; {{ $setting->medium_max_hours }} hours</p>
        </div>
        <div class="mt-6 rounded-lg border border-white/10 bg-white/5 p-3 text-[11px] text-slate-300">
            Every shipment stores a JSON snapshot of the threshold values used at calculation time for auditability.
        </div>
    </div>
</div>
@endsection
