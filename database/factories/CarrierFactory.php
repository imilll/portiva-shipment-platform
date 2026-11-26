<?php

namespace Database\Factories;

use App\Models\Carrier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Carrier>
 */
class CarrierFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company().' Logistics';

        return [
            'name' => $name,
            'code' => strtoupper(fake()->unique()->lexify('CR-???')),
            'service_type' => fake()->randomElement(Carrier::SERVICE_TYPES),
            'contact_email' => fake()->companyEmail(),
            'contact_phone' => fake()->phoneNumber(),
            'website' => 'https://'.fake()->domainName(),
            'is_active' => true,
        ];
    }
}
