@extends('layouts.app')

@section('title', 'Audit Logs')
@section('page-title', 'System Audit Trail')
@section('page-subtitle', 'Immutable record of shipment mutations, status transitions, exceptions, and administrative actions')

@section('content')
<div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
    <form action="{{ route('admin.audit-logs') }}" method="GET" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
        <div>
            <label class="block text-[10px] font-semibold uppercase text-[#718096]">Search</label>
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Action or entity..." class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs">
        </div>
        <div>
            <label class="block text-[10px] font-semibold uppercase text-[#718096]">Action</label>
            <select name="action" class="mt-1 w-full rounded-lg border border-slate-200 px-2.5 py-2 text-xs">
                <option value="">All Actions</option>
                @foreach($actions as $act)
                    <option value="{{ $act }}" @selected(($filters['action'] ?? '') === $act)>{{ $act }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[10px] font-semibold uppercase text-[#718096]">Entity</label>
            <select name="entity_type" class="mt-1 w-full rounded-lg border border-slate-200 px-2.5 py-2 text-xs">
                <option value="">All Entities</option>
                @foreach($entityTypes as $et)
                    <option value="{{ $et }}" @selected(($filters['entity_type'] ?? '') === $et)>{{ $et }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[10px] font-semibold uppercase text-[#718096]">Actor</label>
            <select name="user_id" class="mt-1 w-full rounded-lg border border-slate-200 px-2.5 py-2 text-xs">
                <option value="">All Users</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" @selected((string)($filters['user_id'] ?? '') === (string)$u->id)>{{ $u->name }} ({{ $u->role }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[10px] font-semibold uppercase text-[#718096]">Date From</label>
            <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="mt-1 w-full rounded-lg border border-slate-200 px-2.5 py-2 text-xs">
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="flex-1 rounded-lg bg-[#10243A] px-3 py-2 text-xs font-semibold text-white">Filter</button>
            <a href="{{ route('admin.audit-logs') }}" class="rounded-lg border border-slate-200 px-3 py-2 text-xs text-[#718096]">Reset</a>
        </div>
    </form>
</div>

<div class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-slate-200 bg-[#F3F7FA] text-[11px] font-semibold uppercase tracking-wider text-[#718096]">
                <tr>
                    <th class="px-4 py-3">Timestamp</th>
                    <th class="px-4 py-3">Actor</th>
                    <th class="px-4 py-3">Action</th>
                    <th class="px-4 py-3">Entity</th>
                    <th class="px-4 py-3">Changes</th>
                    <th class="px-4 py-3">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($logs as $log)
                    <tr>
                        <td class="px-4 py-3 font-mono text-[11px] text-[#718096]">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                        <td class="px-4 py-3">
                            <span class="font-semibold text-[#10243A]">{{ $log->user->name ?? 'System' }}</span>
                            @if($log->user)
                                <span class="block text-[10px] text-[#718096]">{{ $log->user->role }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 font-mono font-semibold text-[#172F4A]">{{ $log->action }}</td>
                        <td class="px-4 py-3">
                            <span class="font-semibold text-[#10243A]">{{ $log->entity_type }}</span>
                            @if($log->entity_label)
                                <span class="block font-mono text-[11px] text-[#22B8B5]">{{ $log->entity_label }}</span>
                            @endif
                        </td>
                        <td class="max-w-xs px-4 py-3 font-mono text-[10px] text-[#718096]">
                            @if($log->new_values)
                                <div class="truncate">{{ json_encode($log->new_values) }}</div>
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-4 py-3 font-mono text-[11px] text-[#718096]">{{ $log->ip_address ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-[#718096]">No audit log entries match your filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())
        <div class="border-t border-slate-200 px-4 py-3">{{ $logs->links() }}</div>
    @endif
</div>
@endsection
