<?php

namespace App\Http\Requests\Admin\Seragam;

use App\Models\Admin\Seragam\BarangUkuran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BarangUkuranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $ukuran = $this->input('ukuran');
        $stok = $this->input('stok');
        $diskon = $this->input('diskon');

        $this->merge([
            'ukuran' => is_string($ukuran) ? trim($ukuran) : $ukuran,
            'stok' => $stok === null || $stok === '' ? 0 : $stok,
            'diskon' => $diskon === null || $diskon === '' ? 0 : $diskon,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $barangUkuran = $this->route('barang_ukuran');
        $ignoreId = $barangUkuran instanceof BarangUkuran ? $barangUkuran->getKey() : $barangUkuran;

        $uniqueUkuran = Rule::unique('seragam_barang_ukuran', 'ukuran')
            ->where('barang_id', $this->input('barang_id'));

        if ($ignoreId !== null) {
            $uniqueUkuran->ignore($ignoreId);
        }

        return [
            'barang_id' => ['required', 'string', Rule::exists('seragam_barang', 'id')],
            'ukuran' => ['required', 'string', 'max:255', $uniqueUkuran],
            'harga_dasar' => ['required', 'integer', 'min:0'],
            'harga_jual' => ['required', 'integer', 'min:0'],
            'stok' => ['nullable', 'integer', 'min:0'],
            'diskon' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'barang_id.required' => 'Barang wajib dipilih.',
            'barang_id.exists' => 'Barang tidak ditemukan.',
            'ukuran.required' => 'Ukuran wajib diisi.',
            'ukuran.max' => 'Ukuran maksimal 255 karakter.',
            'ukuran.unique' => 'Ukuran tersebut sudah tersedia pada barang ini.',
            'harga_dasar.required' => 'Harga dasar wajib diisi.',
            'harga_dasar.integer' => 'Harga dasar harus berupa angka bulat.',
            'harga_dasar.min' => 'Harga dasar minimal 0.',
            'harga_jual.required' => 'Harga jual wajib diisi.',
            'harga_jual.integer' => 'Harga jual harus berupa angka bulat.',
            'harga_jual.min' => 'Harga jual minimal 0.',
            'stok.integer' => 'Stok harus berupa angka bulat.',
            'stok.min' => 'Stok awal minimal 0.',
            'diskon.integer' => 'Diskon harus berupa angka bulat.',
            'diskon.min' => 'Diskon minimal 0.',
        ];
    }
}
