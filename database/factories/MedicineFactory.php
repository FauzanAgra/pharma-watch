<?php

namespace Database\Factories;

use App\Enums\StorageZone;
use App\Models\Medicine;
use App\Models\StorageLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Medicine>
 */
class MedicineFactory extends Factory
{
    public function definition(): array
    {
        return [
            'sku' => 'OBT-'.strtoupper(fake()->unique()->bothify('???###')),
            'name' => ucfirst(fake()->words(2, true)).' 500mg',
            'generic_name' => ucfirst(fake()->word()),
            'category' => fake()->randomElement(['Analgesik', 'Antibiotik', 'Kardiovaskular', 'Gastrointestinal', 'Suplemen']),
            'dosage_form' => fake()->randomElement(['Tablet', 'Kapsul', 'Sirup', 'Injeksi', 'Salep']),
            'base_unit' => fake()->randomElement(['Strip', 'Botol', 'Tube', 'Vial', 'Box']),
            'min_stock_threshold' => 20,
            'storage_requirement' => StorageZone::Ambient,
            'default_location_id' => StorageLocation::factory(),
            'is_active' => true,
        ];
    }
}
