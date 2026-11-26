@php
    $isEdit = isset($shipment);
    $existingItems = old('items', $isEdit ? $shipment->items->toArray() : [['sku' => '', 'name' => '', 'quantity' => 1, 'unit' => 'PALLETS', 'weight' => 0, 'volume' => 0, 'hs_code' => '']]);
@endphp

<div class="grid gap-6 lg:grid-cols-12">
    <div class="space-y-5 lg:col-span-7">
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-sm font-bold text-[#10243A]">Shipment Core Details</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                @if(!$isEdit)
                    <div>
                        <label class="block text-xs font-semibold text-[#172F4A]">Shipment Number (Optional Auto)</label>
                        <input type="text" name="shipment_number" value="{{ old('shipment_number') }}" placeholder="Auto-generated e.g. PTV-2026-..."
                               class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs focus:border-[#22B8B5] focus:outline-none">
                    </div>
                @endif
                <div>
                    <label class="block text-xs font-semibold text-[#172F4A]">Reference / PO Number</label>
                    <input type="text" name="reference_number" value="{{ old('reference_number', $shipment->reference_number ?? '') }}" placeholder="PO-2026-001"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs focus:border-[#22B8B5] focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#172F4A]">Customer *</label>
                    <select name="customer_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-[#22B8B5] focus:outline-none">
                        <option value="">Select Customer</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((string)old('customer_id', $shipment->customer_id ?? '') === (string)$customer->id)>
                                {{ $customer->company_name ? "{$customer->company_name} ({$customer->name})" : $customer->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#172F4A]">Carrier *</label>
                    <select name="carrier_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-[#22B8B5] focus:outline-none">
                        <option value="">Select Carrier</option>
                        @foreach($carriers as $carrier)
                            <option value="{{ $carrier->id }}" @selected((string)old('carrier_id', $shipment->carrier_id ?? '') === (string)$carrier->id)>
                                {{ $carrier->name }} ({{ $carrier->service_type }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#172F4A]">Origin Location *</label>
                    <select name="origin_location_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-[#22B8B5] focus:outline-none">
                        <option value="">Select Origin</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" @selected((string)old('origin_location_id', $shipment->origin_location_id ?? '') === (string)$loc->id)>
                                {{ $loc->fullLabel() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#172F4A]">Destination Location *</label>
                    <select name="destination_location_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-[#22B8B5] focus:outline-none">
                        <option value="">Select Destination</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" @selected((string)old('destination_location_id', $shipment->destination_location_id ?? '') === (string)$loc->id)>
                                {{ $loc->fullLabel() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#172F4A]">Cargo Type *</label>
                    <input type="text" name="cargo_type" value="{{ old('cargo_type', $shipment->cargo_type ?? '') }}" required placeholder="e.g. Semiconductor Modules"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-[#22B8B5] focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-[#172F4A]">Total Weight (kg)</label>
                        <input type="number" step="0.01" min="0" name="total_weight" value="{{ old('total_weight', $shipment->total_weight ?? 0) }}"
                               class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs focus:border-[#22B8B5] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#172F4A]">Total Volume (m&sup3;)</label>
                        <input type="number" step="0.001" min="0" name="total_volume" value="{{ old('total_volume', $shipment->total_volume ?? 0) }}"
                               class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs focus:border-[#22B8B5] focus:outline-none">
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#172F4A]">Shipment Description</label>
                    <textarea name="description" rows="3" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-[#22B8B5] focus:outline-none">{{ old('description', $shipment->description ?? '') }}</textarea>
                </div>
            </div>
        </div>

        <!-- Cargo Items Manifest -->
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-[#10243A]">Cargo Line Items</h2>
                    <p class="text-xs text-[#718096]">Relational cargo breakdown stored in shipment_items</p>
                </div>
                <button type="button" id="add-cargo-item" class="rounded-lg border border-[#22B8B5] px-3 py-1.5 text-xs font-semibold text-[#117A78] hover:bg-[#E8F9F8]">
                    + Add Item
                </button>
            </div>

            <div id="cargo-items-container" class="mt-4 space-y-3">
                @foreach($existingItems as $index => $item)
                    <div class="cargo-item-row grid gap-2 rounded-lg border border-slate-200 bg-[#F3F7FA]/60 p-3 sm:grid-cols-12">
                        <div class="sm:col-span-2">
                            <label class="block text-[10px] font-semibold uppercase text-[#718096]">SKU</label>
                            <input type="text" name="items[{{ $index }}][sku]" value="{{ $item['sku'] ?? '' }}" class="mt-1 w-full rounded border border-slate-300 bg-white px-2 py-1.5 font-mono text-xs">
                        </div>
                        <div class="sm:col-span-4">
                            <label class="block text-[10px] font-semibold uppercase text-[#718096]">Item Name *</label>
                            <input type="text" name="items[{{ $index }}][name]" value="{{ $item['name'] ?? '' }}" required class="mt-1 w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-xs">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[10px] font-semibold uppercase text-[#718096]">Qty</label>
                            <input type="number" min="1" name="items[{{ $index }}][quantity]" value="{{ $item['quantity'] ?? 1 }}" class="mt-1 w-full rounded border border-slate-300 bg-white px-2 py-1.5 font-mono text-xs">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[10px] font-semibold uppercase text-[#718096]">Unit</label>
                            <input type="text" name="items[{{ $index }}][unit]" value="{{ $item['unit'] ?? 'PALLETS' }}" class="mt-1 w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-xs">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[10px] font-semibold uppercase text-[#718096]">Weight (kg)</label>
                            <input type="number" step="0.01" min="0" name="items[{{ $index }}][weight]" value="{{ $item['weight'] ?? 0 }}" class="mt-1 w-full rounded border border-slate-300 bg-white px-2 py-1.5 font-mono text-xs">
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Schedule & Save Panel -->
    <div class="space-y-5 lg:col-span-5">
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-sm font-bold text-[#10243A]">Schedule &amp; ETA Planning</h2>
            <p class="mt-0.5 text-xs text-[#718096]">PORTIVA automatically evaluates delay duration &amp; severity against configured thresholds.</p>

            <div class="mt-4 space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-[#172F4A]">Expected Departure *</label>
                    <input type="datetime-local" name="expected_departure" required
                           value="{{ old('expected_departure', isset($shipment) ? $shipment->expected_departure->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) }}"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs focus:border-[#22B8B5] focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#172F4A]">Expected Arrival (SLA Target) *</label>
                    <input type="datetime-local" name="expected_arrival" required
                           value="{{ old('expected_arrival', isset($shipment) ? $shipment->expected_arrival->format('Y-m-d\TH:i') : now()->addDays(5)->format('Y-m-d\TH:i')) }}"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs focus:border-[#22B8B5] focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#172F4A]">Current Estimated Arrival (ETA)</label>
                    <input type="datetime-local" name="estimated_arrival"
                           value="{{ old('estimated_arrival', isset($shipment) && $shipment->estimated_arrival ? $shipment->estimated_arrival->format('Y-m-d\TH:i') : '') }}"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs focus:border-[#22B8B5] focus:outline-none">
                    <p class="mt-1 text-[11px] text-[#718096]">Leave blank on creation to initialize ETA equal to Expected Arrival.</p>
                </div>
            </div>

            <div class="mt-6 flex items-center gap-3 border-t border-slate-100 pt-5">
                <button type="submit" class="flex-1 rounded-lg bg-[#10243A] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-[#172F4A]">
                    {{ $isEdit ? 'Save Shipment Changes' : 'Create Shipment' }}
                </button>
                <a href="{{ $isEdit ? route('shipments.show', $shipment) : route('shipments.index') }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-xs font-medium text-[#718096] hover:bg-slate-50">
                    Cancel
                </a>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const addBtn = document.getElementById('add-cargo-item');
    const container = document.getElementById('cargo-items-container');
    if (!addBtn || !container) return;

    let itemIndex = container.querySelectorAll('.cargo-item-row').length;
    addBtn.addEventListener('click', () => {
        const row = document.createElement('div');
        row.className = 'cargo-item-row grid gap-2 rounded-lg border border-slate-200 bg-[#F3F7FA]/60 p-3 sm:grid-cols-12';
        row.innerHTML = `
            <div class="sm:col-span-2">
                <label class="block text-[10px] font-semibold uppercase text-[#718096]">SKU</label>
                <input type="text" name="items[${itemIndex}][sku]" class="mt-1 w-full rounded border border-slate-300 bg-white px-2 py-1.5 font-mono text-xs">
            </div>
            <div class="sm:col-span-4">
                <label class="block text-[10px] font-semibold uppercase text-[#718096]">Item Name *</label>
                <input type="text" name="items[${itemIndex}][name]" required class="mt-1 w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-xs">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-[10px] font-semibold uppercase text-[#718096]">Qty</label>
                <input type="number" min="1" name="items[${itemIndex}][quantity]" value="1" class="mt-1 w-full rounded border border-slate-300 bg-white px-2 py-1.5 font-mono text-xs">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-[10px] font-semibold uppercase text-[#718096]">Unit</label>
                <input type="text" name="items[${itemIndex}][unit]" value="PALLETS" class="mt-1 w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-xs">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-[10px] font-semibold uppercase text-[#718096]">Weight (kg)</label>
                <input type="number" step="0.01" min="0" name="items[${itemIndex}][weight]" value="0" class="mt-1 w-full rounded border border-slate-300 bg-white px-2 py-1.5 font-mono text-xs">
            </div>
        `;
        container.appendChild(row);
        itemIndex++;
    });
});
</script>
@endpush
