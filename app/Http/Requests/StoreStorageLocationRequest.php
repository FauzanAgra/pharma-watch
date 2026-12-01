<?php

namespace App\Http\Requests;

use App\Enums\StorageZone;
use App\Models\StorageLocation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStorageLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', StorageLocation::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:24', 'unique:storage_locations,code'],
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
                    ->where(fn ($query) => $query
                        ->where('zone', $this->input('zone'))
                        ->where('grid_row', $this->input('grid_row'))),
            ],
            'max_capacity_units' => ['required', 'integer', 'min:1', 'max:100000'],
            'temperature_range' => ['nullable', 'string', 'max:32'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.unique' => 'Kode lokasi rak sudah terdaftar.',
            'grid_col.unique' => 'Koordinat baris & kolom pada zona tersebut sudah ditempati rak lain.',
        ];
    }
}
