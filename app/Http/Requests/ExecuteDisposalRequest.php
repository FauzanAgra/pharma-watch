<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExecuteDisposalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $record = $this->route('disposalRecord');

        return $record && ($this->user()?->can('dispose', $record) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'disposal_method' => ['required', 'string', 'max:120'],
            'witness_name' => ['required', 'string', 'max:120'],
            'witness_role' => ['required', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'evidence_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
    }
}
