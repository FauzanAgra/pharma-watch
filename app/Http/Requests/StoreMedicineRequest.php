<?php

namespace App\Http\Requests;

use App\Enums\StorageZone;
use App\Models\Medicine;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMedicineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Medicine::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'max:40', 'unique:medicines,sku'],
            'name' => ['required', 'string', 'max:180'],
            'generic_name' => ['nullable', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:80'],
            'dosage_form' => ['required', 'string', 'max:60'],
            'base_unit' => ['required', 'string', 'max:32'],
            'min_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            'storage_requirement' => [
                'required',
                'string',
                Rule::in([
                    StorageZone::Ambient->value,
                    StorageZone::ColdChain->value,
                    StorageZone::Controlled->value,
                ]),
            ],
            'default_location_id' => ['nullable', 'integer', 'exists:storage_locations,id'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sku.unique' => 'Kode SKU obat sudah digunakan.',
            'storage_requirement.in' => 'Syarat penyimpanan harus ambient, cold_chain, atau controlled.',
        ];
    }
}
