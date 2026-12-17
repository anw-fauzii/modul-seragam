@php
    $isEdit = isset($retur);
    $currentPesananId = old('pesanan_id', $isEdit ? $retur->pesanan_id : ($selectedPesananId ?? ''));
    $defaultItems = $isEdit
        ? $retur->details->map(fn ($detail): array => [
            'pesanan_detail_id' => $detail->pesanan_detail_id,
            'kuantitas' => $detail->kuantitas,
            'barang_ukuran_id' => $detail->barang_ukuran_id,
        ])->all()
        : [['pesanan_detail_id' => '', 'kuantitas' => 1, 'barang_ukuran_id' => '']];
    $items = old('items', $defaultItems);
    if (! is_array($items) || count($items) === 0) {
        $items = [['pesanan_detail_id' => '', 'kuantitas' => 1, 'barang_ukuran_id' => '']];
    }

    $pesananCatalog = $pesanans->mapWithKeys(fn ($pesanan): array => [
        $pesanan->id => $pesanan->details->map(fn ($detail): array => [
            'id' => $detail->id,
            'label' => trim(($detail->barangUkuran?->barang?->nama_barang ?? '-').' - Ukuran '.($detail->barangUkuran?->ukuran ?? '-')." (Qty beli: {$detail->kuantitas})"),
            'max_qty' => $detail->kuantitas,
        ])->values()->all(),
    ]);
@endphp

@if (! $isEdit)
    <x-seragam.barcode-scanner
        id="returFormReceiptScanner"
        label="Scan Barcode Struk Pembeli"
        placeholder="Scan barcode invoice pada struk (misal INV-241128001) untuk memilih pesanan otomatis..."
        hint="Otomatis memilih pesanan dan mengisi daftar item seragam yang bisa diretur."
        button-label="Pilih"
    />
@endif

<div class="row">
    <div class="col-md-12">
        <div class="position-relative form-group">
            <label for="pesanan_id">Pilih Pesanan <span class="text-danger">*</span></label>
            <select name="pesanan_id" id="pesanan_id"
                data-searchable-select data-placeholder="Cari invoice, nama siswa, atau kelas..."
                class="form-select @error('pesanan_id') border-red-500 @enderror">
                <option value="">Pilih Pesanan</option>
                @foreach ($pesanans as $pesanan)
                    <option value="{{ $pesanan->id }}" @selected($currentPesananId === $pesanan->id)>
                        {{ $pesanan->id }} - {{ $pesanan->nama_siswa }} ({{ $pesanan->kelas }}) [{{ $pesanan->status }}]
                    </option>
                @endforeach
            </select>
            <x-seragam.field-error name="pesanan_id" />
        </div>
    </div>
</div>

<div class="mt-2 mb-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <label class="mb-0">Item yang Diretur <span class="text-danger">*</span></label>
        <button type="button" id="addReturItemBtn" class="btn btn-sm btn-success">
            <i class="fa fa-plus mr-1"></i> Tambah Item Retur
        </button>
    </div>

    <x-seragam.field-error name="items" />

    <div class="table-responsive" style="overflow: visible;">
        <table class="table table-hover mb-0" id="returItemsTable">
            <thead>
                <tr>
                    <th style="width: 38%;">Item Pesanan</th>
                    <th style="width: 14%;">Kuantitas</th>
                    <th style="width: 38%;">Barang Pengganti (Opsional)</th>
                    <th style="width: 10%;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody id="returItemsBody">
                @foreach ($items as $idx => $item)
                    <tr class="retur-item-row">
                        <td>
                            <select name="items[{{ $idx }}][pesanan_detail_id]"
                                data-selected="{{ $item['pesanan_detail_id'] ?? '' }}"
                                data-searchable-select data-placeholder="Pilih Item Pesanan"
                                class="form-select retur-detail-select @error("items.{$idx}.pesanan_detail_id") border-red-500 @enderror">
                                <option value="">Pilih Item Pesanan</option>
                                @foreach ($pesananCatalog[$currentPesananId] ?? [] as $detailOption)
                                    <option value="{{ $detailOption['id'] }}" @selected((string) ($item['pesanan_detail_id'] ?? '') === (string) $detailOption['id'])>
                                        {{ $detailOption['label'] }}
                                    </option>
                                @endforeach
                            </select>
                            <x-seragam.field-error :name="'items.' . $idx . '.pesanan_detail_id'" />
                        </td>
                        <td>
                            <input type="number" name="items[{{ $idx }}][kuantitas]" min="1"
                                class="form-control retur-qty-input @error("items.{$idx}.kuantitas") border-red-500 @enderror"
                                value="{{ $item['kuantitas'] ?? 1 }}">
                            <x-seragam.field-error :name="'items.' . $idx . '.kuantitas'" />
                        </td>
                        <td>
                            <select name="items[{{ $idx }}][barang_ukuran_id]"
                                data-searchable-select data-placeholder="Pengembalian saja (atau cari pengganti)..."
                                class="form-select retur-replacement-select @error("items.{$idx}.barang_ukuran_id") border-red-500 @enderror">
                                <option value="">Pengembalian saja (tanpa pengganti)</option>
                                @foreach ($barangUkurans as $ukuran)
                                    <option value="{{ $ukuran->id }}" @selected(($item['barang_ukuran_id'] ?? '') === $ukuran->id)>
                                        [{{ $ukuran->barang?->unit ?? '-' }}] {{ $ukuran->barang?->nama_barang ?? '-' }} - {{ $ukuran->ukuran }} (Stok: {{ $ukuran->stok ?? 0 }})
                                    </option>
                                @endforeach
                            </select>
                            <x-seragam.field-error :name="'items.' . $idx . '.barang_ukuran_id'" />
                        </td>
                        <td class="text-center align-middle">
                            <button type="button" class="btn btn-sm btn-danger remove-retur-row" title="Hapus Baris">
                                <i class="fa fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<x-seragam.form-actions />

@section('js')
    <x-seragam.searchable-select-script />
    <x-seragam.barcode-scanner-script />
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const pesananCatalog = @js($pesananCatalog);
            const pesananSelect = document.getElementById('pesanan_id');
            const tbody = document.getElementById('returItemsBody');
            const addBtn = document.getElementById('addReturItemBtn');

            if (document.getElementById('returFormReceiptScanner') && typeof window.initSeragamBarcodeScanner === 'function') {
                window.initSeragamBarcodeScanner('returFormReceiptScanner', {
                    onScan: (rawCode) => {
                        const code = rawCode.trim();
                        const upper = code.toUpperCase();
                        const optionValues = Array.from(pesananSelect.options).map((opt) => opt.value).filter(Boolean);
                        const matchedId = optionValues.find((val) => val === code || val.toUpperCase() === upper)
                            || (code.length >= 5 ? optionValues.find((val) => val.toUpperCase().endsWith(upper)) : null);

                        if (!matchedId) {
                            return {
                                ok: false,
                                level: 'warning',
                                message: `Pesanan "${code}" tidak ditemukan atau berstatus Gagal.`,
                            };
                        }

                        pesananSelect.value = matchedId;
                        pesananSelect.dispatchEvent(new Event('searchable-select:refresh'));
                        pesananSelect.dispatchEvent(new Event('change'));

                        return {
                            ok: true,
                            level: 'success',
                            message: `Pesanan ${matchedId} dipilih. Silakan pilih item & pengganti di bawah.`,
                        };
                    },
                });
            }

            const populateDetailSelect = (selectEl, selectedVal = '') => {
                const options = pesananCatalog[pesananSelect.value] || [];
                selectEl.innerHTML = '<option value="">Pilih Item Pesanan</option>';
                options.forEach((opt) => {
                    const option = document.createElement('option');
                    option.value = String(opt.id);
                    option.textContent = opt.label;
                    if (String(selectedVal) === String(opt.id)) {
                        option.selected = true;
                    }
                    selectEl.appendChild(option);
                });
                selectEl.dispatchEvent(new Event('searchable-select:refresh'));
            };

            const reindexRows = () => {
                tbody.querySelectorAll('.retur-item-row').forEach((row, index) => {
                    row.querySelector('.retur-detail-select').name = `items[${index}][pesanan_detail_id]`;
                    row.querySelector('.retur-qty-input').name = `items[${index}][kuantitas]`;
                    row.querySelector('.retur-replacement-select').name = `items[${index}][barang_ukuran_id]`;
                });
            };

            pesananSelect.addEventListener('change', () => {
                tbody.querySelectorAll('.retur-detail-select').forEach((selectEl) => {
                    populateDetailSelect(selectEl);
                });
            });

            addBtn.addEventListener('click', () => {
                const template = tbody.querySelector('.retur-item-row');
                const clone = template.cloneNode(true);
                const detailSelect = clone.querySelector('.retur-detail-select');
                const replacementSelect = clone.querySelector('.retur-replacement-select');
                populateDetailSelect(detailSelect);
                detailSelect.value = '';
                clone.querySelector('.retur-qty-input').value = '1';
                replacementSelect.value = '';
                clone.querySelectorAll('.text-danger').forEach((el) => el.remove());
                clone.querySelectorAll('.border-red-500').forEach((el) => el.classList.remove('border-red-500'));
                tbody.appendChild(clone);
                window.initSearchableSelect(detailSelect);
                window.initSearchableSelect(replacementSelect);
                reindexRows();
            });

            tbody.addEventListener('click', (event) => {
                const removeBtn = event.target.closest('.remove-retur-row');
                if (!removeBtn) {
                    return;
                }
                if (tbody.querySelectorAll('.retur-item-row').length <= 1) {
                    return;
                }
                removeBtn.closest('.retur-item-row').remove();
                reindexRows();
            });
        });
    </script>
@endsection
