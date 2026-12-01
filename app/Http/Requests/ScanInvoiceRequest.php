<?php

namespace App\Http\Requests;

use App\Models\GoodsReceipt;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ScanInvoiceRequest extends FormRequest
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
            'sample_id' => [
                'nullable',
                'string',
                Rule::in(['sample_kimia_farma', 'sample_enseval', 'sample_bina_san_prima']),
            ],
            'invoice_file' => [
                'required_without:sample_id',
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:5120',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'invoice_file.required_without' => 'Pilih salah satu Contoh Faktur atau unggah berkas faktur terlebih dahulu.',
            'invoice_file.mimes' => 'Format berkas faktur wajib berupa JPG, JPEG, PNG, WEBP, atau PDF.',
            'invoice_file.max' => 'Ukuran berkas faktur maksimal 5 MB.',
        ];
    }
}
