<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'PBF-'.strtoupper(fake()->unique()->bothify('??##')),
            'name' => 'PT '.fake()->company().' Farma',
            'contact_person' => fake()->name(),
            'phone' => fake()->numerify('021-########'),
            'email' => fake()->unique()->companyEmail(),
            'address' => fake()->address(),
            'return_window_days' => fake()->randomElement([60, 90, 120]),
            'notes' => null,
            'is_active' => true,
        ];
    }
}
