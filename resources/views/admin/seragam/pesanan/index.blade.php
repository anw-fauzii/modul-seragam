@extends('layouts.appui')

@section('title')
    <title>Pesanan Seragam</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Pesanan Seragam"
            subtitle="Kelola transaksi pemesanan seragam siswa dan status pembayaran."
            icon="pe-7s-cart"
            :create-route="route('admin.seragam.pesanan.create')"
            :create-policy-model="\App\Models\Admin\Seragam\Pesanan::class"
        >
            <button type="button" id="downloadPesananPdfBtn"
                class="btn btn-danger shadow-sm font-weight-bold text-uppercase" style="font-size: 0.78rem;">
                <i class="fa fa-file-pdf mr-1"></i> Download PDF Penjualan
            </button>
        </x-seragam.page-header>

        <div class="main-card card mb-3">
            <div class="card-body">
                <form id="pesananFilterForm" class="mb-3 pb-3 border-b border-slate-100">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div style="min-width: 190px;">
                            <select name="status" class="form-select" data-searchable-select data-placeholder="Semua Status">
                                <option value="">Semua Status</option>
                                @foreach ($statuses as $status)
                                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="button" data-dt-reset class="btn btn-secondary btn-sm px-3 py-2">
                            Reset Filter
                        </button>
                    </div>
                </form>

                <table class="mb-0 table table-hover table-striped" id="pesananTable">
                    <thead>
                        <tr>
                            <th style="width: 5%;" class="text-center">No</th>
                            <th>Kode Invoice</th>
                            <th>Siswa</th>
                            <th>Pemesan</th>
                            <th>Kelas</th>
                            <th>Item</th>
                            <th class="text-right">Total</th>
                            <th class="text-center">Status</th>
                            <th>Petugas</th>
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
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const table = window.initSeragamDataTable('#pesananTable', {
                ajaxUrl: @js(route('admin.seragam.pesanan.data')),
                filterSelector: '#pesananFilterForm',
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                    { data: 'id', name: 'id' },
                    { data: 'nama_siswa', name: 'nama_siswa' },
                    { data: 'nama_pemesan', name: 'nama_pemesan' },
                    { data: 'kelas', name: 'kelas' },
                    { data: 'details_count', name: 'details_count' },
                    { data: 'total_harga', name: 'total_harga', className: 'text-right' },
                    { data: 'status', name: 'status', className: 'text-center' },
                    { data: 'petugas', orderable: false, searchable: false },
                    { data: 'aksi', orderable: false, searchable: false, className: 'text-center' },
                ],
            });

            document.getElementById('downloadPesananPdfBtn')?.addEventListener('click', () => {
                window.downloadSeragamFilteredPdf(@js(route('admin.seragam.pesanan.pdf')), '#pesananFilterForm', table);
            });
        });
    </script>
@endsection
