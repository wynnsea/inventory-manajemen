<?php

namespace App\Http\Requests;

use App\Models\RestockOrder;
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

        return $user !== null && ($user->isAdmin() || $user->isStaff());
    }

    /**
     * Default the quantity to whatever is still outstanding so a single full delivery needs no extra input.
     */
    protected function prepareForValidation(): void
    {
        $order = $this->route('restockOrder');

        if (! $this->has('quantity') && $order instanceof RestockOrder) {
            $this->merge(['quantity' => $order->remainingQty()]);
        }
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
            'unit_price' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'receipt_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'receipt_note' => ['nullable', 'string', 'max:255'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:today'],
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
            'quantity.required' => 'Isi jumlah barang yang datang.',
            'quantity.integer' => 'Jumlah yang datang harus angka bulat.',
            'quantity.min' => 'Jumlah yang datang minimal 1.',
            'unit_price.integer' => 'Harga satuan harus angka rupiah tanpa koma.',
            'unit_price.min' => 'Harga satuan tidak boleh negatif.',
            'receipt_photo.required' => 'Foto bukti barang datang wajib dilampirkan.',
            'receipt_photo.uploaded' => 'Foto gagal diunggah, kemungkinan terlalu besar. Coba ambil ulang fotonya.',
            'receipt_photo.image' => 'File bukti harus berupa foto.',
            'receipt_photo.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'receipt_photo.max' => 'Ukuran foto maksimal 5 MB.',
            'receipt_note.max' => 'Catatan maksimal 255 karakter.',
            'expires_at.after_or_equal' => 'Tanggal kedaluwarsa tidak boleh sudah lewat.',
        ];
    }
}
