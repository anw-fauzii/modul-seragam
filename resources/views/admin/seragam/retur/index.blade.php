@extends('layouts.appui')

@section('title')
    <title>Retur Seragam</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Retur Seragam"
            subtitle="Kelola data pengembalian dan penukaran ukuran seragam siswa."
            icon="pe-7s-refresh-2"
            :create-route="route('admin.seragam.retur.create')"
            :create-policy-model="\App\Models\Admin\Seragam\Retur::class"
        />

        <x-seragam.receipt-scanner
            id="returReceiptScannerBox"
            label="Scan Barcode Struk untuk Proses Retur Cepat"
            hint="Scan barcode di bawah struk pembeli untuk langsung melihat detail transaksi dan membuka form retur pesanan tersebut."
            button-label="Cek Struk"
        />

        <div class="main-card card mb-3">
            <div class="card-body">
                <table class="mb-0 table table-hover table-striped" id="returTable">
                    <thead>
                        <tr>
                            <th style="width: 5%;" class="text-center">No</th>
                            <th>Kode Retur</th>
                            <th>Kode Pesanan</th>
                            <th>Siswa / Pemesan</th>
                            <th class="text-center">Jumlah Item</th>
                            <th>Tanggal Retur</th>
                            <th style="width: 12%; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <x-seragam.action-dropdown-script />
    <x-seragam.receipt-scanner-script />
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            window.initSeragamDataTable('#returTable', {
                ajaxUrl: @js(route('admin.seragam.retur.data')),
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                    { data: 'id', name: 'id' },
                    { data: 'pesanan_id', name: 'pesanan_id' },
                    { data: 'siswa', orderable: false, searchable: false },
                    { data: 'details_count', name: 'details_count', className: 'text-center' },
                    { data: 'created_at', name: 'created_at' },
                    { data: 'aksi', orderable: false, searchable: false, className: 'text-center' },
                ],
            });

            window.initSeragamReceiptLookupScanner({
                containerId: 'returReceiptScannerBox',
                lookupUrl: @js(route('admin.seragam.pesanan.lookup')),
                mode: 'retur',
            });
        });
    </script>
@endsection
