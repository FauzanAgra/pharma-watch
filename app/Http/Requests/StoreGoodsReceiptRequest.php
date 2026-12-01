<?php

namespace App\Http\Requests;

use App\Enums\InputMethod;
use App\Models\GoodsReceipt;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGoodsReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', GoodsReceipt::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'invoice_number' => [
                'required',
                'string',
                'max:80',
                Rule::unique('goods_receipts', 'invoice_number')
                    ->where(fn ($query) => $query->where('supplier_id', $this->input('supplier_id'))),
            ],
            'invoice_date' => ['required', 'date', 'before_or_equal:today'],
            'received_at' => ['nullable', 'date'],
            'input_method' => ['nullable', 'string', Rule::enum(InputMethod::class)],
            'temp_invoice_path' => ['nullable', 'string', 'max:255'],
            'ocr_metadata' => ['nullable', 'array'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'invoice_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required', 'integer', 'exists:medicines,id'],
            'items.*.batch_number' => ['required', 'string', 'max:64'],
            'items.*.expired_at' => ['required', 'date'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.storage_location_id' => ['required', 'integer', 'exists:storage_locations,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'invoice_number.unique' => 'Nomor faktur ini sudah pernah dicatat untuk supplier yang sama.',
            'invoice_date.before_or_equal' => 'Tanggal faktur tidak boleh melebihi hari ini.',
            'items.min' => 'Minimal harus ada 1 baris obat pada faktur penerimaan.',
            'items.*.medicine_id.required' => 'Pilih obat pada setiap baris item.',
            'items.*.batch_number.required' => 'Nomor batch wajib diisi.',
            'items.*.expired_at.required' => 'Tanggal kadaluarsa wajib diisi.',
            'items.*.qty.min' => 'Kuantitas minimal 1 unit.',
        ];
    }
}
