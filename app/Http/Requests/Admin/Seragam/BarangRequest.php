<?php

namespace App\Http\Requests\Admin\Seragam;

use App\Models\Admin\Seragam\Barang;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $nama = $this->input('nama_barang');
        $unit = $this->input('unit');

        $this->merge([
            'nama_barang' => is_string($nama) ? trim($nama) : $nama,
            'unit' => is_string($unit) ? Str::upper(trim($unit)) : $unit,
            'hapus_foto' => $this->boolean('hapus_foto'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'kategori_id' => ['required', 'string', Rule::exists('seragam_kategori', 'id')],
            'supplier_id' => ['required', 'string', Rule::exists('seragam_supplier', 'id')],
            'nama_barang' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', Rule::in(Barang::UNITS)],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_foto' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kategori_id.required' => 'Kategori wajib dipilih.',
            'kategori_id.exists' => 'Kategori tidak ditemukan.',
            'supplier_id.required' => 'Supplier wajib dipilih.',
            'supplier_id.exists' => 'Supplier tidak ditemukan.',
            'nama_barang.required' => 'Nama barang wajib diisi.',
            'nama_barang.max' => 'Nama barang maksimal 255 karakter.',
            'unit.required' => 'Unit wajib dipilih.',
            'unit.in' => 'Unit harus salah satu dari PG, TK, atau SD.',
            'foto.image' => 'File foto harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
