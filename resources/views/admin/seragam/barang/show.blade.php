@extends('layouts.appui')

@section('title')
    <title>Kelola Ukuran &amp; Harga - {{ $barang->nama_barang }}</title>
@endsection

@section('content')
    @php
        $ukuranModels = $barang->ukurans->keyBy('id');
        $isUkuranLocked = static fn ($ukuran): bool => ((int) ($ukuran->stok_barangs_count ?? 0)
            + (int) ($ukuran->pesanan_details_count ?? 0)
            + (int) ($ukuran->retur_details_count ?? 0)
            + (int) ($ukuran->stock_opname_details_count ?? 0)) > 0;

        $defaultRows = $barang->ukurans->map(fn ($ukuran): array => [
            'id' => $ukuran->id,
            'ukuran' => $ukuran->ukuran,
            'harga_dasar' => $ukuran->harga_dasar,
            'harga_jual' => $ukuran->harga_jual,
            'diskon' => $ukuran->diskon ?? 0,
            'stok' => $ukuran->stok ?? 0,
            'locked' => $isUkuranLocked($ukuran),
        ])->all();

        $rows = old('rows', $defaultRows);
        if (! is_array($rows) || count($rows) === 0) {
            $rows = [[
                'id' => null,
                'ukuran' => '',
                'harga_dasar' => 0,
                'harga_jual' => 0,
                'diskon' => 0,
                'stok' => 0,
                'locked' => false,
            ]];
        }
    @endphp

    <div class="app-main__inner">
        <x-seragam.page-header
            :title="$barang->nama_barang"
            :subtitle="'Kode: ' . $barang->id . ' • Kelola semua varian ukuran dan harga sekaligus'"
            icon="pe-7s-box2"
            :back-route="route('admin.seragam.barang-ukuran.index')"
        >
            <x-slot:actions>
                <select id="barangBarcodePaper" class="form-select shadow-sm"
                    style="width: auto; min-width: 215px; min-height: 38px; border-radius: 8px; font-size: 0.82rem;"
                    aria-label="Ukuran Label Barcode">
                    @foreach (\App\Services\Admin\Seragam\SeragamPdfReportService::barcodePaperLabels() as $paperKey => $paperLabel)
                        <option value="{{ $paperKey }}" @selected($paperKey === \App\Services\Admin\Seragam\SeragamPdfReportService::DEFAULT_BARCODE_PAPER)>
                            {{ $paperLabel }}
                        </option>
                    @endforeach
                </select>
                <a href="{{ route('admin.seragam.barang.barcode-pdf', ['barang' => $barang, 'copies' => 1, 'paper' => \App\Services\Admin\Seragam\SeragamPdfReportService::DEFAULT_BARCODE_PAPER]) }}"
                    data-barcode-link="1"
                    class="btn btn-outline-secondary shadow-sm" style="border-radius: 8px;"
                    title="Cetak 1 stiker barcode polos per varian ukuran (XP-410B)">
                    <i class="fa fa-barcode mr-1"></i> Label Barcode (1/Ukuran)
                </a>
                <a href="{{ route('admin.seragam.barang.barcode-pdf', ['barang' => $barang, 'copies' => 'stock', 'paper' => \App\Services\Admin\Seragam\SeragamPdfReportService::DEFAULT_BARCODE_PAPER]) }}"
                    data-barcode-link="stock"
                    class="btn btn-danger shadow-sm" style="border-radius: 8px;"
                    title="Cetak stiker barcode polos sesuai jumlah stok tiap ukuran (XP-410B)">
                    <i class="fa fa-tags mr-1"></i> Label Barcode (Sesuai Stok)
                </a>
                <button type="button"
                    class="btn btn-primary shadow-sm js-barcode-print-trigger"
                    style="border-radius: 8px;"
                    data-barcode-url="{{ route('admin.seragam.barang-ukuran.barcode-pdf') }}"
                    data-barcode-title="[{{ $barang->unit }}] {{ $barang->nama_barang }} (Semua Ukuran)"
                    data-barang-id="{{ $barang->id }}"
                    title="Pilih jumlah cetak stiker per ukuran secara bebas">
                    <i class="fa fa-print mr-1"></i> Cetak Barcode (Custom)
                </button>
                @can('create', \App\Models\Admin\Seragam\StokBarang::class)
                    <a href="{{ route('admin.seragam.stok-barang.create', ['barang_id' => $barang->id]) }}"
                        class="btn btn-success shadow-sm" style="border-radius: 8px;">
                        <i class="fa fa-cubes mr-1"></i> Restock Massal
                    </a>
                @endcan
                @can('update', $barang)
                    <a href="{{ route('admin.seragam.barang.edit', $barang) }}"
                        class="btn btn-secondary shadow-sm" style="border-radius: 8px;">
                        <i class="fa fa-edit mr-1"></i> Edit Barang
                    </a>
                @endcan
            </x-slot:actions>
        </x-seragam.page-header>

        <div class="main-card card mb-3">
            <div class="card-header">Informasi Barang</div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-2">
                        <div class="small text-muted">Kode Barang</div>
                        <strong>{{ $barang->id }}</strong>
                    </div>
                    <div class="col-md-2 mb-2">
                        <div class="small text-muted">Unit</div>
                        <x-seragam.status-badge :value="$barang->unit" />
                    </div>
                    <div class="col-md-3 mb-2">
                        <div class="small text-muted">Kategori</div>
                        <strong>{{ $barang->kategori?->nama_kategori ?? '-' }}</strong>
                    </div>
                    <div class="col-md-4 mb-2">
                        <div class="small text-muted">Supplier</div>
                        <strong>{{ $barang->supplier?->nama_supplier ?? '-' }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="main-card card mb-3">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span>Kelola Ukuran &amp; Harga Massal</span>
                @can('update', $barang)
                    <div class="d-flex flex-wrap align-items-center gap-1">
                        <button type="button" class="btn btn-sm btn-outline-primary preset-size-btn" data-preset="alpha">
                            + Preset XS–4XL
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-primary preset-size-btn" data-preset="numeric">
                            + Preset Nomor 2–16
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-primary preset-size-btn" data-preset="dewasa">
                            + Preset Dewasa
                        </button>
                        <button type="button" id="addUkuranRowBtn" class="btn btn-sm btn-success">
                            <i class="fa fa-plus mr-1"></i> Tambah Baris
                        </button>
                    </div>
                @endcan
            </div>

            <div class="card-body">
                @can('update', $barang)
                    <!-- Toolbar Terapkan Harga ke Semua Baris -->
                    <div class="p-3 mb-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="small font-weight-bold text-slate-700 mb-2">
                            <i class="fa fa-magic text-orange-500 mr-1"></i> Terapkan Harga Massal ke Semua Baris
                        </div>
                        <div class="row align-items-end">
                            <div class="col-md-3 mb-2 mb-md-0">
                                <label class="small text-muted mb-1" for="bulkHargaDasar">Harga Dasar (Rp)</label>
                                <input type="number" id="bulkHargaDasar" min="0" class="form-control" placeholder="Contoh: 75000">
                            </div>
                            <div class="col-md-3 mb-2 mb-md-0">
                                <label class="small text-muted mb-1" for="bulkHargaJual">Harga Jual (Rp)</label>
                                <input type="number" id="bulkHargaJual" min="0" class="form-control" placeholder="Contoh: 110000">
                            </div>
                            <div class="col-md-2 mb-2 mb-md-0">
                                <label class="small text-muted mb-1" for="bulkDiskon">Diskon (Rp)</label>
                                <input type="number" id="bulkDiskon" min="0" class="form-control" value="0">
                            </div>
                            <div class="col-md-4 d-flex gap-2">
                                <button type="button" id="applyPriceAllBtn" class="btn btn-sm btn-primary py-2 px-3">
                                    Terapkan ke Semua
                                </button>
                                <button type="button" id="applyPriceNewBtn" class="btn btn-sm btn-secondary py-2 px-3">
                                    Baris Baru Saja
                                </button>
                            </div>
                        </div>
                    </div>
                @endcan

                <form method="POST" action="{{ route('admin.seragam.barang.ukuran-batch', $barang) }}" id="editForm">
                    @csrf
                    <x-seragam.field-error name="rows" />

                    <div class="table-responsive">
                        <table class="mb-0 table table-hover table-striped" id="batchUkuranTable">
                            <thead>
                                <tr>
                                    <th style="width: 13%;">Kode SKU</th>
                                    <th style="width: 15%;">Ukuran <span class="text-danger">*</span></th>
                                    <th style="width: 14%;">Harga Dasar</th>
                                    <th style="width: 14%;">Harga Jual</th>
                                    <th style="width: 11%;">Diskon</th>
                                    <th style="width: 14%;" class="text-right">Bersih / Margin</th>
                                    <th style="width: 11%;" class="text-center">Stok</th>
                                    <th style="width: 8%;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="batchUkuranBody">
                                @foreach ($rows as $idx => $row)
                                    @php
                                        $hasId = ! empty($row['id']);
                                        $locked = (bool) ($row['locked'] ?? false);
                                    @endphp
                                    <tr class="batch-ukuran-row" data-is-new="{{ $hasId ? '0' : '1' }}">
                                        <td class="align-middle">
                                            <input type="hidden" name="rows[{{ $idx }}][id]" class="row-id-input" value="{{ $row['id'] ?? '' }}">
                                            @if ($hasId)
                                                <strong class="small">{{ $row['id'] }}</strong>
                                            @else
                                                <span class="badge badge-info">Baru (Auto)</span>
                                            @endif
                                        </td>
                                        <td>
                                            <input type="text" name="rows[{{ $idx }}][ukuran]"
                                                class="form-control row-ukuran-input @error("rows.{$idx}.ukuran") border-red-500 @enderror"
                                                value="{{ $row['ukuran'] ?? '' }}" placeholder="S / M / 10">
                                            <x-seragam.field-error :name="'rows.' . $idx . '.ukuran'" />
                                        </td>
                                        <td>
                                            <input type="number" min="0" name="rows[{{ $idx }}][harga_dasar]"
                                                class="form-control row-harga-dasar @error("rows.{$idx}.harga_dasar") border-red-500 @enderror"
                                                value="{{ $row['harga_dasar'] ?? 0 }}">
                                            <x-seragam.field-error :name="'rows.' . $idx . '.harga_dasar'" />
                                        </td>
                                        <td>
                                            <input type="number" min="0" name="rows[{{ $idx }}][harga_jual]"
                                                class="form-control row-harga-jual @error("rows.{$idx}.harga_jual") border-red-500 @enderror"
                                                value="{{ $row['harga_jual'] ?? 0 }}">
                                            <x-seragam.field-error :name="'rows.' . $idx . '.harga_jual'" />
                                        </td>
                                        <td>
                                            <input type="number" min="0" name="rows[{{ $idx }}][diskon]"
                                                class="form-control row-diskon @error("rows.{$idx}.diskon") border-red-500 @enderror"
                                                value="{{ $row['diskon'] ?? 0 }}">
                                            <x-seragam.field-error :name="'rows.' . $idx . '.diskon'" />
                                        </td>
                                        <td class="text-right align-middle">
                                            <div class="font-weight-bold text-slate-800 row-net-preview">Rp 0</div>
                                            <div class="small row-margin-preview text-emerald-700">Margin Rp 0</div>
                                        </td>
                                        <td class="text-center align-middle">
                                            @if ($hasId)
                                                <input type="hidden" name="rows[{{ $idx }}][stok]" value="{{ $row['stok'] ?? 0 }}">
                                                <x-seragam.stock-pill :stok="$row['stok'] ?? 0" />
                                                @can('create', \App\Models\Admin\Seragam\StokBarang::class)
                                                    <div class="mt-1">
                                                        <a href="{{ route('admin.seragam.stok-barang.create', ['barang_ukuran_id' => $row['id']]) }}"
                                                            class="small text-orange-600 font-weight-semibold">
                                                            + Mutasi
                                                        </a>
                                                    </div>
                                                @endcan
                                            @else
                                                <input type="number" min="0" name="rows[{{ $idx }}][stok]"
                                                    class="form-control text-center row-stok-input"
                                                    value="{{ $row['stok'] ?? 0 }}" title="Stok awal varian baru">
                                            @endif
                                        </td>
                                        @php
                                            $ukuranModel = $hasId ? ($ukuranModels->get($row['id']) ?? new \App\Models\Admin\Seragam\BarangUkuran()) : null;
                                        @endphp
                                        <td class="text-center align-middle">
                                            <div class="d-inline-flex align-items-center justify-content-center gap-1">
                                                @if ($hasId)
                                                    <button type="button"
                                                        class="btn btn-sm btn-secondary js-barcode-print-trigger"
                                                        data-barcode-url="{{ route('admin.seragam.barang-ukuran.barcode-pdf') }}"
                                                        data-barcode-title="[{{ $barang->unit }}] {{ $barang->nama_barang }} — Uk. {{ $row['ukuran'] ?? '-' }} ({{ $row['id'] }})"
                                                        data-barang-ukuran-id="{{ $row['id'] }}"
                                                        data-barcode-stok="{{ (int) ($row['stok'] ?? 0) }}"
                                                        title="Cetak barcode ukuran ini (pilih berapa kali)">
                                                        <i class="fa fa-barcode"></i>
                                                    </button>
                                                @endif
                                                @if (! $hasId)
                                                    <button type="button" class="btn btn-sm btn-danger remove-new-row-btn" title="Hapus Baris Baru">
                                                        <i class="fa fa-times"></i>
                                                    </button>
                                                @elseif (! $locked && auth()->user()?->can('delete', $ukuranModel))
                                                    <button type="button"
                                                        class="btn btn-sm btn-danger delete-existing-ukuran-btn"
                                                        data-delete-form="delete-ukuran-{{ $row['id'] }}"
                                                        title="Hapus Ukuran">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                @else
                                                    <span class="badge badge-secondary" title="Sudah memiliki riwayat transaksi/stok">Terkunci</span>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @can('update', $barang)
                        <div class="mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="small text-muted">
                                Stok varian lama dikelola lewat menu <strong>Mutasi Stok / Restock Massal</strong> agar riwayat audit tetap tercatat.
                            </div>
                            <x-seragam.form-actions label="Simpan Semua Ukuran & Harga" />
                        </div>
                    @endcan
                </form>

                <!-- Form Hapus Varian Individual (di luar form batch agar tidak bersarang) -->
                @foreach ($barang->ukurans as $ukuran)
                    @if (! $isUkuranLocked($ukuran) && auth()->user()?->can('delete', $ukuran))
                        <form id="delete-ukuran-{{ $ukuran->id }}"
                            action="{{ route('admin.seragam.barang-ukuran.destroy', $ukuran) }}"
                            method="POST" class="d-none">
                            @csrf
                            @method('DELETE')
                        </form>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
@endsection

@section('js')
    <x-seragam.barcode-print-script />
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const tbody = document.getElementById('batchUkuranBody');
            const addBtn = document.getElementById('addUkuranRowBtn');
            const presets = {
                alpha: ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL'],
                numeric: ['2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12', '13', '14', '15', '16'],
                dewasa: ['S Dewasa', 'M Dewasa', 'L Dewasa', 'XL Dewasa'],
            };

            const formatRupiah = (amount) => 'Rp ' + Number(amount || 0).toLocaleString('id-ID');

            const recalculateRow = (row) => {
                const dasar = parseInt(row.querySelector('.row-harga-dasar')?.value || '0', 10);
                const jual = parseInt(row.querySelector('.row-harga-jual')?.value || '0', 10);
                const diskon = parseInt(row.querySelector('.row-diskon')?.value || '0', 10);
                const net = Math.max(0, jual - diskon);
                const margin = net - dasar;

                const netEl = row.querySelector('.row-net-preview');
                const marginEl = row.querySelector('.row-margin-preview');
                if (netEl) netEl.textContent = formatRupiah(net);
                if (marginEl) {
                    marginEl.textContent = `Margin ${formatRupiah(margin)}`;
                    marginEl.className = `small row-margin-preview ${margin >= 0 ? 'text-emerald-700' : 'text-rose-600'}`;
                }
            };

            const reindexRows = () => {
                tbody.querySelectorAll('.batch-ukuran-row').forEach((row, index) => {
                    row.querySelector('.row-id-input').name = `rows[${index}][id]`;
                    row.querySelector('.row-ukuran-input').name = `rows[${index}][ukuran]`;
                    row.querySelector('.row-harga-dasar').name = `rows[${index}][harga_dasar]`;
                    row.querySelector('.row-harga-jual').name = `rows[${index}][harga_jual]`;
                    row.querySelector('.row-diskon').name = `rows[${index}][diskon]`;
                    const stokInput = row.querySelector('input[name*="[stok]"]');
                    if (stokInput) stokInput.name = `rows[${index}][stok]`;
                });
            };

            const createNewRow = (ukuranLabel = '') => {
                const index = tbody.querySelectorAll('.batch-ukuran-row').length;
                const dasarDefault = document.getElementById('bulkHargaDasar')?.value || '0';
                const jualDefault = document.getElementById('bulkHargaJual')?.value || '0';
                const diskonDefault = document.getElementById('bulkDiskon')?.value || '0';

                const tr = document.createElement('tr');
                tr.className = 'batch-ukuran-row';
                tr.dataset.isNew = '1';
                tr.innerHTML = `
                    <td class="align-middle">
                        <input type="hidden" name="rows[${index}][id]" class="row-id-input" value="">
                        <span class="badge badge-info">Baru (Auto)</span>
                    </td>
                    <td>
                        <input type="text" name="rows[${index}][ukuran]" class="form-control row-ukuran-input" placeholder="S / M / 10">
                    </td>
                    <td>
                        <input type="number" min="0" name="rows[${index}][harga_dasar]" class="form-control row-harga-dasar" value="${Number(dasarDefault)}">
                    </td>
                    <td>
                        <input type="number" min="0" name="rows[${index}][harga_jual]" class="form-control row-harga-jual" value="${Number(jualDefault)}">
                    </td>
                    <td>
                        <input type="number" min="0" name="rows[${index}][diskon]" class="form-control row-diskon" value="${Number(diskonDefault)}">
                    </td>
                    <td class="text-right align-middle">
                        <div class="font-weight-bold text-slate-800 row-net-preview">Rp 0</div>
                        <div class="small row-margin-preview text-emerald-700">Margin Rp 0</div>
                    </td>
                    <td class="text-center align-middle">
                        <input type="number" min="0" name="rows[${index}][stok]" class="form-control text-center row-stok-input" value="0">
                    </td>
                    <td class="text-center align-middle">
                        <button type="button" class="btn btn-sm btn-danger remove-new-row-btn" title="Hapus Baris Baru">
                            <i class="fa fa-times"></i>
                        </button>
                    </td>
                `;
                tr.querySelector('.row-ukuran-input').value = ukuranLabel;
                tbody.appendChild(tr);
                recalculateRow(tr);
            };

            if (addBtn) {
                addBtn.addEventListener('click', () => {
                    createNewRow('');
                    reindexRows();
                });
            }

            document.querySelectorAll('.preset-size-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const list = presets[btn.dataset.preset] || [];
                    const existingSizes = new Set(
                        Array.from(tbody.querySelectorAll('.row-ukuran-input'))
                            .map((el) => el.value.trim().toLowerCase())
                            .filter(Boolean)
                    );

                    // Hapus 1 baris kosong bawaan jika belum diisi
                    const rows = tbody.querySelectorAll('.batch-ukuran-row');
                    if (rows.length === 1 && rows[0].dataset.isNew === '1' && rows[0].querySelector('.row-ukuran-input').value.trim() === '') {
                        rows[0].remove();
                    }

                    list.forEach((size) => {
                        if (!existingSizes.has(size.toLowerCase())) {
                            createNewRow(size);
                            existingSizes.add(size.toLowerCase());
                        }
                    });
                    reindexRows();
                });
            });

            const applyPrices = (onlyNew) => {
                const dasarVal = document.getElementById('bulkHargaDasar')?.value;
                const jualVal = document.getElementById('bulkHargaJual')?.value;
                const diskonVal = document.getElementById('bulkDiskon')?.value;

                tbody.querySelectorAll('.batch-ukuran-row').forEach((row) => {
                    if (onlyNew && row.dataset.isNew !== '1') {
                        return;
                    }
                    if (dasarVal !== '') row.querySelector('.row-harga-dasar').value = dasarVal;
                    if (jualVal !== '') row.querySelector('.row-harga-jual').value = jualVal;
                    if (diskonVal !== '') row.querySelector('.row-diskon').value = diskonVal;
                    recalculateRow(row);
                });
            };

            document.getElementById('applyPriceAllBtn')?.addEventListener('click', () => applyPrices(false));
            document.getElementById('applyPriceNewBtn')?.addEventListener('click', () => applyPrices(true));

            tbody.addEventListener('input', (event) => {
                const row = event.target.closest('.batch-ukuran-row');
                if (row) recalculateRow(row);
            });

            tbody.addEventListener('click', (event) => {
                const removeBtn = event.target.closest('.remove-new-row-btn');
                if (removeBtn) {
                    if (tbody.querySelectorAll('.batch-ukuran-row').length > 1) {
                        removeBtn.closest('.batch-ukuran-row').remove();
                        reindexRows();
                    }
                    return;
                }

                const deleteExistingBtn = event.target.closest('.delete-existing-ukuran-btn');
                if (deleteExistingBtn) {
                    const formId = deleteExistingBtn.dataset.deleteForm;
                    const form = document.getElementById(formId);
                    if (!form) return;

                    Swal.fire({
                        title: 'Konfirmasi Hapus Ukuran',
                        text: 'Apakah Anda yakin ingin menghapus varian ukuran ini?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Hapus',
                        cancelButtonText: 'Batal',
                        buttonsStyling: false,
                        customClass: {
                            confirmButton: 'btn btn-danger mx-1 px-4 py-2 text-sm rounded-lg',
                            cancelButton: 'btn btn-secondary mx-1 px-4 py-2 text-sm rounded-lg',
                        },
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                }
            });

            tbody.querySelectorAll('.batch-ukuran-row').forEach(recalculateRow);

            const paperSelect = document.getElementById('barangBarcodePaper');
            const barcodeBaseUrl = @js(route('admin.seragam.barang.barcode-pdf', ['barang' => $barang]));
            const syncBarcodeLinks = () => {
                const selectedPaper = paperSelect?.value || @js(\App\Services\Admin\Seragam\SeragamPdfReportService::DEFAULT_BARCODE_PAPER);
                document.querySelectorAll('a[data-barcode-link]').forEach((link) => {
                    const copies = link.dataset.barcodeLink || '1';
                    link.href = `${barcodeBaseUrl}?copies=${encodeURIComponent(copies)}&paper=${encodeURIComponent(selectedPaper)}`;
                });
            };
            paperSelect?.addEventListener('change', syncBarcodeLinks);
            syncBarcodeLinks();
        });
    </script>
@endsection
