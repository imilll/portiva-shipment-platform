<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    public function definition(): array
    {
        $city = fake()->city();

        return [
            'name' => $city.' Logistics Hub',
            'code' => strtoupper(fake()->unique()->lexify('LOC??')),
            'type' => fake()->randomElement(Location::TYPES),
            'address' => fake()->streetAddress(),
            'city' => $city,
            'country' => fake()->country(),
            'latitude' => fake()->latitude(-50, 60),
            'longitude' => fake()->longitude(-120, 140),
            'timezone' => 'UTC',
            'is_active' => true,
        ];
    }
}
