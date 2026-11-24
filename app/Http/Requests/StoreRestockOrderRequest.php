<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreRestockOrderRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'item_id' => ['sometimes', 'required', 'exists:items,id'],
            'qty_ordered' => ['required', 'integer', 'min:1'],
            'unit_price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'order_date' => ['required', 'date'],
            'expected_date' => ['nullable', 'date', 'after_or_equal:order_date'],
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
            'unit_price.required' => 'Harga satuan wajib diisi.',
            'unit_price.integer' => 'Harga satuan harus angka rupiah tanpa koma.',
            'unit_price.min' => 'Harga satuan tidak boleh negatif.',
            'unit_price.max' => 'Harga satuan terlalu besar.',
            'expected_date.after_or_equal' => 'Perkiraan datang tidak boleh sebelum tanggal order.',
        ];
    }
}
