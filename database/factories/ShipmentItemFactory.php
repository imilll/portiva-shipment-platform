<?php

namespace Database\Factories;

use App\Models\Shipment;
use App\Models\ShipmentItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShipmentItem>
 */
class ShipmentItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shipment_id' => Shipment::factory(),
            'sku' => 'SKU-'.strtoupper(fake()->bothify('###??')),
            'name' => fake()->words(3, true),
            'quantity' => fake()->numberBetween(1, 50),
            'unit' => fake()->randomElement(['PALLETS', 'CRATES', 'BOXES', 'CONTAINERS']),
            'weight' => fake()->randomFloat(2, 10, 2500),
            'volume' => fake()->randomFloat(3, 0.2, 20),
            'hs_code' => fake()->numerify('####.##.##'),
            'is_hazardous' => false,
            'notes' => null,
        ];
    }
}
