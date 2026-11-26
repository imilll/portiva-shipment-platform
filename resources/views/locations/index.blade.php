@extends('layouts.app')

@section('title', 'Locations & Ports')
@section('page-title', 'Locations, Ports & Logistics Hubs')
@section('page-subtitle', 'Geocoded origin, destination, and transit facilities')

@section('content')
<div class="grid gap-6 lg:grid-cols-12">
    <div class="{{ auth()->user()->isAdmin() ? 'lg:col-span-8' : 'lg:col-span-12' }}">
        <div class="mb-4 rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <form action="{{ route('locations.index') }}" method="GET" class="flex flex-wrap gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search code, city, country, facility..."
                       class="flex-1 rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-[#22B8B5] focus:outline-none">
                <select name="type" class="rounded-lg border border-slate-200 px-3 py-2 text-xs">
                    <option value="">All Facility Types</option>
                    @foreach($types as $t)
                        <option value="{{ $t }}" @selected(request('type') === $t)>{{ $t }}</option>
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
                            <th class="px-4 py-3">Facility</th>
                            <th class="px-4 py-3">Code</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3">City / Country</th>
                            <th class="px-4 py-3">Coordinates</th>
                            @if(auth()->user()->isAdmin())
                                <th class="px-4 py-3 text-right">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($locations as $loc)
                            @php
                                $inUse = ($loc->origin_shipments_count + $loc->destination_shipments_count) > 0;
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <p class="font-semibold text-[#10243A]">{{ $loc->name }}</p>
                                        @if(!$loc->is_active)
                                            <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-500">INACTIVE</span>
                                        @endif
                                    </div>
                                    @if($loc->address)
                                        <p class="text-[11px] text-[#718096]">{{ $loc->address }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-mono font-bold text-[#172F4A]">{{ $loc->code }}</td>
                                <td class="px-4 py-3"><span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-[10px] font-semibold">{{ $loc->type }}</span></td>
                                <td class="px-4 py-3">{{ $loc->city }}, {{ $loc->country }}</td>
                                <td class="px-4 py-3 font-mono text-[11px]">
                                    @if($loc->hasCoordinates())
                                        <span class="text-emerald-700">{{ number_format($loc->latitude, 4) }}, {{ number_format($loc->longitude, 4) }}</span>
                                    @else
                                        <span class="text-amber-600">Not geocoded</span>
                                    @endif
                                </td>
                                @if(auth()->user()->isAdmin())
                                    <td class="px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                    class="edit-location-btn rounded border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-[#10243A] hover:border-[#22B8B5] hover:text-[#117A78]"
                                                    data-action="{{ route('locations.update', $loc) }}"
                                                    data-name="{{ $loc->name }}"
                                                    data-code="{{ $loc->code }}"
                                                    data-type="{{ $loc->type }}"
                                                    data-address="{{ $loc->address }}"
                                                    data-city="{{ $loc->city }}"
                                                    data-country="{{ $loc->country }}"
                                                    data-latitude="{{ $loc->latitude }}"
                                                    data-longitude="{{ $loc->longitude }}"
                                                    data-timezone="{{ $loc->timezone }}"
                                                    data-active="{{ $loc->is_active ? '1' : '0' }}">
                                                Edit
                                            </button>
                                            @if(!$inUse)
                                                <form action="{{ route('locations.destroy', $loc) }}" method="POST" class="inline" onsubmit="return confirm('Delete location {{ $loc->code }}?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="rounded border border-red-200 px-2.5 py-1 text-[11px] font-medium text-red-600 hover:bg-red-50">
                                                        Delete
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ auth()->user()->isAdmin() ? 6 : 5 }}" class="px-4 py-8 text-center text-[#718096]">No locations found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($locations->hasPages())
                <div class="border-t border-slate-200 px-4 py-3">{{ $locations->links() }}</div>
            @endif
        </div>
    </div>

    @if(auth()->user()->isAdmin())
        <div class="lg:col-span-4">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="text-sm font-bold text-[#10243A]">Add Location / Terminal</h2>
                <p class="mt-0.5 text-xs text-[#718096]">Resolve coordinates automatically via Geocoding API or enter manually.</p>
                <form action="{{ route('locations.store') }}" method="POST" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-[#172F4A]">Facility Name *</label>
                        <input id="loc_name" type="text" name="name" required placeholder="Port of Busan" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-[#172F4A]">UN/LOCODE *</label>
                            <input type="text" name="code" required placeholder="KRPUS" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#172F4A]">Type *</label>
                            <select name="type" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                                @foreach($types as $t)
                                    <option value="{{ $t }}">{{ $t }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-[#172F4A]">City *</label>
                            <input id="loc_city" type="text" name="city" required placeholder="Busan" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#172F4A]">Country *</label>
                            <input id="loc_country" type="text" name="country" required placeholder="South Korea" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#172F4A]">Street Address</label>
                        <input type="text" name="address" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>

                    <div class="rounded-lg border border-slate-200 bg-[#F3F7FA] p-3">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-semibold text-[#172F4A]">Coordinates</span>
                            <button id="geocode-lookup-btn" type="button" data-url="{{ route('locations.geocode') }}"
                                    class="rounded bg-[#22B8B5] px-2.5 py-1 text-[11px] font-bold text-[#10243A] hover:bg-[#1ea6a3]">
                                Lookup via Geocoder
                            </button>
                        </div>
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            <input id="loc_latitude" type="number" step="0.0000001" name="latitude" placeholder="Latitude" class="w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs">
                            <input id="loc_longitude" type="number" step="0.0000001" name="longitude" placeholder="Longitude" class="w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs">
                        </div>
                        <p id="geocode-status" class="mt-1 text-[11px] text-[#718096]">Or leave blank to auto-geocode on save.</p>
                    </div>

                    <input type="hidden" name="auto_geocode" value="1">
                    <button type="submit" class="w-full rounded-lg bg-[#10243A] px-4 py-2.5 text-xs font-semibold text-white hover:bg-[#172F4A]">
                        Save Location
                    </button>
                </form>
            </div>
        </div>

        <!-- Edit Location Modal -->
        <div id="edit-location-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-[#0B1929]/60 p-4 backdrop-blur-xs">
            <div class="w-full max-w-lg rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-sm font-bold text-[#10243A]">Edit Location</h3>
                        <p class="text-xs text-[#718096]">Update facility metadata and geospatial coordinates</p>
                    </div>
                    <button type="button" id="close-location-modal" class="rounded-lg p-1.5 text-[#718096] hover:bg-slate-100 hover:text-[#10243A]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form id="edit-location-form" method="POST" class="mt-4 space-y-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold text-[#172F4A]">Facility Name *</label>
                        <input id="edit_loc_name" type="text" name="name" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-[#172F4A]">UN/LOCODE *</label>
                            <input id="edit_loc_code" type="text" name="code" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#172F4A]">Type *</label>
                            <select id="edit_loc_type" name="type" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                                @foreach($types as $t)
                                    <option value="{{ $t }}">{{ $t }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-[#172F4A]">City *</label>
                            <input id="edit_loc_city" type="text" name="city" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#172F4A]">Country *</label>
                            <input id="edit_loc_country" type="text" name="country" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-[#172F4A]">Street Address</label>
                            <input id="edit_loc_address" type="text" name="address" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#172F4A]">Timezone</label>
                            <input id="edit_loc_timezone" type="text" name="timezone" placeholder="Asia/Jakarta" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs">
                        </div>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-[#F3F7FA] p-3">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-semibold text-[#172F4A]">Coordinates</span>
                            <button id="edit-geocode-lookup-btn" type="button" data-url="{{ route('locations.geocode') }}"
                                    class="rounded bg-[#22B8B5] px-2.5 py-1 text-[11px] font-bold text-[#10243A] hover:bg-[#1ea6a3]">
                                Re-Geocode
                            </button>
                        </div>
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            <input id="edit_loc_latitude" type="number" step="0.0000001" name="latitude" placeholder="Latitude" class="w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs">
                            <input id="edit_loc_longitude" type="number" step="0.0000001" name="longitude" placeholder="Longitude" class="w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs">
                        </div>
                        <p id="edit-geocode-status" class="mt-1 text-[11px] text-[#718096]"></p>
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs text-[#172F4A]">
                        <input id="edit_loc_active" type="checkbox" name="is_active" value="1" class="rounded border-slate-300 text-[#22B8B5]">
                        Active location
                    </label>
                    <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                        <button type="button" id="cancel-location-modal" class="rounded-lg border border-slate-200 px-4 py-2 text-xs font-medium text-[#718096] hover:bg-slate-50">Cancel</button>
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
    const modal = document.getElementById('edit-location-modal');
    const form = document.getElementById('edit-location-form');
    if (!modal || !form) return;

    const closeModal = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    };

    document.querySelectorAll('.edit-location-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            form.action = btn.dataset.action;
            document.getElementById('edit_loc_name').value = btn.dataset.name || '';
            document.getElementById('edit_loc_code').value = btn.dataset.code || '';
            document.getElementById('edit_loc_type').value = btn.dataset.type || 'HUB';
            document.getElementById('edit_loc_address').value = btn.dataset.address || '';
            document.getElementById('edit_loc_city').value = btn.dataset.city || '';
            document.getElementById('edit_loc_country').value = btn.dataset.country || '';
            document.getElementById('edit_loc_latitude').value = btn.dataset.latitude || '';
            document.getElementById('edit_loc_longitude').value = btn.dataset.longitude || '';
            document.getElementById('edit_loc_timezone').value = btn.dataset.timezone || '';
            document.getElementById('edit_loc_active').checked = btn.dataset.active === '1';
            document.getElementById('edit-geocode-status').textContent = '';

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        });
    });

    document.getElementById('close-location-modal')?.addEventListener('click', closeModal);
    document.getElementById('cancel-location-modal')?.addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });

    const editGeoBtn = document.getElementById('edit-geocode-lookup-btn');
    if (editGeoBtn) {
        editGeoBtn.addEventListener('click', async () => {
            const name = document.getElementById('edit_loc_name').value;
            const city = document.getElementById('edit_loc_city').value;
            const country = document.getElementById('edit_loc_country').value;
            const query = [name, city, country].filter(Boolean).join(', ');
            const statusEl = document.getElementById('edit-geocode-status');

            editGeoBtn.disabled = true;
            statusEl.textContent = 'Resolving coordinates...';
            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const res = await fetch(editGeoBtn.dataset.url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token || '' },
                    body: JSON.stringify({ query }),
                });
                const data = await res.json();
                if (data.success && data.latitude !== null && data.longitude !== null) {
                    document.getElementById('edit_loc_latitude').value = data.latitude;
                    document.getElementById('edit_loc_longitude').value = data.longitude;
                    statusEl.textContent = `Resolved via ${data.provider}: ${data.latitude}, ${data.longitude}`;
                    statusEl.className = 'mt-1 text-[11px] text-emerald-600';
                } else {
                    statusEl.textContent = data.error || 'Coordinates not found.';
                    statusEl.className = 'mt-1 text-[11px] text-amber-600';
                }
            } catch {
                statusEl.textContent = 'Geocoding service unavailable.';
                statusEl.className = 'mt-1 text-[11px] text-amber-600';
            } finally {
                editGeoBtn.disabled = false;
            }
        });
    }
});
</script>
@endpush
@endif
