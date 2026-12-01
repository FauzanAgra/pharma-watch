<?php

namespace App\Http\Requests;

use App\Models\DisposalRecord;
use Illuminate\Foundation\Http\FormRequest;

class StoreQuarantineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('quarantine', DisposalRecord::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'medicine_batch_id' => ['required', 'integer', 'exists:medicine_batches,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
