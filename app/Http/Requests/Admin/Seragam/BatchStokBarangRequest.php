<?php

namespace App\Http\Requests\Admin\Seragam;

use App\Models\Admin\Seragam\BarangUkuran;
use App\Models\Admin\Seragam\StokBarang;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BatchStokBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $jenis = $this->input('jenis');
        $keterangan = $this->input('keterangan');
        $items = $this->input('items');

        $payload = [
            'jenis' => is_string($jenis) && trim($jenis) !== '' ? trim($jenis) : StokBarang::JENIS_RESTOCK,
            'keterangan' => is_string($keterangan) && trim($keterangan) !== '' ? trim($keterangan) : null,
        ];

        if (is_array($items)) {
            $filtered = [];
            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $qtyRaw = $item['stok'] ?? null;
                if ($qtyRaw === null || $qtyRaw === '' || (is_numeric($qtyRaw) && (int) $qtyRaw === 0)) {
                    continue;
                }

                $filtered[] = [
                    'barang_ukuran_id' => $item['barang_ukuran_id'] ?? '',
                    'stok' => $qtyRaw,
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
            'barang_id' => ['required', 'string', Rule::exists('seragam_barang', 'id')],
            'jenis' => ['nullable', 'string', Rule::in(StokBarang::MANUAL_JENIS)],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.barang_ukuran_id' => ['required', 'string', 'distinct', Rule::exists('seragam_barang_ukuran', 'id')],
            'items.*.stok' => ['required', 'integer', 'not_in:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $barangId = (string) $this->input('barang_id');
                $items = $this->input('items', []);
                $ukuranIds = array_column($items, 'barang_ukuran_id');

                $validIds = BarangUkuran::query()
                    ->where('barang_id', $barangId)
                    ->whereIn('id', $ukuranIds)
                    ->pluck('id')
                    ->flip()
                    ->all();

                foreach ($items as $index => $item) {
                    if (! isset($validIds[$item['barang_ukuran_id']])) {
                        $validator->errors()->add("items.{$index}.barang_ukuran_id", 'Ukuran tidak termasuk pada barang yang dipilih.');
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
            'barang_id.required' => 'Barang wajib dipilih.',
            'barang_id.exists' => 'Barang tidak ditemukan.',
            'jenis.in' => 'Jenis mutasi stok tidak valid.',
            'items.required' => 'Minimal isi jumlah mutasi stok (selain 0) pada 1 ukuran.',
            'items.min' => 'Minimal isi jumlah mutasi stok (selain 0) pada 1 ukuran.',
            'items.*.stok.integer' => 'Jumlah mutasi stok harus berupa angka bulat.',
            'items.*.stok.not_in' => 'Jumlah mutasi stok tidak boleh bernilai 0.',
        ];
    }
}
