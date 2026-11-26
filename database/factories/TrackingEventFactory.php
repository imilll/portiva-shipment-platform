<?php

namespace Database\Factories;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrackingEvent>
 */
class TrackingEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shipment_id' => Shipment::factory(),
            'location_id' => Location::factory(),
            'created_by' => User::factory()->operator(),
            'event_type' => 'CHECKPOINT',
            'shipment_status' => Shipment::STATUS_IN_TRANSIT,
            'event_timestamp' => now(),
            'location_name' => fake()->city(),
            'latitude' => fake()->latitude(),
            'longitude' => fake()->longitude(),
            'description' => fake()->sentence(),
            'is_exception' => false,
        ];
    }
}
