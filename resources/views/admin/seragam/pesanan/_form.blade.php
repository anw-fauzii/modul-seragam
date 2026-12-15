@php
    $isEdit = isset($pesanan);
    $val = fn (string $field, mixed $default = null): mixed => old($field, $isEdit ? $pesanan->{$field} : $default);

    $siswaOptions = $siswas ?? collect();
    $selectedSiswaNis = (string) old('siswa_nis', $isEdit ? ($pesanan->siswa_nis ?? '') : '');
    $selectedSiswa = $siswaOptions->firstWhere('nis', $selectedSiswaNis)
        ?? ($isEdit && $pesanan->relationLoaded('siswa') ? $pesanan->siswa : null);

    $legacyNamaSiswa = $isEdit ? $pesanan->getRawOriginal('nama_siswa') : null;
    $legacyKelas = $isEdit ? $pesanan->getRawOriginal('kelas') : null;
    $isLegacyWithoutMaster = $isEdit && blank($pesanan->siswa_nis) && is_string($legacyNamaSiswa) && trim($legacyNamaSiswa) !== '';

    $previewKelas = $selectedSiswa?->kelas?->nama_kelas
        ?? ($isLegacyWithoutMaster ? ($legacyKelas ?? '-') : '');

    $defaultItems = $isEdit
        ? $pesanan->details->map(fn ($detail): array => [
            'barang_ukuran_id' => $detail->barang_ukuran_id,
            'kuantitas' => $detail->kuantitas,
        ])->all()
        : [['barang_ukuran_id' => '', 'kuantitas' => 1]];
    $items = old('items', $defaultItems);
    if (! is_array($items) || count($items) === 0) {
        $items = [['barang_ukuran_id' => '', 'kuantitas' => 1]];
    }
    $ukuranCatalog = $barangUkurans->mapWithKeys(fn ($u): array => [
        $u->id => [
            'harga' => (int) $u->harga_jual,
            'diskon' => (int) ($u->diskon ?? 0),
            'stok' => (int) ($u->stok ?? 0),
        ],
    ]);
@endphp

@if ($isLegacyWithoutMaster)
    <div class="alert alert-info py-2 px-3 small mb-3">
        <i class="fa fa-info-circle mr-1"></i>
        Transaksi ini berasal dari data historis (<strong>{{ $legacyNamaSiswa }}</strong> &mdash; Kelas <strong>{{ $legacyKelas ?? '-' }}</strong>).
        Pilih siswa aktif dari daftar di bawah jika ingin menautkannya langsung ke data master siswa.
    </div>
@endif

<div class="row">
    <div class="col-md-4">
        <div class="position-relative form-group">
            <label for="siswa_nis">
                Siswa (Nama Lengkap)
                @unless ($isLegacyWithoutMaster)
                    <span class="text-danger">*</span>
                @endunless
            </label>
            <select name="siswa_nis" id="siswa_nis"
                data-searchable-select data-placeholder="Cari nama lengkap atau kelas siswa..."
                class="form-select @error('siswa_nis') border-red-500 @enderror">
                <option value="">Pilih Siswa</option>
                @foreach ($siswaOptions as $siswaOption)
                    @php
                        $namaKelasOpt = $siswaOption->kelas?->nama_kelas ?? 'Tanpa Kelas';
                    @endphp
                    <option value="{{ $siswaOption->nis }}"
                        data-nama="{{ $siswaOption->nama_lengkap }}"
                        data-kelas="{{ $siswaOption->kelas?->nama_kelas ?? '-' }}"
                        @selected($selectedSiswaNis === (string) $siswaOption->nis)>
                        {{ $siswaOption->nama_lengkap }} ({{ $namaKelasOpt }})
                    </option>
                @endforeach
            </select>
            <x-seragam.field-error name="siswa_nis" />
        </div>
    </div>

    <div class="col-md-2">
        <div class="position-relative form-group">
            <label for="siswaKelasPreview">Kelas</label>
            <input type="text" id="siswaKelasPreview" readonly
                class="form-control bg-slate-50 text-slate-700 font-weight-semibold"
                placeholder="Otomatis"
                value="{{ $previewKelas }}">
        </div>
    </div>

    <div class="col-md-3">
        <div class="position-relative form-group">
            <label for="nama_pemesan">Nama Pemesan <span class="text-danger">*</span></label>
            <input name="nama_pemesan" id="nama_pemesan" placeholder="Otomatis nama siswa / isi wali" type="text"
                maxlength="255"
                class="form-control @error('nama_pemesan') border-red-500 @enderror"
                value="{{ $val('nama_pemesan') }}">
            <x-seragam.field-error name="nama_pemesan" />
        </div>
    </div>

    <div class="col-md-3">
        <div class="position-relative form-group">
            <label for="status">Status Pesanan <span class="text-danger">*</span></label>
            <select name="status" id="status"
                data-searchable-select data-placeholder="Pilih Status"
                class="form-select @error('status') border-red-500 @enderror">
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected($val('status', 'Selesai') === $status)>{{ $status }}</option>
                @endforeach
            </select>
            <x-seragam.field-error name="status" />
        </div>
    </div>
</div>

<div class="mt-2 mb-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <label class="mb-0">Item Pesanan <span class="text-danger">*</span></label>
        <button type="button" id="addPesananItemBtn" class="btn btn-sm btn-success">
            <i class="fa fa-plus mr-1"></i> Tambah Item
        </button>
    </div>

    <x-seragam.field-error name="items" />

    <div class="table-responsive" style="overflow: visible;">
        <table class="table table-hover mb-0" id="pesananItemsTable">
            <thead>
                <tr>
                    <th style="width: 45%;">Barang &amp; Ukuran</th>
                    <th style="width: 15%;">Kuantitas</th>
                    <th style="width: 15%;" class="text-right">Harga</th>
                    <th style="width: 15%;" class="text-right">Subtotal</th>
                    <th style="width: 10%;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody id="pesananItemsBody">
                @foreach ($items as $idx => $item)
                    <tr class="pesanan-item-row">
                        <td>
                            <select name="items[{{ $idx }}][barang_ukuran_id]"
                                data-searchable-select data-placeholder="Cari barang, unit, atau ukuran..."
                                class="form-select pesanan-ukuran-select @error("items.{$idx}.barang_ukuran_id") border-red-500 @enderror">
                                <option value="">Pilih Barang &amp; Ukuran</option>
                                @foreach ($barangUkurans as $ukuran)
                                    <option value="{{ $ukuran->id }}" @selected(($item['barang_ukuran_id'] ?? '') === $ukuran->id)>
                                        [{{ $ukuran->barang?->unit ?? '-' }}] {{ $ukuran->barang?->nama_barang ?? '-' }} - {{ $ukuran->ukuran }} (Stok: {{ $ukuran->stok ?? 0 }})
                                    </option>
                                @endforeach
                            </select>
                            <x-seragam.field-error :name="'items.' . $idx . '.barang_ukuran_id'" />
                        </td>
                        <td>
                            <input type="number" name="items[{{ $idx }}][kuantitas]" min="1"
                                class="form-control pesanan-qty-input @error("items.{$idx}.kuantitas") border-red-500 @enderror"
                                value="{{ $item['kuantitas'] ?? 1 }}">
                            <x-seragam.field-error :name="'items.' . $idx . '.kuantitas'" />
                        </td>
                        <td class="text-right align-middle pesanan-price-cell">Rp 0</td>
                        <td class="text-right align-middle font-weight-bold pesanan-subtotal-cell">Rp 0</td>
                        <td class="text-center align-middle">
                            <button type="button" class="btn btn-sm btn-danger remove-pesanan-row" title="Hapus Baris">
                                <i class="fa fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3" class="text-right">Estimasi Total</th>
                    <th class="text-right" id="pesananGrandTotal">Rp 0</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<x-seragam.form-actions />

@section('js')
    <x-seragam.searchable-select-script />
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const siswaSelect = document.getElementById('siswa_nis');
            const kelasPreview = document.getElementById('siswaKelasPreview');
            const pemesanInput = document.getElementById('nama_pemesan');

            if (siswaSelect && kelasPreview && pemesanInput) {
                const syncSiswaMetadata = () => {
                    const selectedOption = siswaSelect.options[siswaSelect.selectedIndex];
                    if (!selectedOption || !siswaSelect.value) {
                        return;
                    }

                    const namaSiswa = selectedOption.dataset.nama || '';
                    const namaKelas = selectedOption.dataset.kelas || '-';
                    kelasPreview.value = namaKelas;

                    const currentPemesan = pemesanInput.value.trim();
                    const lastAutoName = pemesanInput.dataset.lastAutoName || '';
                    if (currentPemesan === '' || (pemesanInput.dataset.autofilled === '1' && currentPemesan === lastAutoName)) {
                        pemesanInput.value = namaSiswa;
                        pemesanInput.dataset.autofilled = '1';
                        pemesanInput.dataset.lastAutoName = namaSiswa;
                    }
                };

                pemesanInput.addEventListener('input', () => {
                    if (pemesanInput.value.trim() !== (pemesanInput.dataset.lastAutoName || '')) {
                        pemesanInput.dataset.autofilled = '0';
                    }
                });

                siswaSelect.addEventListener('change', syncSiswaMetadata);
            }

            const catalog = @js($ukuranCatalog);
            const tbody = document.getElementById('pesananItemsBody');
            const addBtn = document.getElementById('addPesananItemBtn');
            const totalEl = document.getElementById('pesananGrandTotal');

            const formatRupiah = (amount) => 'Rp ' + Number(amount || 0).toLocaleString('id-ID');

            const recalculate = () => {
                let grandTotal = 0;
                tbody.querySelectorAll('.pesanan-item-row').forEach((row) => {
                    const select = row.querySelector('.pesanan-ukuran-select');
                    const qtyInput = row.querySelector('.pesanan-qty-input');
                    const priceCell = row.querySelector('.pesanan-price-cell');
                    const subtotalCell = row.querySelector('.pesanan-subtotal-cell');

                    const info = catalog[select.value] || null;
                    const qty = Math.max(0, parseInt(qtyInput.value || '0', 10));
                    const netPrice = info ? Math.max(0, info.harga - info.diskon) : 0;
                    const subtotal = netPrice * qty;

                    priceCell.textContent = formatRupiah(netPrice);
                    subtotalCell.textContent = formatRupiah(subtotal);
                    grandTotal += subtotal;
                });

                totalEl.textContent = formatRupiah(grandTotal);
            };

            const reindexRows = () => {
                tbody.querySelectorAll('.pesanan-item-row').forEach((row, index) => {
                    row.querySelector('.pesanan-ukuran-select').name = `items[${index}][barang_ukuran_id]`;
                    row.querySelector('.pesanan-qty-input').name = `items[${index}][kuantitas]`;
                });
            };

            addBtn.addEventListener('click', () => {
                const template = tbody.querySelector('.pesanan-item-row');
                const clone = template.cloneNode(true);
                const select = clone.querySelector('.pesanan-ukuran-select');
                select.value = '';
                clone.querySelector('.pesanan-qty-input').value = '1';
                clone.querySelectorAll('.text-danger').forEach((el) => el.remove());
                clone.querySelectorAll('.border-red-500').forEach((el) => el.classList.remove('border-red-500'));
                tbody.appendChild(clone);
                window.initSearchableSelect(select);
                reindexRows();
                recalculate();
            });

            tbody.addEventListener('click', (event) => {
                const removeBtn = event.target.closest('.remove-pesanan-row');
                if (!removeBtn) {
                    return;
                }
                if (tbody.querySelectorAll('.pesanan-item-row').length <= 1) {
                    return;
                }
                removeBtn.closest('.pesanan-item-row').remove();
                reindexRows();
                recalculate();
            });

            tbody.addEventListener('change', (event) => {
                if (event.target.matches('.pesanan-ukuran-select, .pesanan-qty-input')) {
                    recalculate();
                }
            });

            tbody.addEventListener('input', (event) => {
                if (event.target.matches('.pesanan-qty-input')) {
                    recalculate();
                }
            });

            recalculate();
        });
    </script>
@endsection
