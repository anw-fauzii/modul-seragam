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
        : [];
    $rawItems = old('items', $defaultItems);
    $items = collect(is_array($rawItems) ? $rawItems : [])
        ->filter(fn ($row): bool => is_array($row) && trim((string) ($row['barang_ukuran_id'] ?? '')) !== '')
        ->values()
        ->all();

    $ukuranCatalog = $barangUkurans->mapWithKeys(fn ($u): array => [
        $u->id => [
            'id' => $u->id,
            'nama_barang' => $u->barang?->nama_barang ?? '-',
            'ukuran' => $u->ukuran,
            'nama' => ($u->barang?->nama_barang ?? '-') . ' - ' . $u->ukuran,
            'unit' => $u->barang?->unit ?? '-',
            'harga' => (int) $u->harga_jual,
            'diskon' => (int) ($u->diskon ?? 0),
            'harga_bersih' => (int) $u->hargaSetelahDiskon(),
            'stok' => (int) ($u->stok ?? 0),
        ],
    ]);
@endphp

@if ($isLegacyWithoutMaster)
    <div class="alert alert-info py-2 px-3 small mb-3 rounded-xl border border-sky-200 bg-sky-50 text-sky-900">
        <i class="fa fa-info-circle mr-1"></i>
        Transaksi ini berasal dari data historis (<strong>{{ $legacyNamaSiswa }}</strong> &mdash; Kelas <strong>{{ $legacyKelas ?? '-' }}</strong>).
        Pilih siswa aktif dari daftar di bawah jika ingin menautkannya langsung ke data master siswa.
    </div>
@endif

<div class="pesanan-pos-grid">
    {{-- Grid Kiri: Data Siswa & Ringkasan Pembayaran (selalu terlihat sejajar dengan item) --}}
    <div class="pesanan-pos-sidebar min-w-0">
        <div class="main-card card">
            <div class="card-header">
                <span>
                    <i class="fa fa-user-graduate text-primary mr-2"></i>
                    Data Siswa &amp; Transaksi
                </span>
                <span class="badge {{ $isEdit ? 'badge-info' : 'badge-primary' }}">
                    {{ $isEdit ? $pesanan->id : 'Transaksi Baru' }}
                </span>
            </div>

            <div class="card-body">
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

                <div class="grid grid-cols-2 gap-3 mb-3">
                    <div>
                        <label for="siswaKelasPreview">Kelas</label>
                        <input type="text" id="siswaKelasPreview" readonly
                            class="form-control bg-slate-50 text-slate-700 font-weight-semibold"
                            placeholder="Otomatis"
                            value="{{ $previewKelas }}">
                    </div>

                    <div>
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

                <div class="position-relative form-group mb-3">
                    <label for="nama_pemesan">Nama Pemesan <span class="text-danger">*</span></label>
                    <input name="nama_pemesan" id="nama_pemesan" placeholder="Otomatis nama siswa / isi wali" type="text"
                        maxlength="255"
                        class="form-control @error('nama_pemesan') border-red-500 @enderror"
                        value="{{ $val('nama_pemesan') }}">
                    <x-seragam.field-error name="nama_pemesan" />
                </div>

                <div class="rounded-xl border border-orange-200 bg-orange-50/70 p-3 mt-2">
                    <div class="d-flex justify-content-between align-items-center text-xs text-slate-600 mb-2">
                        <span>Total Item Dipilih</span>
                        <span id="pesananSummaryCount" class="font-weight-semibold text-slate-800">0 item &bull; 0 pcs</span>
                    </div>

                    <div class="d-flex justify-content-between align-items-baseline pt-2 border-t border-orange-200">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-700">Estimasi Total</span>
                        <span id="pesananGrandTotal" class="font-weight-bold text-orange-600" style="font-size: 1.35rem; line-height: 1.2;">Rp 0</span>
                    </div>

                    <div class="pesanan-submit-wrap mt-3">
                        <x-seragam.form-actions :label="$isEdit ? 'Perbarui Pesanan' : 'Simpan Pesanan'" />
                    </div>

                    <div class="text-center mt-2">
                        <a href="{{ route('admin.seragam.pesanan.index') }}" class="text-xs font-weight-semibold text-muted hover:text-slate-800 text-decoration-none">
                            Batal &amp; kembali ke daftar pesanan
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Grid Kanan: Scan Barcode & Daftar Item Pesanan (khusus input via scan) --}}
    <div class="min-w-0">
        <div class="main-card card">
            <div class="card-header">
                <span>
                    <i class="fa fa-shopping-basket text-primary mr-2"></i>
                    Item Pesanan <span class="text-danger">*</span>
                </span>
                <div class="d-flex align-items-center gap-2">
                    <span id="pesananRightBadge" class="badge badge-primary">0 item &bull; 0 pcs</span>
                    <button type="button" id="clearCartBtn" class="btn btn-sm btn-secondary hidden" title="Kosongkan daftar item">
                        <i class="fa fa-eraser mr-1"></i> Kosongkan
                    </button>
                </div>
            </div>

            <div class="card-body">
                <x-seragam.barcode-scanner
                    id="pesananBarcodeBox"
                    label="Scan Barcode Seragam (Kasir Cepat)"
                    placeholder="Scan barcode / ketik kode SKU + Enter..."
                    hint="Ukuran & barang hanya ditambahkan melalui scan label barcode SKU (scanner USB atau Kamera)."
                    button-label="Scan"
                    :autofocus="! $isEdit"
                />

                <x-seragam.field-error name="items" />

                <div class="table-responsive rounded-lg border border-slate-100">
                    <table class="table table-hover mb-0" id="pesananItemsTable">
                        <thead>
                            <tr>
                                <th>Barang &amp; Ukuran</th>
                                <th class="text-center" style="width: 118px;">Qty</th>
                                <th class="text-right" style="width: 110px;">Harga</th>
                                <th class="text-right" style="width: 118px;">Subtotal</th>
                                <th class="text-center" style="width: 52px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="pesananItemsBody">
                            <tr id="pesananEmptyRow" class="{{ count($items) > 0 ? 'hidden' : '' }}">
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="fa fa-barcode text-slate-300 mb-2" style="font-size: 1.65rem; display: block;"></i>
                                    Belum ada item. Scan label barcode SKU pada kotak di atas untuk menambahkan seragam.
                                </td>
                            </tr>
                            @foreach ($items as $idx => $item)
                                @php
                                    $skuId = (string) ($item['barang_ukuran_id'] ?? '');
                                    $skuInfo = $ukuranCatalog->get($skuId);
                                    $qtyVal = max(1, (int) ($item['kuantitas'] ?? 1));
                                @endphp
                                @if ($skuInfo)
                                    <tr class="pesanan-item-row" data-sku-id="{{ $skuId }}">
                                        <td>
                                            <input type="hidden" name="items[{{ $idx }}][barang_ukuran_id]" class="pesanan-sku-input" value="{{ $skuId }}">
                                            <div class="font-weight-semibold text-slate-900">
                                                <span class="badge badge-secondary mr-1">{{ $skuInfo['unit'] }}</span>
                                                {{ $skuInfo['nama_barang'] }}
                                            </div>
                                            <div class="small text-muted mt-0.5">
                                                Uk. <strong>{{ $skuInfo['ukuran'] }}</strong>
                                                &bull; {{ $skuId }}
                                                &bull; <span class="pesanan-stock-note">Stok: {{ $skuInfo['stok'] }}</span>
                                            </div>
                                            <x-seragam.field-error :name="'items.' . $idx . '.barang_ukuran_id'" />
                                            <x-seragam.field-error :name="'items.' . $idx . '.kuantitas'" />
                                        </td>
                                        <td class="text-center align-middle">
                                            <div class="pesanan-qty-stepper">
                                                <button type="button" class="pesanan-qty-dec" aria-label="Kurangi qty">&minus;</button>
                                                <input type="number" name="items[{{ $idx }}][kuantitas]" min="1"
                                                    class="pesanan-qty-input" value="{{ $qtyVal }}">
                                                <button type="button" class="pesanan-qty-inc" aria-label="Tambah qty">+</button>
                                            </div>
                                        </td>
                                        <td class="text-right align-middle pesanan-price-cell" style="white-space: nowrap;">
                                            Rp {{ number_format($skuInfo['harga_bersih'], 0, ',', '.') }}
                                        </td>
                                        <td class="text-right align-middle font-weight-bold text-slate-900 pesanan-subtotal-cell" style="white-space: nowrap;">
                                            Rp {{ number_format($skuInfo['harga_bersih'] * $qtyVal, 0, ',', '.') }}
                                        </td>
                                        <td class="text-center align-middle">
                                            <button type="button" class="btn btn-sm btn-danger remove-pesanan-row" title="Hapus Baris">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@section('js')
    <x-seragam.searchable-select-script />
    <x-seragam.barcode-scanner-script />
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const siswaSelect = document.getElementById('siswa_nis');
            const kelasPreview = document.getElementById('siswaKelasPreview');
            const pemesanInput = document.getElementById('nama_pemesan');

            const escapeHtml = (value) => String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');

            if (siswaSelect && kelasPreview && pemesanInput) {
                const syncSiswaMetadata = () => {
                    const selectedOption = siswaSelect.options[siswaSelect.selectedIndex];
                    if (!selectedOption || !siswaSelect.value) {
                        kelasPreview.value = '';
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
            const emptyRow = document.getElementById('pesananEmptyRow');
            const totalEl = document.getElementById('pesananGrandTotal');
            const summaryCountEl = document.getElementById('pesananSummaryCount');
            const rightBadgeEl = document.getElementById('pesananRightBadge');
            const clearCartBtn = document.getElementById('clearCartBtn');

            const formatRupiah = (amount) => 'Rp ' + Number(amount || 0).toLocaleString('id-ID');

            const recalculate = () => {
                let grandTotal = 0;
                const rows = Array.from(tbody.querySelectorAll('.pesanan-item-row'));
                let totalPcs = 0;

                rows.forEach((row) => {
                    const skuId = row.dataset.skuId || row.querySelector('.pesanan-sku-input')?.value || '';
                    const qtyInput = row.querySelector('.pesanan-qty-input');
                    const priceCell = row.querySelector('.pesanan-price-cell');
                    const subtotalCell = row.querySelector('.pesanan-subtotal-cell');
                    const stockNote = row.querySelector('.pesanan-stock-note');

                    const info = catalog[skuId] || null;
                    const qty = Math.max(1, parseInt(qtyInput.value || '1', 10) || 1);
                    const netPrice = info ? Math.max(0, info.harga - info.diskon) : 0;
                    const subtotal = netPrice * qty;

                    totalPcs += qty;
                    priceCell.textContent = formatRupiah(netPrice);
                    subtotalCell.textContent = formatRupiah(subtotal);
                    grandTotal += subtotal;

                    if (stockNote && info) {
                        if (qty > info.stok) {
                            stockNote.innerHTML = `<span class="text-rose-600 font-weight-semibold">Melebihi stok (sisa ${info.stok})</span>`;
                        } else {
                            stockNote.textContent = `Stok: ${info.stok}`;
                        }
                    }
                });

                emptyRow?.classList.toggle('hidden', rows.length > 0);
                clearCartBtn?.classList.toggle('hidden', rows.length === 0);

                if (totalEl) {
                    totalEl.textContent = formatRupiah(grandTotal);
                }

                const summaryLabel = `${rows.length} item \u2022 ${totalPcs} pcs`;
                if (summaryCountEl) summaryCountEl.textContent = summaryLabel;
                if (rightBadgeEl) rightBadgeEl.textContent = summaryLabel;
            };

            const reindexRows = () => {
                tbody.querySelectorAll('.pesanan-item-row').forEach((row, index) => {
                    row.querySelector('.pesanan-sku-input').name = `items[${index}][barang_ukuran_id]`;
                    row.querySelector('.pesanan-qty-input').name = `items[${index}][kuantitas]`;
                });
            };

            const highlightRow = (row) => {
                row.classList.add('bg-orange-50');
                row.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                setTimeout(() => row.classList.remove('bg-orange-50'), 900);
            };

            const addScannedSku = (skuId) => {
                const info = catalog[skuId];
                if (!info) return null;

                let targetRow = Array.from(tbody.querySelectorAll('.pesanan-item-row'))
                    .find((r) => (r.dataset.skuId || r.querySelector('.pesanan-sku-input')?.value) === skuId);
                let finalQty = 1;

                if (targetRow) {
                    const qtyInput = targetRow.querySelector('.pesanan-qty-input');
                    finalQty = Math.max(1, parseInt(qtyInput.value || '0', 10) + 1);
                    qtyInput.value = String(finalQty);
                } else {
                    const index = tbody.querySelectorAll('.pesanan-item-row').length;
                    const tr = document.createElement('tr');
                    tr.className = 'pesanan-item-row';
                    tr.dataset.skuId = skuId;
                    tr.innerHTML = `
                        <td>
                            <input type="hidden" name="items[${index}][barang_ukuran_id]" class="pesanan-sku-input" value="${escapeHtml(skuId)}">
                            <div class="font-weight-semibold text-slate-900">
                                <span class="badge badge-secondary mr-1">${escapeHtml(info.unit)}</span>
                                ${escapeHtml(info.nama_barang)}
                            </div>
                            <div class="small text-muted mt-0.5">
                                Uk. <strong>${escapeHtml(info.ukuran)}</strong>
                                &bull; ${escapeHtml(skuId)}
                                &bull; <span class="pesanan-stock-note">Stok: ${info.stok}</span>
                            </div>
                        </td>
                        <td class="text-center align-middle">
                            <div class="pesanan-qty-stepper">
                                <button type="button" class="pesanan-qty-dec" aria-label="Kurangi qty">&minus;</button>
                                <input type="number" name="items[${index}][kuantitas]" min="1" class="pesanan-qty-input" value="1">
                                <button type="button" class="pesanan-qty-inc" aria-label="Tambah qty">+</button>
                            </div>
                        </td>
                        <td class="text-right align-middle pesanan-price-cell" style="white-space: nowrap;">${formatRupiah(info.harga_bersih)}</td>
                        <td class="text-right align-middle font-weight-bold text-slate-900 pesanan-subtotal-cell" style="white-space: nowrap;">${formatRupiah(info.harga_bersih)}</td>
                        <td class="text-center align-middle">
                            <button type="button" class="btn btn-sm btn-danger remove-pesanan-row" title="Hapus Baris">
                                <i class="fa fa-trash"></i>
                            </button>
                        </td>
                    `;
                    tbody.appendChild(tr);
                    targetRow = tr;
                }

                recalculate();
                if (targetRow) highlightRow(targetRow);

                return { info, finalQty };
            };

            clearCartBtn?.addEventListener('click', () => {
                tbody.querySelectorAll('.pesanan-item-row').forEach((row) => row.remove());
                recalculate();
            });

            tbody.addEventListener('click', (event) => {
                const removeBtn = event.target.closest('.remove-pesanan-row');
                if (removeBtn) {
                    removeBtn.closest('.pesanan-item-row').remove();
                    reindexRows();
                    recalculate();
                    return;
                }

                const decBtn = event.target.closest('.pesanan-qty-dec');
                if (decBtn) {
                    const input = decBtn.closest('.pesanan-item-row')?.querySelector('.pesanan-qty-input');
                    if (input) {
                        input.value = String(Math.max(1, (parseInt(input.value || '1', 10) || 1) - 1));
                        recalculate();
                    }
                    return;
                }

                const incBtn = event.target.closest('.pesanan-qty-inc');
                if (incBtn) {
                    const input = incBtn.closest('.pesanan-item-row')?.querySelector('.pesanan-qty-input');
                    if (input) {
                        input.value = String(Math.max(1, (parseInt(input.value || '0', 10) || 0) + 1));
                        recalculate();
                    }
                }
            });

            tbody.addEventListener('change', (event) => {
                if (event.target.matches('.pesanan-qty-input')) {
                    event.target.value = String(Math.max(1, parseInt(event.target.value || '1', 10) || 1));
                    recalculate();
                }
            });

            tbody.addEventListener('input', (event) => {
                if (event.target.matches('.pesanan-qty-input')) {
                    recalculate();
                }
            });

            recalculate();

            const skuLookup = {};
            Object.keys(catalog).forEach((id) => {
                skuLookup[id.toUpperCase()] = id;
            });

            window.initSeragamBarcodeScanner('pesananBarcodeBox', {
                onScan: (rawCode) => {
                    const matchedId = skuLookup[rawCode.toUpperCase()];
                    if (!matchedId) {
                        return { ok: false, level: 'error', message: `Kode SKU "${rawCode}" tidak ditemukan.` };
                    }

                    const added = addScannedSku(matchedId);
                    if (!added) {
                        return { ok: false, level: 'error', message: `Kode SKU "${rawCode}" tidak tersedia.` };
                    }

                    if (added.info.stok < added.finalQty) {
                        return {
                            ok: true,
                            level: 'warning',
                            message: `[${added.info.unit}] ${added.info.nama} -> Qty ${added.finalQty} (Peringatan: stok sisa ${added.info.stok})`,
                        };
                    }

                    return {
                        ok: true,
                        level: 'success',
                        message: `[${added.info.unit}] ${added.info.nama} -> Qty ${added.finalQty} (Stok: ${added.info.stok})`,
                    };
                },
            });
        });
    </script>
@endsection
