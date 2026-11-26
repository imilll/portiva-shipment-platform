<?php

namespace App\Http\Requests;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTrackingEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $shipment = $this->route('shipment');

        return $shipment && ($this->user()?->can('addTracking', $shipment) ?? false);
    }

    public function rules(): array
    {
        return [
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'event_type' => ['required', 'string', Rule::in(TrackingEvent::TYPES)],
            'shipment_status' => ['nullable', 'string', Rule::in(Shipment::STATUSES)],
            'event_timestamp' => ['nullable', 'date'],
            'location_name' => ['required_without:location_id', 'nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'estimated_arrival' => ['nullable', 'date'],
            'description' => ['required', 'string', 'max:2000'],
            'is_exception' => ['nullable', 'boolean'],
            'capture_weather' => ['nullable', 'boolean'],
        ];
    }
}
