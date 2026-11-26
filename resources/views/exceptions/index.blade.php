@extends('layouts.app')

@section('title', 'Exceptions')
@section('page-title', 'Shipment Exception Management')
@section('page-subtitle', 'Monitor, investigate, and resolve operational disruptions across shipments')

@section('content')
<!-- Filter Bar -->
<div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
    <form action="{{ route('exceptions.index') }}" method="GET" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
        <div>
            <label class="block text-[10px] font-semibold uppercase text-[#718096]">Search</label>
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Shipment # or description..."
                   class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-[#22B8B5] focus:outline-none">
        </div>

        <div>
            <label class="block text-[10px] font-semibold uppercase text-[#718096]">Type</label>
            <select name="exception_type" class="mt-1 w-full rounded-lg border border-slate-200 px-2.5 py-2 text-xs">
                <option value="">All Types</option>
                @foreach($types as $type)
                    <option value="{{ $type }}" @selected(($filters['exception_type'] ?? '') === $type)>{{ str_replace('_', ' ', $type) }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[10px] font-semibold uppercase text-[#718096]">Severity</label>
            <select name="severity" class="mt-1 w-full rounded-lg border border-slate-200 px-2.5 py-2 text-xs">
                <option value="">All Severities</option>
                @foreach($severities as $sev)
                    <option value="{{ $sev }}" @selected(($filters['severity'] ?? '') === $sev)>{{ $sev }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[10px] font-semibold uppercase text-[#718096]">Status</label>
            <select name="status" class="mt-1 w-full rounded-lg border border-slate-200 px-2.5 py-2 text-xs">
                <option value="">All Statuses</option>
                @foreach($statuses as $st)
                    <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[10px] font-semibold uppercase text-[#718096]">Shipment</label>
            <select name="shipment_id" class="mt-1 w-full rounded-lg border border-slate-200 px-2.5 py-2 text-xs">
                <option value="">All Shipments</option>
                @foreach($shipments as $s)
                    <option value="{{ $s->id }}" @selected((string)($filters['shipment_id'] ?? '') === (string)$s->id)>{{ $s->shipment_number }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-end gap-2">
            <button type="submit" class="flex-1 rounded-lg bg-[#10243A] px-3 py-2 text-xs font-semibold text-white hover:bg-[#172F4A]">Filter</button>
            <a href="{{ route('exceptions.index') }}" class="rounded-lg border border-slate-200 px-3 py-2 text-xs text-[#718096] hover:bg-slate-50">Reset</a>
        </div>
    </form>
</div>

<!-- Exceptions Table -->
<div class="mt-5 space-y-4">
    @forelse($exceptions as $ex)
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('shipments.show', $ex->shipment) }}" class="font-mono text-sm font-bold text-[#10243A] hover:text-[#22B8B5]">
                            {{ $ex->shipment->shipment_number }}
                        </a>
                        <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-[#172F4A]">
                            {{ str_replace('_', ' ', $ex->exception_type) }}
                        </span>
                        <x-exception-badge :value="$ex->severity" />
                        <x-exception-badge :value="$ex->status" />
                    </div>
                    <p class="mt-2 text-xs text-[#172F4A]">{{ $ex->description }}</p>
                    <p class="mt-1.5 text-[11px] text-[#718096]">
                        Detected: <span class="font-mono">{{ $ex->detected_at->format('d M Y H:i') }}</span>
                        @if($ex->reporter) &middot; Reported by {{ $ex->reporter->name }} @endif
                        @if($ex->resolved_at) &middot; Resolved <span class="font-mono">{{ $ex->resolved_at->format('d M Y H:i') }}</span> @endif
                    </p>
                    @if($ex->resolution_notes)
                        <p class="mt-2 rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-800">
                            <strong>Resolution Notes:</strong> {{ $ex->resolution_notes }}
                        </p>
                    @endif
                </div>

                @if(auth()->user()->hasRole('admin', 'operator'))
                    <form action="{{ route('exceptions.update', $ex) }}" method="POST" class="w-full max-w-md rounded-lg border border-slate-200 bg-[#F3F7FA] p-3 text-xs">
                        @csrf
                        @method('PATCH')
                        <div class="grid gap-2 sm:grid-cols-2">
                            <div>
                                <label class="block text-[10px] font-semibold uppercase text-[#718096]">Status</label>
                                <select name="status" class="mt-1 w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-xs">
                                    @foreach($statuses as $st)
                                        <option value="{{ $st }}" @selected($ex->status === $st)>{{ $st }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-semibold uppercase text-[#718096]">Assignee</label>
                                <select name="assigned_to" class="mt-1 w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-xs">
                                    <option value="">Unassigned</option>
                                    @foreach($operators as $op)
                                        <option value="{{ $op->id }}" @selected((int)$ex->assigned_to === (int)$op->id)>{{ $op->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="mt-2">
                            <input type="text" name="resolution_notes" value="{{ $ex->resolution_notes }}" placeholder="Resolution or investigation notes..."
                                   class="w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                        </div>
                        <button type="submit" class="mt-2 w-full rounded bg-[#10243A] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#172F4A]">
                            Update Exception
                        </button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <div class="rounded-xl border border-slate-200 bg-white p-10 text-center">
            <p class="text-sm font-semibold text-[#10243A]">No exceptions found</p>
            <p class="mt-1 text-xs text-[#718096]">No operational disruptions match the selected filters.</p>
        </div>
    @endforelse
</div>

@if($exceptions->hasPages())
    <div class="mt-5">{{ $exceptions->links() }}</div>
@endif
@endsection
