<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreStockMovementRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Route middleware narrows this further: stock in is admin-only.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isAdmin() || $user->isStaff());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1'],
            'reason' => ['nullable', 'string', 'in:usage,waste'],
            'note' => ['nullable', 'string', 'max:100'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:today'],
            'unit_price' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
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
            'quantity.required' => 'Jumlah wajib diisi.',
            'quantity.integer' => 'Jumlah harus berupa angka bulat.',
            'quantity.min' => 'Jumlah minimal 1.',
            'note.max' => 'Keterangan maksimal 100 karakter.',
            'expires_at.after_or_equal' => 'Tanggal kedaluwarsa tidak boleh sudah lewat.',
            'unit_price.integer' => 'Harga beli harus angka rupiah tanpa koma.',
            'unit_price.min' => 'Harga beli tidak boleh negatif.',
        ];
    }
}
