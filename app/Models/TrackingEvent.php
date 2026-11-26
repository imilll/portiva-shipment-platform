<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackingEvent extends Model
{
    use HasFactory;

    public const TYPES = [
        'STATUS_UPDATE',
        'CHECKPOINT',
        'DEPARTURE',
        'CUSTOMS',
        'ARRIVAL',
        'EXCEPTION',
    ];

    protected $fillable = [
        'shipment_id',
        'location_id',
        'created_by',
        'event_type',
        'shipment_status',
        'event_timestamp',
        'location_name',
        'latitude',
        'longitude',
        'description',
        'is_exception',
        'weather_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'event_timestamp' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'is_exception' => 'boolean',
            'weather_snapshot' => 'array',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }
}
