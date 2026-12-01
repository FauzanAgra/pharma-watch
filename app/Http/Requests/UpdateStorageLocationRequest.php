<?php

namespace App\Http\Requests;

use App\Enums\StorageZone;
use App\Models\StorageLocation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStorageLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var StorageLocation|null $location */
        $location = $this->route('storage_location');

        return $location !== null && ($this->user()?->can('update', $location) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var StorageLocation $location */
        $location = $this->route('storage_location');

        return [
            'code' => ['required', 'string', 'max:24', Rule::unique('storage_locations', 'code')->ignore($location->id)],
            'name' => ['required', 'string', 'max:100'],
            'zone' => ['required', 'string', Rule::enum(StorageZone::class)],
            'rack_group' => ['required', 'string', 'max:32'],
            'grid_row' => ['required', 'integer', 'min:1', 'max:20'],
            'grid_col' => [
                'required',
                'integer',
                'min:1',
                'max:20',
                Rule::unique('storage_locations', 'grid_col')
                    ->ignore($location->id)
                    ->where(fn ($query) => $query
                        ->where('zone', $this->input('zone'))
                        ->where('grid_row', $this->input('grid_row'))),
            ],
            'max_capacity_units' => ['required', 'integer', 'min:1', 'max:100000'],
            'temperature_range' => ['nullable', 'string', 'max:32'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.unique' => 'Kode lokasi rak sudah digunakan oleh rak lain.',
            'grid_col.unique' => 'Koordinat baris & kolom pada zona tersebut sudah ditempati rak lain.',
        ];
    }
}
