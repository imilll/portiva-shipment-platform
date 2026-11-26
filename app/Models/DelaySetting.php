<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DelaySetting extends Model
{
    protected $fillable = [
        'grace_minutes',
        'low_max_hours',
        'medium_max_hours',
        'auto_flag_delay',
        'default_timezone',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'grace_minutes' => 'integer',
            'low_max_hours' => 'float',
            'medium_max_hours' => 'float',
            'auto_flag_delay' => 'boolean',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function current(): self
    {
        return static::query()->first() ?? new static([
            'grace_minutes' => (int) config('portiva.default_delay_thresholds.grace_minutes', 0),
            'low_max_hours' => (float) config('portiva.default_delay_thresholds.low_max_hours', 6.0),
            'medium_max_hours' => (float) config('portiva.default_delay_thresholds.medium_max_hours', 24.0),
            'auto_flag_delay' => true,
            'default_timezone' => 'UTC',
        ]);
    }
}
