@extends('layouts.app')

@section('title', 'Users & Roles')
@section('page-title', 'User & Role Governance')
@section('page-subtitle', 'Provision accounts and enforce role-based access permissions')

@section('content')
<div class="grid gap-6 lg:grid-cols-12">
    <div class="lg:col-span-8">
        <div class="mb-4 rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <form action="{{ route('admin.users.index') }}" method="GET" class="flex flex-wrap gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, email, company..."
                       class="flex-1 rounded-lg border border-slate-200 px-3 py-2 text-xs">
                <select name="role" class="rounded-lg border border-slate-200 px-3 py-2 text-xs">
                    <option value="">All Roles</option>
                    @foreach($roles as $r)
                        <option value="{{ $r }}" @selected(request('role') === $r)>{{ ucfirst($r) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg bg-[#10243A] px-4 py-2 text-xs font-semibold text-white">Filter</button>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-slate-200 bg-[#F3F7FA] text-[11px] font-semibold uppercase tracking-wider text-[#718096]">
                        <tr>
                            <th class="px-4 py-3">User</th>
                            <th class="px-4 py-3">Company</th>
                            <th class="px-4 py-3">Role &amp; Status</th>
                            <th class="px-4 py-3 text-right">Update</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($users as $u)
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-[#10243A]">{{ $u->name }}</p>
                                    <p class="font-mono text-[11px] text-[#718096]">{{ $u->email }}</p>
                                </td>
                                <td class="px-4 py-3 text-[#172F4A]">{{ $u->company_name ?? '-' }}</td>
                                <td class="px-4 py-3" colspan="2">
                                    <form action="{{ route('admin.users.update', $u) }}" method="POST" class="flex flex-wrap items-center justify-end gap-2">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="name" value="{{ $u->name }}">
                                        <input type="hidden" name="email" value="{{ $u->email }}">
                                        <input type="hidden" name="company_name" value="{{ $u->company_name }}">
                                        <input type="hidden" name="phone" value="{{ $u->phone }}">
                                        <select name="role" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                            @foreach($roles as $r)
                                                <option value="{{ $r }}" @selected($u->role === $r)>{{ ucfirst($r) }}</option>
                                            @endforeach
                                        </select>
                                        <label class="inline-flex items-center gap-1 text-[11px]">
                                            <input type="checkbox" name="is_active" value="1" @checked($u->is_active)>
                                            Active
                                        </label>
                                        <button type="submit" class="rounded bg-[#10243A] px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-[#172F4A]">Save</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($users->hasPages())
                <div class="border-t border-slate-200 px-4 py-3">{{ $users->links() }}</div>
            @endif
        </div>
    </div>

    <div class="lg:col-span-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-sm font-bold text-[#10243A]">Create User Account</h2>
            <form action="{{ route('admin.users.store') }}" method="POST" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-[#172F4A]">Full Name *</label>
                    <input type="text" name="name" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#172F4A]">Email *</label>
                    <input type="email" name="email" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#172F4A]">Role *</label>
                    <select name="role" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                        @foreach($roles as $r)
                            <option value="{{ $r }}">{{ ucfirst($r) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#172F4A]">Company Name</label>
                    <input type="text" name="company_name" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#172F4A]">Temporary Password *</label>
                    <input type="password" name="password" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <input type="hidden" name="is_active" value="1">
                <button type="submit" class="w-full rounded-lg bg-[#10243A] px-4 py-2.5 text-xs font-semibold text-white hover:bg-[#172F4A]">
                    Provision User
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
