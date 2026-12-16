@extends('layouts.appui')

@section('title')
    <title>Restock &amp; Mutasi Stok</title>
@endsection

@section('content')
    @php
        $initialMode = old('barang_ukuran_id') || ($selectedBarangUkuranId ?? null) ? 'single' : 'batch';
        $currentBarangId = old('barang_id', $selectedBarangId ?? '');
        $oldBatchItems = collect(old('items', []))->keyBy('barang_ukuran_id');

        $barangCatalog = $barangs->mapWithKeys(fn ($barang): array => [
            $barang->id => [
                'nama' => "[{$barang->unit}] {$barang->nama_barang}",
                'ukurans' => $barang->ukurans->map(fn ($u): array => [
                    'id' => $u->id,
                    'ukuran' => $u->ukuran,
                    'stok' => (int) ($u->stok ?? 0),
                ])->values()->all(),
            ],
        ]);
    @endphp

    <div class="app-main__inner">
        <x-seragam.page-header
            title="Restock & Mutasi Stok"
            subtitle="Catat barang masuk dari supplier atau penyesuaian opname sekaligus per barang."
            icon="pe-7s-albums"
            :back-route="route('admin.seragam.stok-barang.index')"
        />

        <div class="main-card card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <button type="button" id="tabBatchModeBtn"
                        class="btn btn-sm {{ $initialMode === 'batch' ? 'btn-primary' : 'btn-outline-secondary' }}">
                        <i class="fa fa-layer-group mr-1"></i> Restock Massal per Barang
                    </button>
                    <button type="button" id="tabSingleModeBtn"
                        class="btn btn-sm {{ $initialMode === 'single' ? 'btn-primary' : 'btn-outline-secondary' }}">
                        <i class="fa fa-cube mr-1"></i> Mutasi Satuan (1 SKU)
                    </button>
                </div>
            </div>

            <div class="card-body">
                <x-seragam.barcode-scanner
                    id="stokBarcodeBox"
                    label="Scan Barcode Cari SKU"
                    hint="Scan label barcode barang untuk langsung memilih varian ukuran pada mode aktif."
                    button-label="Pilih"
                />

                <!-- Panel 1: Mode Massal per Barang -->
                <div id="batchStokPanel" class="{{ $initialMode === 'batch' ? '' : 'hidden' }}">
                    <form method="POST" action="{{ route('admin.seragam.stok-barang.batch') }}" id="createForm">
                        @csrf

                        <div class="row align-items-end">
                            <div class="col-md-4">
                                <div class="position-relative form-group">
                                    <label for="batch_barang_id">Pilih Barang <span class="text-danger">*</span></label>
                                    <select name="barang_id" id="batch_barang_id"
                                        data-searchable-select data-placeholder="Ketik nama atau unit barang..."
                                        class="form-select @error('barang_id') border-red-500 @enderror">
                                        <option value="">Pilih Barang</option>
                                        @foreach ($barangs as $barang)
                                            <option value="{{ $barang->id }}" @selected($currentBarangId === $barang->id)>
                                                [{{ $barang->unit }}] {{ $barang->nama_barang }} ({{ $barang->ukurans->count() }} ukuran)
                                            </option>
                                        @endforeach
                                    </select>
                                    <x-seragam.field-error name="barang_id" />
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="position-relative form-group">
                                    <label for="batch_jenis">Jenis Mutasi</label>
                                    <select name="jenis" id="batch_jenis"
                                        data-searchable-select data-placeholder="Pilih Jenis"
                                        class="form-select @error('jenis') border-red-500 @enderror">
                                        @foreach ($manualJenisOptions ?? [] as $kode => $label)
                                            <option value="{{ $kode }}" @selected(old('jenis', \App\Models\Admin\Seragam\StokBarang::JENIS_RESTOCK) === $kode)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <x-seragam.field-error name="jenis" />
                                </div>
                            </div>

                            <div class="col-md-5">
                                <div class="position-relative form-group">
                                    <label for="bulkStokDelta">Isi Cepat Mutasi ke Semua Ukuran</label>
                                    <div class="d-flex gap-2">
                                        <input type="number" id="bulkStokDelta" class="form-control" placeholder="Contoh: 10 atau -2">
                                        <button type="button" id="applyBulkStokBtn" class="btn btn-sm btn-secondary px-3" style="white-space: nowrap;">
                                            Terapkan Semua
                                        </button>
                                        <button type="button" id="resetBulkStokBtn" class="btn btn-sm btn-outline-secondary px-3">
                                            Reset 0
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <div class="position-relative form-group">
                                    <label for="batch_keterangan">Keterangan / Surat Jalan Supplier</label>
                                    <input type="text" name="keterangan" id="batch_keterangan" maxlength="255"
                                        class="form-control @error('keterangan') border-red-500 @enderror"
                                        placeholder="Contoh: Restock awal semester dari CV. Seragam"
                                        value="{{ old('keterangan') }}">
                                    <x-seragam.field-error name="keterangan" />
                                </div>
                            </div>
                        </div>

                        <x-seragam.field-error name="items" />

                        <div class="table-responsive mt-2 mb-3">
                            <table class="mb-0 table table-hover table-striped">
                                <thead>
                                    <tr>
                                        <th style="width: 18%;">Kode SKU</th>
                                        <th style="width: 18%;">Ukuran</th>
                                        <th style="width: 16%;" class="text-center">Stok Saat Ini</th>
                                        <th style="width: 28%;">Mutasi Masuk (+) / Keluar (-)</th>
                                        <th style="width: 20%;" class="text-center">Estimasi Stok Akhir</th>
                                    </tr>
                                </thead>
                                <tbody id="batchStokBody">
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            Pilih barang terlebih dahulu untuk menampilkan seluruh varian ukurannya.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="small text-muted">
                                Hanya baris dengan nilai mutasi selain <strong>0</strong> yang akan disimpan.
                            </div>
                            <x-seragam.form-actions label="Simpan Mutasi Stok Massal" />
                        </div>
                    </form>
                </div>

                <!-- Panel 2: Mode Satuan -->
                <div id="singleStokPanel" class="{{ $initialMode === 'single' ? '' : 'hidden' }}">
                    <form method="POST" action="{{ route('admin.seragam.stok-barang.store') }}" id="singleCreateForm">
                        @csrf
                        @include('admin.seragam.stok-barang._form')
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <x-seragam.searchable-select-script />
    <x-seragam.barcode-scanner-script />
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const catalog = @js($barangCatalog);
            const oldItems = @js($oldBatchItems);

            const batchBtn = document.getElementById('tabBatchModeBtn');
            const singleBtn = document.getElementById('tabSingleModeBtn');
            const batchPanel = document.getElementById('batchStokPanel');
            const singlePanel = document.getElementById('singleStokPanel');

            const barangSelect = document.getElementById('batch_barang_id');
            const batchBody = document.getElementById('batchStokBody');

            const switchMode = (mode) => {
                const isBatch = mode === 'batch';
                batchPanel.classList.toggle('hidden', !isBatch);
                singlePanel.classList.toggle('hidden', isBatch);
                batchBtn.className = `btn btn-sm ${isBatch ? 'btn-primary' : 'btn-outline-secondary'}`;
                singleBtn.className = `btn btn-sm ${!isBatch ? 'btn-primary' : 'btn-outline-secondary'}`;
            };

            batchBtn.addEventListener('click', () => switchMode('batch'));
            singleBtn.addEventListener('click', () => switchMode('single'));

            const updateRowPreview = (row) => {
                const currentStock = parseInt(row.dataset.currentStock || '0', 10);
                const delta = parseInt(row.querySelector('.batch-stok-input')?.value || '0', 10) || 0;
                const finalStock = currentStock + delta;
                const badge = row.querySelector('.batch-final-badge');
                if (!badge) return;

                badge.textContent = String(finalStock);
                badge.className = `badge batch-final-badge ${finalStock <= 0 ? 'badge-danger' : (finalStock <= 5 ? 'badge-warning' : 'badge-success')}`;
            };

            const renderSizesForBarang = (barangId) => {
                const info = catalog[barangId] || null;
                if (!info || info.ukurans.length === 0) {
                    batchBody.innerHTML = `
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                ${barangId ? 'Barang ini belum memiliki varian ukuran.' : 'Pilih barang terlebih dahulu untuk menampilkan seluruh varian ukurannya.'}
                            </td>
                        </tr>
                    `;
                    return;
                }

                batchBody.innerHTML = '';
                info.ukurans.forEach((u, idx) => {
                    const prevVal = oldItems[u.id]?.stok ?? 0;
                    const tr = document.createElement('tr');
                    tr.className = 'batch-stok-row';
                    tr.dataset.currentStock = String(u.stok);
                    tr.innerHTML = `
                        <td class="align-middle">
                            <input type="hidden" name="items[${idx}][barang_ukuran_id]" value="${u.id}">
                            <strong>${u.id}</strong>
                        </td>
                        <td class="align-middle"><strong>${u.ukuran}</strong></td>
                        <td class="text-center align-middle">
                            <span class="badge ${u.stok <= 0 ? 'badge-danger' : (u.stok <= 5 ? 'badge-warning' : 'badge-success')}">${u.stok}</span>
                        </td>
                        <td>
                            <input type="number" name="items[${idx}][stok]" class="form-control batch-stok-input" value="${prevVal}" placeholder="0">
                        </td>
                        <td class="text-center align-middle">
                            <span class="badge badge-secondary batch-final-badge">${u.stok}</span>
                        </td>
                    `;
                    batchBody.appendChild(tr);
                    updateRowPreview(tr);
                });
            };

            barangSelect.addEventListener('change', () => {
                renderSizesForBarang(barangSelect.value);
            });

            batchBody.addEventListener('input', (event) => {
                const row = event.target.closest('.batch-stok-row');
                if (row) updateRowPreview(row);
            });

            document.getElementById('applyBulkStokBtn')?.addEventListener('click', () => {
                const val = document.getElementById('bulkStokDelta')?.value;
                if (val === '' || val === null) return;
                batchBody.querySelectorAll('.batch-stok-row').forEach((row) => {
                    row.querySelector('.batch-stok-input').value = val;
                    updateRowPreview(row);
                });
            });

            document.getElementById('resetBulkStokBtn')?.addEventListener('click', () => {
                document.getElementById('bulkStokDelta').value = '';
                batchBody.querySelectorAll('.batch-stok-row').forEach((row) => {
                    row.querySelector('.batch-stok-input').value = '0';
                    updateRowPreview(row);
                });
            });

            if (barangSelect.value) {
                renderSizesForBarang(barangSelect.value);
            }

            const skuMap = {};
            Object.entries(catalog).forEach(([barangId, info]) => {
                (info.ukurans || []).forEach((u) => {
                    skuMap[u.id.toUpperCase()] = { barangId, skuId: u.id, nama: `${info.nama} (${u.ukuran})` };
                });
            });

            window.initSeragamBarcodeScanner('stokBarcodeBox', {
                onScan: (rawCode) => {
                    const match = skuMap[rawCode.toUpperCase()];
                    if (!match) {
                        return { ok: false, level: 'error', message: `Kode SKU "${rawCode}" tidak ditemukan.` };
                    }

                    const isSingleMode = !singlePanel.classList.contains('hidden');
                    if (isSingleMode) {
                        const singleSelect = document.getElementById('barang_ukuran_id');
                        if (singleSelect) {
                            singleSelect.value = match.skuId;
                            singleSelect.dispatchEvent(new Event('searchable-select:refresh'));
                            document.getElementById('stok')?.focus();
                        }
                        return { ok: true, level: 'success', message: `SKU dipilih: ${match.nama}`, refocus: false };
                    }

                    barangSelect.value = match.barangId;
                    barangSelect.dispatchEvent(new Event('searchable-select:refresh'));
                    renderSizesForBarang(match.barangId);

                    const skuInput = batchBody.querySelector(`input[value="${match.skuId}"]`);
                    const row = skuInput?.closest('tr');
                    const qtyInput = row?.querySelector('.batch-stok-input');
                    if (row && qtyInput) {
                        row.classList.add('bg-orange-50');
                        setTimeout(() => row.classList.remove('bg-orange-50'), 1000);
                        qtyInput.focus();
                        qtyInput.select?.();
                    }

                    return { ok: true, level: 'success', message: `Barang & SKU siap: ${match.nama}`, refocus: false };
                },
            });
        });
    </script>
@endsection
