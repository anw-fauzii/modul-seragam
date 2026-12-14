<?php

namespace App\Http\Requests\Admin\Seragam;

use App\Models\Admin\Seragam\Pesanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PesananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $siswa = $this->input('nama_siswa');
        $pemesan = $this->input('nama_pemesan');
        $kelas = $this->input('kelas');

        $items = $this->input('items');
        if (is_array($items)) {
            $items = array_values(array_filter(
                $items,
                static fn (mixed $item): bool => is_array($item) && (($item['barang_ukuran_id'] ?? '') !== '' || ($item['kuantitas'] ?? '') !== '')
            ));
        }

        $this->merge([
            'nama_siswa' => is_string($siswa) ? trim($siswa) : $siswa,
            'nama_pemesan' => is_string($pemesan) ? trim($pemesan) : $pemesan,
            'kelas' => is_string($kelas) ? trim($kelas) : $kelas,
            'items' => $items,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nama_siswa' => ['required', 'string', 'max:255'],
            'nama_pemesan' => ['required', 'string', 'max:255'],
            'kelas' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', Rule::in(Pesanan::STATUSES)],
            'items' => ['required', 'array', 'min:1'],
            'items.*.barang_ukuran_id' => ['required', 'string', 'distinct', Rule::exists('seragam_barang_ukuran', 'id')],
            'items.*.kuantitas' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_siswa.required' => 'Nama siswa wajib diisi.',
            'nama_pemesan.required' => 'Nama pemesan wajib diisi.',
            'kelas.required' => 'Kelas wajib diisi.',
            'status.required' => 'Status pesanan wajib dipilih.',
            'status.in' => 'Status pesanan tidak valid.',
            'items.required' => 'Minimal harus ada 1 item pesanan.',
            'items.min' => 'Minimal harus ada 1 item pesanan.',
            'items.*.barang_ukuran_id.required' => 'Barang dan ukuran wajib dipilih.',
            'items.*.barang_ukuran_id.distinct' => 'Barang dan ukuran pada pesanan tidak boleh duplikat.',
            'items.*.barang_ukuran_id.exists' => 'Barang dan ukuran tidak valid.',
            'items.*.kuantitas.required' => 'Kuantitas wajib diisi.',
            'items.*.kuantitas.integer' => 'Kuantitas harus berupa angka bulat.',
            'items.*.kuantitas.min' => 'Kuantitas minimal 1.',
        ];
    }
}
