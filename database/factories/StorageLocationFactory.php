<?php

namespace Database\Factories;

use App\Enums\StorageZone;
use App\Models\StorageLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StorageLocation>
 */
class StorageLocationFactory extends Factory
{
    private static int $gridSequence = 1;

    public function definition(): array
    {
        $seq = self::$gridSequence++;
        $row = (int) floor(($seq - 1) / 8) + 1;
        $col = (($seq - 1) % 8) + 1;

        return [
            'code' => sprintf('R-%02d', $seq),
            'name' => sprintf('Rak Penyimpanan %02d', $seq),
            'zone' => StorageZone::Ambient,
            'rack_group' => 'Rak A',
            'grid_row' => $row,
            'grid_col' => $col,
            'max_capacity_units' => 250,
            'temperature_range' => '15–25°C',
            'is_active' => true,
        ];
    }
}
