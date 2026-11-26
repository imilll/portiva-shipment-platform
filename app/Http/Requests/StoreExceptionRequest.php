<?php

namespace App\Http\Requests;

use App\Models\ShipmentException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $shipment = $this->route('shipment');

        return $shipment && ($this->user()?->can('reportException', $shipment) ?? false);
    }

    public function rules(): array
    {
        return [
            'exception_type' => ['required', 'string', Rule::in(ShipmentException::TYPES)],
            'severity' => ['required', 'string', Rule::in(ShipmentException::SEVERITIES)],
            'status' => ['nullable', 'string', Rule::in([ShipmentException::STATUS_OPEN, ShipmentException::STATUS_INVESTIGATING])],
            'description' => ['required', 'string', 'max:2000'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'detected_at' => ['nullable', 'date'],
            'revised_eta' => ['nullable', 'date'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}
