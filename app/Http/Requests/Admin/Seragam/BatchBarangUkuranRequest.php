<?php

namespace App\Http\Requests\Admin\Seragam;

use App\Models\Admin\Seragam\Barang;
use App\Models\Admin\Seragam\BarangUkuran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BatchBarangUkuranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rows = $this->input('rows');

        if (! is_array($rows)) {
            return;
        }

        $normalized = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $id = isset($row['id']) && trim((string) $row['id']) !== '' ? trim((string) $row['id']) : null;
            $ukuran = isset($row['ukuran']) ? trim((string) $row['ukuran']) : '';

            if ($id === null && $ukuran === '') {
                continue;
            }

            $normalized[] = [
                'id' => $id,
                'ukuran' => $ukuran,
                'harga_dasar' => $row['harga_dasar'] ?? null,
                'harga_jual' => $row['harga_jual'] ?? null,
                'diskon' => ($row['diskon'] ?? '') === '' || $row['diskon'] === null ? 0 : $row['diskon'],
                'stok' => ($row['stok'] ?? '') === '' || $row['stok'] === null ? 0 : $row['stok'],
            ];
        }

        $this->merge(['rows' => $normalized]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.id' => ['nullable', 'string', Rule::exists('seragam_barang_ukuran', 'id')],
            'rows.*.ukuran' => ['required', 'string', 'max:255'],
            'rows.*.harga_dasar' => ['required', 'integer', 'min:0'],
            'rows.*.harga_jual' => ['required', 'integer', 'min:0'],
            'rows.*.diskon' => ['nullable', 'integer', 'min:0'],
            'rows.*.stok' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $rows = $this->input('rows', []);
                $seenSizes = [];
                $existingIds = [];

                foreach ($rows as $index => $row) {
                    $sizeKey = Str::lower((string) $row['ukuran']);
                    if (isset($seenSizes[$sizeKey])) {
                        $validator->errors()->add("rows.{$index}.ukuran", "Ukuran '{$row['ukuran']}' duplikat dalam daftar.");
                    }
                    $seenSizes[$sizeKey] = true;

                    if (! empty($row['id'])) {
                        $existingIds[$index] = (string) $row['id'];
                    }
                }

                $barang = $this->route('barang');
                if ($existingIds !== [] && $barang instanceof Barang) {
                    $validIds = BarangUkuran::query()
                        ->where('barang_id', $barang->getKey())
                        ->whereIn('id', array_values($existingIds))
                        ->pluck('id')
                        ->flip()
                        ->all();

                    foreach ($existingIds as $index => $id) {
                        if (! isset($validIds[$id])) {
                            $validator->errors()->add("rows.{$index}.id", 'Varian ukuran tidak dimiliki oleh barang ini.');
                        }
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rows.required' => 'Minimal harus ada 1 varian ukuran.',
            'rows.min' => 'Minimal harus ada 1 varian ukuran.',
            'rows.*.ukuran.required' => 'Nama ukuran wajib diisi.',
            'rows.*.harga_dasar.required' => 'Harga dasar wajib diisi.',
            'rows.*.harga_dasar.integer' => 'Harga dasar harus berupa angka bulat.',
            'rows.*.harga_dasar.min' => 'Harga dasar minimal 0.',
            'rows.*.harga_jual.required' => 'Harga jual wajib diisi.',
            'rows.*.harga_jual.integer' => 'Harga jual harus berupa angka bulat.',
            'rows.*.harga_jual.min' => 'Harga jual minimal 0.',
            'rows.*.diskon.integer' => 'Diskon harus berupa angka bulat.',
            'rows.*.diskon.min' => 'Diskon minimal 0.',
            'rows.*.stok.integer' => 'Stok awal harus berupa angka bulat.',
            'rows.*.stok.min' => 'Stok awal minimal 0.',
        ];
    }
}
