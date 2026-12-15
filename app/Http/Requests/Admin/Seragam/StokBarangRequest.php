<?php

namespace App\Http\Requests\Admin\Seragam;

use App\Models\Admin\Seragam\StokBarang;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StokBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $jenis = $this->input('jenis');
        $keterangan = $this->input('keterangan');

        $this->merge([
            'jenis' => is_string($jenis) && trim($jenis) !== '' ? trim($jenis) : StokBarang::JENIS_MUTASI,
            'keterangan' => is_string($keterangan) && trim($keterangan) !== '' ? trim($keterangan) : null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'barang_ukuran_id' => ['required', 'string', Rule::exists('seragam_barang_ukuran', 'id')],
            'stok' => ['required', 'integer', 'not_in:0'],
            'jenis' => ['nullable', 'string', Rule::in(StokBarang::MANUAL_JENIS)],
            'keterangan' => ['nullable', 'string', 'max:255'],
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
            'jenis.in' => 'Jenis mutasi stok tidak valid.',
        ];
    }
}
