<?php

namespace App\Models;

use App\Enums\StorageZone;
use Database\Factories\StorageLocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property StorageZone $zone
 * @property string $rack_group
 * @property int $grid_row
 * @property int $grid_col
 * @property int $max_capacity_units
 * @property string|null $temperature_range
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'code',
    'name',
    'zone',
    'rack_group',
    'grid_row',
    'grid_col',
    'max_capacity_units',
    'temperature_range',
    'is_active',
])]
class StorageLocation extends Model
{
    /** @use HasFactory<StorageLocationFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'zone' => StorageZone::class,
            'grid_row' => 'integer',
            'grid_col' => 'integer',
            'max_capacity_units' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Medicine, $this>
     */
    public function defaultMedicines(): HasMany
    {
        return $this->hasMany(Medicine::class, 'default_location_id');
    }

    /**
     * @return HasMany<MedicineBatch, $this>
     */
    public function batches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class);
    }
}
