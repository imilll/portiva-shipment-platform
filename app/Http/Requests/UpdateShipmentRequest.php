<?php

namespace App\Http\Requests;

use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $shipment = $this->route('shipment');

        return $shipment && ($this->user()?->can('update', $shipment) ?? false);
    }

    public function rules(): array
    {
        return [
            'reference_number' => ['nullable', 'string', 'max:80'],
            'customer_id' => ['sometimes', 'integer', Rule::exists('users', 'id')->where('role', 'customer')],
            'carrier_id' => ['sometimes', 'integer', 'exists:carriers,id'],
            'origin_location_id' => ['sometimes', 'integer', 'exists:locations,id'],
            'destination_location_id' => ['sometimes', 'integer', 'exists:locations,id', 'different:origin_location_id'],
            'cargo_type' => ['sometimes', 'string', 'max:100'],
            'total_weight' => ['nullable', 'numeric', 'min:0'],
            'total_volume' => ['nullable', 'numeric', 'min:0'],
            'expected_departure' => ['sometimes', 'date'],
            'expected_arrival' => ['sometimes', 'date'],
            'estimated_arrival' => ['nullable', 'date'],
            'status' => ['sometimes', 'nullable', Rule::in(Shipment::STATUSES)],
            'status_note' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:2000'],
            'items' => ['nullable', 'array'],
            'items.*.sku' => ['nullable', 'string', 'max:64'],
            'items.*.name' => ['required_with:items', 'string', 'max:255'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.unit' => ['nullable', 'string', 'max:32'],
            'items.*.weight' => ['nullable', 'numeric', 'min:0'],
            'items.*.volume' => ['nullable', 'numeric', 'min:0'],
            'items.*.hs_code' => ['nullable', 'string', 'max:32'],
            'items.*.is_hazardous' => ['nullable', 'boolean'],
        ];
    }
}
