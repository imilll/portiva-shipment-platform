@extends('layouts.app')

@section('title', 'Carriers')
@section('page-title', 'Carrier Network')
@section('page-subtitle', 'Contracted ocean, air, road, and multimodal freight carriers')

@section('content')
<div class="grid gap-6 lg:grid-cols-12">
    <div class="{{ auth()->user()->isAdmin() ? 'lg:col-span-8' : 'lg:col-span-12' }}">
        <div class="mb-4 rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <form action="{{ route('carriers.index') }}" method="GET" class="flex flex-wrap gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search carrier name or code..."
                       class="flex-1 rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-[#22B8B5] focus:outline-none">
                <select name="service_type" class="rounded-lg border border-slate-200 px-3 py-2 text-xs">
                    <option value="">All Service Types</option>
                    @foreach($serviceTypes as $st)
                        <option value="{{ $st }}" @selected(request('service_type') === $st)>{{ $st }}</option>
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
                            <th class="px-4 py-3">Carrier</th>
                            <th class="px-4 py-3">Code</th>
                            <th class="px-4 py-3">Service</th>
                            <th class="px-4 py-3">Shipments</th>
                            <th class="px-4 py-3">Status</th>
                            @if(auth()->user()->isAdmin())
                                <th class="px-4 py-3 text-right">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($carriers as $carrier)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-[#10243A]">{{ $carrier->name }}</p>
                                    <p class="text-[11px] text-[#718096]">{{ $carrier->contact_email ?? $carrier->contact_phone ?? 'No contact info' }}</p>
                                </td>
                                <td class="px-4 py-3 font-mono font-semibold text-[#172F4A]">{{ $carrier->code }}</td>
                                <td class="px-4 py-3"><span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-[10px] font-semibold">{{ $carrier->service_type }}</span></td>
                                <td class="px-4 py-3 font-mono">{{ $carrier->shipments_count }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $carrier->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $carrier->is_active ? 'ACTIVE' : 'INACTIVE' }}
                                    </span>
                                </td>
                                @if(auth()->user()->isAdmin())
                                    <td class="px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                    class="edit-carrier-btn rounded border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-[#10243A] hover:border-[#22B8B5] hover:text-[#117A78]"
                                                    data-action="{{ route('carriers.update', $carrier) }}"
                                                    data-name="{{ $carrier->name }}"
                                                    data-code="{{ $carrier->code }}"
                                                    data-service-type="{{ $carrier->service_type }}"
                                                    data-email="{{ $carrier->contact_email }}"
                                                    data-phone="{{ $carrier->contact_phone }}"
                                                    data-website="{{ $carrier->website }}"
                                                    data-active="{{ $carrier->is_active ? '1' : '0' }}">
                                                Edit
                                            </button>
                                            <form action="{{ route('carriers.update', $carrier) }}" method="POST" class="inline">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="name" value="{{ $carrier->name }}">
                                                <input type="hidden" name="code" value="{{ $carrier->code }}">
                                                <input type="hidden" name="service_type" value="{{ $carrier->service_type }}">
                                                <input type="hidden" name="contact_email" value="{{ $carrier->contact_email }}">
                                                <input type="hidden" name="contact_phone" value="{{ $carrier->contact_phone }}">
                                                <input type="hidden" name="website" value="{{ $carrier->website }}">
                                                <input type="hidden" name="is_active" value="{{ $carrier->is_active ? 0 : 1 }}">
                                                <button type="submit" class="rounded border border-slate-200 px-2 py-1 text-[11px] font-medium hover:bg-slate-50">
                                                    {{ $carrier->is_active ? 'Deactivate' : 'Activate' }}
                                                </button>
                                            </form>
                                            @if($carrier->shipments_count === 0)
                                                <form action="{{ route('carriers.destroy', $carrier) }}" method="POST" class="inline" onsubmit="return confirm('Delete carrier {{ $carrier->code }}?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="rounded border border-red-200 px-2 py-1 text-[11px] font-medium text-red-600 hover:bg-red-50">Delete</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ auth()->user()->isAdmin() ? 6 : 5 }}" class="px-4 py-8 text-center text-[#718096]">No carriers found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($carriers->hasPages())
                <div class="border-t border-slate-200 px-4 py-3">{{ $carriers->links() }}</div>
            @endif
        </div>
    </div>

    @if(auth()->user()->isAdmin())
        <div class="lg:col-span-4">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="text-sm font-bold text-[#10243A]">Add Carrier</h2>
                <form action="{{ route('carriers.store') }}" method="POST" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-[#172F4A]">Carrier Name *</label>
                        <input type="text" name="name" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-[#172F4A]">Code *</label>
                            <input type="text" name="code" required placeholder="CMA-CGM" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#172F4A]">Service Type *</label>
                            <select name="service_type" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                                @foreach($serviceTypes as $st)
                                    <option value="{{ $st }}">{{ $st }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#172F4A]">Contact Email</label>
                        <input type="email" name="contact_email" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#172F4A]">Contact Phone</label>
                        <input type="text" name="contact_phone" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#172F4A]">Website</label>
                        <input type="url" name="website" placeholder="https://..." class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs text-[#172F4A]">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-[#22B8B5]">
                        Active carrier
                    </label>
                    <button type="submit" class="w-full rounded-lg bg-[#10243A] px-4 py-2.5 text-xs font-semibold text-white hover:bg-[#172F4A]">
                        Register Carrier
                    </button>
                </form>
            </div>
        </div>

        <!-- Edit Carrier Modal -->
        <div id="edit-carrier-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-[#0B1929]/60 p-4 backdrop-blur-xs">
            <div class="w-full max-w-lg rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-sm font-bold text-[#10243A]">Edit Carrier</h3>
                        <p class="text-xs text-[#718096]">Update carrier details, service mode, and status</p>
                    </div>
                    <button type="button" id="close-carrier-modal" class="rounded-lg p-1.5 text-[#718096] hover:bg-slate-100 hover:text-[#10243A]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form id="edit-carrier-form" method="POST" class="mt-4 space-y-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold text-[#172F4A]">Carrier Name *</label>
                        <input id="edit_carrier_name" type="text" name="name" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-[#172F4A]">Code *</label>
                            <input id="edit_carrier_code" type="text" name="code" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#172F4A]">Service Type *</label>
                            <select id="edit_carrier_service_type" name="service_type" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                                @foreach($serviceTypes as $st)
                                    <option value="{{ $st }}">{{ $st }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-[#172F4A]">Contact Email</label>
                            <input id="edit_carrier_email" type="email" name="contact_email" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#172F4A]">Contact Phone</label>
                            <input id="edit_carrier_phone" type="text" name="contact_phone" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#172F4A]">Website</label>
                        <input id="edit_carrier_website" type="url" name="website" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs text-[#172F4A]">
                        <input id="edit_carrier_active" type="checkbox" name="is_active" value="1" class="rounded border-slate-300 text-[#22B8B5]">
                        Active carrier
                    </label>
                    <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                        <button type="button" id="cancel-carrier-modal" class="rounded-lg border border-slate-200 px-4 py-2 text-xs font-medium text-[#718096] hover:bg-slate-50">Cancel</button>
                        <button type="submit" class="rounded-lg bg-[#10243A] px-4 py-2 text-xs font-semibold text-white hover:bg-[#172F4A]">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection

@if(auth()->user()->isAdmin())
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('edit-carrier-modal');
    const form = document.getElementById('edit-carrier-form');
    if (!modal || !form) return;

    const closeModal = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    };

    document.querySelectorAll('.edit-carrier-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            form.action = btn.dataset.action;
            document.getElementById('edit_carrier_name').value = btn.dataset.name || '';
            document.getElementById('edit_carrier_code').value = btn.dataset.code || '';
            document.getElementById('edit_carrier_service_type').value = btn.dataset.serviceType || 'OCEAN';
            document.getElementById('edit_carrier_email').value = btn.dataset.email || '';
            document.getElementById('edit_carrier_phone').value = btn.dataset.phone || '';
            document.getElementById('edit_carrier_website').value = btn.dataset.website || '';
            document.getElementById('edit_carrier_active').checked = btn.dataset.active === '1';

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        });
    });

    document.getElementById('close-carrier-modal')?.addEventListener('click', closeModal);
    document.getElementById('cancel-carrier-modal')?.addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });
});
</script>
@endpush
@endif
