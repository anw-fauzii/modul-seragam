<?php

namespace App\Http\Requests\Admin\Seragam;

use App\Models\Admin\Seragam\Kategori;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KategoriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $nama = $this->input('nama_kategori');

        $this->merge([
            'nama_kategori' => is_string($nama) ? trim($nama) : $nama,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $kategori = $this->route('kategori');
        $ignoreId = $kategori instanceof Kategori ? $kategori->getKey() : $kategori;

        $uniqueNama = Rule::unique('seragam_kategori', 'nama_kategori');
        if ($ignoreId !== null) {
            $uniqueNama->ignore($ignoreId);
        }

        return [
            'nama_kategori' => ['required', 'string', 'max:255', $uniqueNama],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max' => 'Nama kategori maksimal 255 karakter.',
            'nama_kategori.unique' => 'Nama kategori sudah terdaftar.',
        ];
    }
}
