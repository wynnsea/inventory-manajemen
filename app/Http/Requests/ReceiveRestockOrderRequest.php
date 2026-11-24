<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ReceiveRestockOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user?->isAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'receipt_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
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
            'unit_price.integer' => 'Harga satuan harus angka rupiah tanpa koma.',
            'unit_price.min' => 'Harga satuan tidak boleh negatif.',
            'receipt_photo.required' => 'Foto bukti barang datang wajib dilampirkan.',
            'receipt_photo.uploaded' => 'Foto gagal diunggah, kemungkinan terlalu besar. Coba ambil ulang fotonya.',
            'receipt_photo.image' => 'File bukti harus berupa foto.',
            'receipt_photo.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'receipt_photo.max' => 'Ukuran foto maksimal 5 MB.',
        ];
    }
}
