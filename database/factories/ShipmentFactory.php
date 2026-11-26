<?php

namespace Database\Factories;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Shipment>
 */
class ShipmentFactory extends Factory
{
    public function definition(): array
    {
        $expectedDeparture = now()->subDays(3);
        $expectedArrival = now()->addDays(4);

        return [
            'shipment_number' => 'PTV-2026-'.strtoupper(fake()->unique()->bothify('####??')),
            'reference_number' => 'REF-'.strtoupper(fake()->bothify('##??##')),
            'customer_id' => User::factory()->customer(),
            'carrier_id' => Carrier::factory(),
            'origin_location_id' => Location::factory(),
            'destination_location_id' => Location::factory(),
            'current_location_id' => null,
            'created_by' => User::factory()->operator(),
            'cargo_type' => fake()->randomElement(['Electronics', 'Medical Supplies', 'Industrial Machinery', 'Consumer Goods', 'Automotive Parts']),
            'total_weight' => fake()->randomFloat(2, 100, 15000),
            'total_volume' => fake()->randomFloat(3, 1, 68),
            'expected_departure' => $expectedDeparture,
            'expected_arrival' => $expectedArrival,
            'estimated_arrival' => $expectedArrival,
            'status' => Shipment::STATUS_CREATED,
            'is_delayed' => false,
            'delay_minutes' => 0,
            'delay_severity' => 'NONE',
            'delay_reason' => 'On schedule.',
            'delay_threshold_snapshot' => [
                'grace_minutes' => 0,
                'low_max_hours' => 6.0,
                'medium_max_hours' => 24.0,
            ],
            'description' => fake()->sentence(),
        ];
    }
}
