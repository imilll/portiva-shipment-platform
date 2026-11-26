<?php

namespace Database\Factories;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShipmentException>
 */
class ShipmentExceptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shipment_id' => Shipment::factory(),
            'reported_by' => User::factory()->operator(),
            'exception_type' => fake()->randomElement(ShipmentException::TYPES),
            'severity' => fake()->randomElement(ShipmentException::SEVERITIES),
            'status' => ShipmentException::STATUS_OPEN,
            'description' => fake()->sentence(),
            'detected_at' => now(),
        ];
    }
}
