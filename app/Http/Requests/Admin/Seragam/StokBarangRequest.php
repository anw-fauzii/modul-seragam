<?php

namespace App\Http\Requests\Admin\Seragam;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StokBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'barang_ukuran_id' => ['required', 'string', Rule::exists('seragam_barang_ukuran', 'id')],
            'stok' => ['required', 'integer', 'not_in:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'barang_ukuran_id.required' => 'Barang & ukuran wajib dipilih.',
            'barang_ukuran_id.exists' => 'Barang & ukuran tidak ditemukan.',
            'stok.required' => 'Jumlah mutasi stok wajib diisi.',
            'stok.integer' => 'Jumlah mutasi stok harus berupa angka bulat.',
            'stok.not_in' => 'Jumlah mutasi stok tidak boleh bernilai 0.',
        ];
    }
}
