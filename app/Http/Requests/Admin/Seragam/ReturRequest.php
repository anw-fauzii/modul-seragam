<?php

namespace App\Http\Requests\Admin\Seragam;

use App\Models\Admin\Seragam\PesananDetail;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ReturRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $items = $this->input('items');
        if (is_array($items)) {
            $normalized = [];
            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }
                if (($item['pesanan_detail_id'] ?? '') === '' && ($item['kuantitas'] ?? '') === '') {
                    continue;
                }
                $normalized[] = [
                    'pesanan_detail_id' => $item['pesanan_detail_id'] ?? null,
                    'kuantitas' => $item['kuantitas'] ?? null,
                    'barang_ukuran_id' => isset($item['barang_ukuran_id']) && $item['barang_ukuran_id'] !== ''
                        ? $item['barang_ukuran_id']
                        : null,
                ];
            }

            $this->merge(['items' => $normalized]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'pesanan_id' => ['required', 'string', Rule::exists('seragam_pesanan', 'id')],
            'items' => ['required', 'array', 'min:1'],
            'items.*.pesanan_detail_id' => ['required', 'integer', 'distinct', Rule::exists('seragam_pesanan_detail', 'id')],
            'items.*.kuantitas' => ['required', 'integer', 'min:1'],
            'items.*.barang_ukuran_id' => ['nullable', 'string', Rule::exists('seragam_barang_ukuran', 'id')],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $pesananId = (string) $this->input('pesanan_id');
                $items = $this->input('items', []);
                $detailIds = array_column($items, 'pesanan_detail_id');

                $details = PesananDetail::query()
                    ->whereIn('id', $detailIds)
                    ->get()
                    ->keyBy('id');

                foreach ($items as $index => $item) {
                    $detail = $details->get((int) $item['pesanan_detail_id']);
                    if (! $detail || $detail->pesanan_id !== $pesananId) {
                        $validator->errors()->add("items.{$index}.pesanan_detail_id", 'Item detail tidak sesuai dengan pesanan yang dipilih.');

                        continue;
                    }

                    if ((int) $item['kuantitas'] > $detail->kuantitas) {
                        $validator->errors()->add(
                            "items.{$index}.kuantitas",
                            "Kuantitas retur tidak boleh melebihi jumlah pembelian ({$detail->kuantitas})."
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
            'pesanan_id.required' => 'Pesanan wajib dipilih.',
            'pesanan_id.exists' => 'Pesanan tidak ditemukan.',
            'items.required' => 'Minimal harus ada 1 item yang diretur.',
            'items.min' => 'Minimal harus ada 1 item yang diretur.',
            'items.*.pesanan_detail_id.required' => 'Item pesanan wajib dipilih.',
            'items.*.pesanan_detail_id.distinct' => 'Item pesanan yang diretur tidak boleh duplikat.',
            'items.*.pesanan_detail_id.exists' => 'Item pesanan tidak valid.',
            'items.*.kuantitas.required' => 'Kuantitas retur wajib diisi.',
            'items.*.kuantitas.integer' => 'Kuantitas retur harus berupa angka bulat.',
            'items.*.kuantitas.min' => 'Kuantitas retur minimal 1.',
            'items.*.barang_ukuran_id.exists' => 'Barang pengganti tidak valid.',
        ];
    }
}
