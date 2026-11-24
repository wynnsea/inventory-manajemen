<?php

namespace App\Http\Requests;

use App\Models\StockMovement;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ResolveStockMovementRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $movement = $this->route('stockMovement');

        return $user !== null && $movement instanceof StockMovement && $movement->isCorrectableBy($user);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'resolution' => ['required', 'in:mistake,returned'],
            'returned_quantity' => ['required_if:resolution,returned', 'nullable', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('resolution') === 'returned' && $this->route('stockMovement')->isIn()) {
                    $validator->errors()->add('resolution', 'Pengembalian hanya untuk barang yang diambil (stok keluar).');
                }
            },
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
            'resolution.required' => 'Pilih dulu jenis pembatalannya.',
            'resolution.in' => 'Pilihan pembatalan tidak dikenal.',
            'returned_quantity.required_if' => 'Isi jumlah barang yang dikembalikan.',
            'returned_quantity.integer' => 'Jumlah pengembalian harus angka bulat.',
            'returned_quantity.min' => 'Jumlah pengembalian minimal 1.',
            'note.max' => 'Keterangan maksimal 100 karakter.',
        ];
    }
}
