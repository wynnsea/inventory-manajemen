<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreStockOpnameRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Blank counts mean "not counted", so they are allowed and skipped.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:100'],
            'counts' => ['present', 'array'],
            'counts.*' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    /**
     * Get the custom messages for the validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'counts.*.integer' => 'Jumlah fisik harus angka bulat.',
            'counts.*.min' => 'Jumlah fisik tidak boleh negatif.',
            'counts.*.max' => 'Jumlah fisik terlalu besar.',
            'note.max' => 'Keterangan maksimal 100 karakter.',
        ];
    }
}
