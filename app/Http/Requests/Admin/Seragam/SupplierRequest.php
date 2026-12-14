<?php

namespace App\Http\Requests\Admin\Seragam;

use App\Models\Admin\Seragam\Supplier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $nama = $this->input('nama_supplier');
        $pj = $this->input('penanggung_jawab');
        $telepon = $this->input('telepon');
        $alamat = $this->input('alamat');

        $this->merge([
            'nama_supplier' => is_string($nama) ? trim($nama) : $nama,
            'penanggung_jawab' => is_string($pj) && trim($pj) !== '' ? trim($pj) : null,
            'telepon' => is_string($telepon) && trim($telepon) !== '' ? trim($telepon) : null,
            'alamat' => is_string($alamat) ? trim($alamat) : $alamat,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $supplier = $this->route('supplier');
        $ignoreId = $supplier instanceof Supplier ? $supplier->getKey() : $supplier;

        $uniqueNama = Rule::unique('seragam_supplier', 'nama_supplier');
        if ($ignoreId !== null) {
            $uniqueNama->ignore($ignoreId);
        }

        return [
            'nama_supplier' => ['required', 'string', 'max:255', $uniqueNama],
            'penanggung_jawab' => ['nullable', 'string', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:255'],
            'alamat' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_supplier.required' => 'Nama supplier wajib diisi.',
            'nama_supplier.max' => 'Nama supplier maksimal 255 karakter.',
            'nama_supplier.unique' => 'Nama supplier sudah terdaftar.',
            'penanggung_jawab.max' => 'Nama penanggung jawab maksimal 255 karakter.',
            'telepon.max' => 'Nomor telepon maksimal 255 karakter.',
            'alamat.required' => 'Alamat supplier wajib diisi.',
            'alamat.max' => 'Alamat supplier maksimal 255 karakter.',
        ];
    }
}
