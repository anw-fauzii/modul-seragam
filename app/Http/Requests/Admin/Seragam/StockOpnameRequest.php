<?php

namespace App\Http\Requests\Admin\Seragam;

use App\Models\Admin\Seragam\BarangUkuran;
use App\Models\Admin\Seragam\StockOpname;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StockOpnameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $unit = $this->input('unit');
        $catatan = $this->input('catatan');
        $items = $this->input('items');

        $payload = [
            'unit' => is_string($unit) && trim($unit) !== '' ? trim($unit) : 'Semua',
            'catatan' => is_string($catatan) && trim($catatan) !== '' ? trim($catatan) : null,
        ];

        if (is_array($items)) {
            $filtered = [];
            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $fisik = $item['stok_fisik'] ?? null;
                if ($fisik === null || $fisik === '') {
                    continue;
                }

                $rowNote = $item['catatan'] ?? null;
                $filtered[] = [
                    'barang_ukuran_id' => is_string($item['barang_ukuran_id'] ?? null)
                        ? trim($item['barang_ukuran_id'])
                        : ($item['barang_ukuran_id'] ?? ''),
                    'stok_fisik' => is_numeric($fisik) ? (int) $fisik : $fisik,
                    'catatan' => is_string($rowNote) && trim($rowNote) !== '' ? trim($rowNote) : null,
                ];
            }

            $payload['items'] = $filtered;
        }

        $this->merge($payload);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'tanggal_opname' => ['required', 'date'],
            'unit' => ['required', 'string', Rule::in(StockOpname::UNITS)],
            'catatan' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.barang_ukuran_id' => ['required', 'string', 'distinct', Rule::exists('seragam_barang_ukuran', 'id')],
            'items.*.stok_fisik' => ['required', 'integer', 'min:0'],
            'items.*.catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $unit = (string) $this->input('unit', 'Semua');
                if ($unit === 'Semua') {
                    return;
                }

                $items = $this->input('items', []);
                $ukuranIds = array_column($items, 'barang_ukuran_id');

                $validIds = BarangUkuran::query()
                    ->whereIn('id', $ukuranIds)
                    ->whereHas('barang', static fn ($q) => $q->where('unit', $unit))
                    ->pluck('id')
                    ->flip()
                    ->all();

                foreach ($items as $index => $item) {
                    if (! isset($validIds[$item['barang_ukuran_id']])) {
                        $validator->errors()->add(
                            "items.{$index}.barang_ukuran_id",
                            "SKU tidak termasuk pada cakupan Unit {$unit}."
                        );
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
            'tanggal_opname.required' => 'Tanggal stock opname wajib diisi.',
            'tanggal_opname.date' => 'Format tanggal stock opname tidak valid.',
            'unit.required' => 'Cakupan unit opname wajib dipilih.',
            'unit.in' => 'Cakupan unit opname tidak valid.',
            'items.required' => 'Isi jumlah stok fisik minimal pada 1 ukuran barang.',
            'items.min' => 'Isi jumlah stok fisik minimal pada 1 ukuran barang.',
            'items.*.barang_ukuran_id.distinct' => 'Tidak boleh ada SKU duplikat dalam satu opname.',
            'items.*.stok_fisik.integer' => 'Jumlah stok fisik harus berupa angka bulat.',
            'items.*.stok_fisik.min' => 'Jumlah stok fisik minimal 0.',
        ];
    }
}

