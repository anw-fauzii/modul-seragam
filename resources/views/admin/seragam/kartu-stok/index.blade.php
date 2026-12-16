@extends('layouts.appui')

@section('title')
    <title>Kartu Stok Seragam</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Kartu Stok (Stock Card)"
            subtitle="Lacak riwayat lengkap keluar-masuk stok per SKU dari restock, penjualan, retur, dan stock opname."
            icon="pe-7s-note2"
            :back-route="$ledger !== null ? route('admin.seragam.kartu-stok.index') : null"
        >
            @if ($ledger !== null)
                <a href="{{ route('admin.seragam.kartu-stok.pdf', $ledger['filters']) }}"
                    class="btn btn-danger shadow-sm font-weight-bold text-uppercase" style="font-size: 0.78rem;">
                    <i class="fa fa-file-pdf mr-1"></i> Download PDF Kartu Stok
                </a>
                @can('create', \App\Models\Admin\Seragam\StokBarang::class)
                    <a href="{{ route('admin.seragam.stok-barang.create', ['barang_ukuran_id' => $ledger['ukuran']->id]) }}"
                        class="btn btn-success shadow-sm font-weight-bold text-uppercase" style="font-size: 0.78rem;">
                        <i class="fa fa-plus mr-1"></i> Mutasi SKU Ini
                    </a>
                @endcan
            @endif
            @can('viewAny', \App\Models\Admin\Seragam\StockOpname::class)
                <a href="{{ route('admin.seragam.stock-opname.index') }}"
                    class="btn btn-warning shadow-sm font-weight-bold text-uppercase" style="font-size: 0.78rem;">
                    <i class="fa fa-balance-scale mr-1"></i> Stock Opname
                </a>
            @endcan
        </x-seragam.page-header>

        <div class="main-card card mb-4">
            <div class="card-body">
                <x-seragam.barcode-scanner
                    id="kartuBarcodeBox"
                    label="Scan Barcode Buka Kartu Stok SKU"
                    hint="Scan barcode pada label atau dus barang untuk langsung membuka buku besar pergerakan stok SKU."
                    button-label="Buka"
                />

                <form method="GET" action="{{ route('admin.seragam.kartu-stok.index') }}" id="kartuStokFilterForm">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-3 align-items-end">
                        <div class="lg:col-span-2">
                            <label for="barang_ukuran_id" class="small font-weight-bold text-slate-600 mb-1">Pilih Barang &amp; Ukuran (SKU)</label>
                            <select name="barang_ukuran_id" id="barang_ukuran_id"
                                data-searchable-select data-placeholder="Cari kode SKU, nama barang, atau ukuran..."
                                class="form-select">
                                <option value="">Semua SKU (Ringkasan)</option>
                                @foreach ($barangUkurans as $u)
                                    <option value="{{ $u->id }}" @selected(($filters['barang_ukuran_id'] ?? '') === $u->id)>
                                        [{{ $u->barang?->unit ?? '-' }}] {{ $u->barang?->nama_barang ?? '-' }} &mdash; {{ $u->ukuran }} ({{ $u->id }} | Stok: {{ $u->stok ?? 0 }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="dari" class="small font-weight-bold text-slate-600 mb-1">Dari Tanggal</label>
                            <input type="date" name="dari" id="dari" class="form-control" value="{{ $filters['dari'] ?? '' }}">
                        </div>

                        <div>
                            <label for="sampai" class="small font-weight-bold text-slate-600 mb-1">Sampai Tanggal</label>
                            <input type="date" name="sampai" id="sampai" class="form-control" value="{{ $filters['sampai'] ?? '' }}">
                        </div>

                        <div>
                            <label for="sumber" class="small font-weight-bold text-slate-600 mb-1">Sumber Aktivitas</label>
                            <select name="sumber" id="sumber" data-searchable-select data-placeholder="Semua Aktivitas" class="form-select">
                                <option value="">Semua Aktivitas</option>
                                @foreach ($sumberOptions as $key => $label)
                                    <option value="{{ $key }}" @selected(($filters['sumber'] ?? '') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                        <button type="submit" class="btn btn-primary btn-sm px-4 py-2 font-weight-bold">
                            <i class="fa fa-search mr-1"></i> Tampilkan Kartu Stok
                        </button>
                        <a href="{{ route('admin.seragam.kartu-stok.index') }}" class="btn btn-secondary btn-sm px-3 py-2">
                            Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>

        @if ($ledger !== null)
            @php
                $sku = $ledger['ukuran'];
                $sum = $ledger['summary'];
                $entries = $ledger['entries'];
            @endphp

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
                <x-seragam.kpi-card
                    label="Saldo Awal Periode"
                    :value="number_format($sum['saldo_awal'], 0, ',', '.') . ' pcs'"
                    :sublabel="$sum['unrecorded_opening'] !== 0 ? 'Termasuk saldo awal historis ' . number_format($sum['unrecorded_opening'], 0, ',', '.') . ' pcs' : 'Saldo akumulasi sebelum periode'"
                    icon="fa-archive"
                    color="sky"
                />
                <x-seragam.kpi-card
                    label="Total Stok Masuk (+)"
                    :value="'+' . number_format($sum['total_masuk'], 0, ',', '.') . ' pcs'"
                    sublabel="Restock, retur kembali, opname lebih"
                    icon="fa-arrow-circle-up"
                    color="emerald"
                />
                <x-seragam.kpi-card
                    label="Total Stok Keluar (-)"
                    :value="'-' . number_format($sum['total_keluar'], 0, ',', '.') . ' pcs'"
                    sublabel="Penjualan, tukar retur, opname kurang"
                    icon="fa-arrow-circle-down"
                    color="rose"
                />
                <x-seragam.kpi-card
                    label="Saldo Akhir / Stok Aktual"
                    :value="number_format($sum['saldo_akhir'], 0, ',', '.') . ' pcs'"
                    :sublabel="'Stok master: ' . number_format($sum['stok_aktual'], 0, ',', '.') . ' pcs • ' . $sum['jumlah_transaksi'] . ' aktivitas'"
                    icon="fa-check-circle"
                    color="amber"
                />
            </div>

            <div class="main-card card mb-4">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <strong>{{ $sku->barang?->nama_barang ?? '-' }}</strong>
                        <span class="badge badge-secondary ml-1">Ukuran {{ $sku->ukuran }}</span>
                        <span class="small text-muted ml-2">Kode: {{ $sku->id }} &bull; {{ $sku->barang?->kategori?->nama_kategori ?? '-' }}</span>
                    </div>
                    <x-seragam.status-badge :value="$sku->barang?->unit ?? '-'" />
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="mb-0 table table-hover table-striped">
                            <thead>
                                <tr>
                                    <th style="width: 5%;" class="text-center">No</th>
                                    <th style="width: 14%;">Waktu</th>
                                    <th style="width: 15%;">Sumber</th>
                                    <th style="width: 14%;">Referensi</th>
                                    <th>Keterangan / Siswa</th>
                                    <th style="width: 12%;">Petugas</th>
                                    <th style="width: 8%;" class="text-center">Masuk</th>
                                    <th style="width: 8%;" class="text-center">Keluar</th>
                                    <th style="width: 8%;" class="text-center">Saldo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="bg-slate-50">
                                    <td class="text-center text-muted">-</td>
                                    <td class="text-muted">{{ $ledger['filters']['dari'] !== '' ? \Carbon\Carbon::parse($ledger['filters']['dari'])->format('d/m/Y') : 'Awal' }}</td>
                                    <td>{!! \App\Support\SeragamHtml::badge('Saldo Awal', 'secondary') !!}</td>
                                    <td class="text-muted">-</td>
                                    <td class="font-weight-semibold text-slate-700">Saldo awal sebelum pergerakan periode</td>
                                    <td class="text-muted">-</td>
                                    <td class="text-center text-muted">-</td>
                                    <td class="text-center text-muted">-</td>
                                    <td class="text-center font-weight-bold">{{ number_format($sum['saldo_awal'], 0, ',', '.') }}</td>
                                </tr>
                                @forelse ($entries as $idx => $entry)
                                    <tr>
                                        <td class="text-center">{{ $idx + 1 }}</td>
                                        <td>{{ \Carbon\Carbon::parse($entry['trx_at'])->format('d/m/Y H:i') }}</td>
                                        <td>{!! \App\Support\SeragamHtml::badge($entry['sumber_label'], $entry['badge_color']) !!}</td>
                                        <td>
                                            @if ($entry['ref_url'])
                                                <a href="{{ $entry['ref_url'] }}" class="font-weight-bold text-orange-600">
                                                    {{ $entry['ref_code'] }}
                                                </a>
                                            @else
                                                <span class="font-weight-semibold text-slate-700">{{ $entry['ref_code'] }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $entry['keterangan'] }}</td>
                                        <td>{{ $entry['petugas'] }}</td>
                                        <td class="text-center font-weight-bold text-emerald-700">
                                            {{ $entry['masuk'] > 0 ? '+' . number_format($entry['masuk'], 0, ',', '.') : '-' }}
                                        </td>
                                        <td class="text-center font-weight-bold text-rose-600">
                                            {{ $entry['keluar'] > 0 ? '-' . number_format($entry['keluar'], 0, ',', '.') : '-' }}
                                        </td>
                                        <td class="text-center font-weight-bold text-slate-900">
                                            {{ number_format($entry['saldo_setelah'], 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center text-muted py-4">
                                            Tidak ada aktivitas stok pada filter periode/sumber yang dipilih.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="bg-orange-50/70">
                                    <th colspan="6" class="text-right">TOTAL PERGERAKAN &amp; SALDO AKHIR</th>
                                    <th class="text-center text-emerald-700">+{{ number_format($sum['total_masuk'], 0, ',', '.') }}</th>
                                    <th class="text-center text-rose-600">-{{ number_format($sum['total_keluar'], 0, ',', '.') }}</th>
                                    <th class="text-center">{{ number_format($sum['saldo_akhir'], 0, ',', '.') }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        @else
            <div class="main-card card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span>Ringkasan Pergerakan Stok Seluruh SKU</span>
                    <div style="min-width: 170px;">
                        <form id="kartuSummaryFilterForm">
                            <select name="unit" class="form-select" data-searchable-select data-placeholder="Semua Unit">
                                <option value="">Semua Unit</option>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit }}">{{ $unit }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <table class="mb-0 table table-hover table-striped" id="kartuStokSummaryTable">
                        <thead>
                            <tr>
                                <th style="width: 5%;" class="text-center">No</th>
                                <th>Kode SKU</th>
                                <th>Barang &amp; Kategori</th>
                                <th class="text-center">Unit</th>
                                <th class="text-center">Ukuran</th>
                                <th class="text-center">Total Masuk</th>
                                <th class="text-center">Total Keluar</th>
                                <th class="text-center">Stok Aktual</th>
                                <th style="width: 12%; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection

@section('js')
    <x-seragam.barcode-scanner-script />
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const skuSelect = document.getElementById('barang_ukuran_id');
            if (skuSelect) {
                const skuLookup = {};
                Array.from(skuSelect.options).forEach((opt) => {
                    if (opt.value) skuLookup[opt.value.toUpperCase()] = opt.value;
                });

                skuSelect.addEventListener('change', () => {
                    if (skuSelect.value) {
                        document.getElementById('kartuStokFilterForm')?.submit();
                    }
                });

                window.initSeragamBarcodeScanner('kartuBarcodeBox', {
                    onScan: (rawCode) => {
                        const matched = skuLookup[rawCode.toUpperCase()];
                        if (!matched) {
                            return { ok: false, level: 'error', message: `Kode SKU "${rawCode}" tidak ditemukan.` };
                        }
                        skuSelect.value = matched;
                        skuSelect.dispatchEvent(new Event('searchable-select:refresh'));
                        document.getElementById('kartuStokFilterForm')?.submit();
                        return { ok: true, level: 'success', message: `Membuka Kartu Stok ${matched}...`, refocus: false };
                    },
                });
            }

            if (document.getElementById('kartuStokSummaryTable')) {
                window.initSeragamDataTable('#kartuStokSummaryTable', {
                    ajaxUrl: @js(route('admin.seragam.kartu-stok.data')),
                    filterSelector: '#kartuSummaryFilterForm',
                    columns: [
                        { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                        { data: 'id', name: 'id' },
                        { data: 'barang', name: 'barang' },
                        { data: 'unit', name: 'unit', className: 'text-center' },
                        { data: 'ukuran', name: 'ukuran', className: 'text-center' },
                        { data: 'total_masuk', name: 'total_masuk', className: 'text-center' },
                        { data: 'total_keluar', name: 'total_keluar', className: 'text-center' },
                        { data: 'stok_aktual', name: 'stok_aktual', className: 'text-center' },
                        { data: 'aksi', orderable: false, searchable: false, className: 'text-center' },
                    ],
                });
            }
        });
    </script>
@endsection
