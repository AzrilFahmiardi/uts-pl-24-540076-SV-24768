<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Hanya memeriksa bentuk input. Aturan bisnis peminjaman ada di LoanController
 * karena harus dicek di dalam transaksi yang sama dengan penyimpanan.
 */
class StoreLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'equipment_id' => ['required', 'integer', 'exists:equipment,id'],
            'borrower_nim' => ['required', 'string', 'max:30'],
            'borrower_name' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1'],
        ];
    }
}
