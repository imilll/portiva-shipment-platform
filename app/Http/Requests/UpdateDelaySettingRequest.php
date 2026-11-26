<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDelaySettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'grace_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'low_max_hours' => ['required', 'numeric', 'min:0.5', 'max:168'],
            'medium_max_hours' => ['required', 'numeric', 'gt:low_max_hours', 'max:720'],
            'auto_flag_delay' => ['nullable', 'boolean'],
            'default_timezone' => ['required', 'string', 'max:64'],
        ];
    }
}
