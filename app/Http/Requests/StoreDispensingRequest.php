<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDispensingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_active;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'medicine_id' => ['required', 'integer', 'exists:medicines,id'],
            'qty' => ['required', 'integer', 'min:1', 'max:1000000'],
            'reference_number' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'medicine_id.required' => 'Pilih obat yang akan dikeluarkan.',
            'qty.required' => 'Masukkan jumlah unit pengeluaran.',
            'qty.min' => 'Jumlah pengeluaran minimal 1 unit.',
        ];
    }
}
