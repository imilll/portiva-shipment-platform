<?php

namespace App\Http\Requests;

use App\Models\ShipmentException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $exception = $this->route('shipmentException');

        return $exception && ($this->user()?->can('update', $exception) ?? false);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(ShipmentException::STATUSES)],
            'severity' => ['sometimes', 'string', Rule::in(ShipmentException::SEVERITIES)],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'resolution_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
