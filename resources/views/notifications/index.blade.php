@extends('layouts.app')

@section('title', 'Notifications')
@section('page-title', 'Notification Center')
@section('page-subtitle', 'Shipment milestones, delay alerts, and exception updates')

@section('content')
<div class="mb-4 flex items-center justify-between rounded-xl border border-slate-200 bg-white px-5 py-3.5 shadow-xs">
    <p class="text-xs text-[#718096]">Showing notifications assigned to <strong class="text-[#10243A]">{{ auth()->user()->name }}</strong></p>
    <form action="{{ route('notifications.read-all') }}" method="POST">
        @csrf
        <button type="submit" class="rounded-lg bg-[#10243A] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#172F4A]">
            Mark All Read
        </button>
    </form>
</div>

<div class="space-y-3">
    @forelse($notifications as $n)
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border {{ $n->is_read ? 'border-slate-200 bg-white' : 'border-[#22B8B5]/50 bg-[#E8F9F8]/40' }} p-4 shadow-xs">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    @if(!$n->is_read)
                        <span class="h-2 w-2 rounded-full bg-[#22B8B5]"></span>
                    @endif
                    <span class="rounded px-2 py-0.5 text-[10px] font-bold uppercase {{ $n->severity === 'CRITICAL' ? 'bg-red-100 text-red-700' : ($n->severity === 'WARNING' ? 'bg-amber-100 text-amber-700' : ($n->severity === 'SUCCESS' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700')) }}">
                        {{ $n->severity }}
                    </span>
                    <h3 class="text-sm font-bold text-[#10243A]">{{ $n->title }}</h3>
                    <span class="font-mono text-[11px] text-[#718096]">{{ $n->created_at->diffForHumans() }}</span>
                </div>
                <p class="mt-1 text-xs text-[#172F4A]">{{ $n->message }}</p>
            </div>
            <div class="flex items-center gap-2">
                @if($n->action_url)
                    <a href="{{ $n->action_url }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-[#10243A] hover:border-[#22B8B5]">
                        View Shipment
                    </a>
                @endif
                @if(!$n->is_read)
                    <form action="{{ route('notifications.read', $n) }}" method="POST">
                        @csrf
                        <button type="submit" class="rounded-lg bg-[#22B8B5] px-3 py-1.5 text-xs font-semibold text-[#10243A]">
                            Mark Read
                        </button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <div class="rounded-xl border border-slate-200 bg-white p-10 text-center">
            <p class="text-sm font-semibold text-[#10243A]">No notifications</p>
            <p class="mt-1 text-xs text-[#718096]">You are all caught up on operational updates.</p>
        </div>
    @endforelse
</div>

@if($notifications->hasPages())
    <div class="mt-5">{{ $notifications->links() }}</div>
@endif
@endsection
