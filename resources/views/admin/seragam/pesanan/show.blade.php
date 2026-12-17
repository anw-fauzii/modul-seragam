@extends('layouts.appui')

@section('title')
    <title>Detail Pesanan - {{ $pesanan->id }}</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            :title="'Pesanan ' . $pesanan->id"
            :subtitle="'Siswa: ' . $pesanan->nama_siswa . ' (' . $pesanan->kelas . ')'"
            icon="pe-7s-cart"
            :back-route="route('admin.seragam.pesanan.index')"
        >
            <x-slot:actions>
                @can('update', $pesanan)
                    @if ($pesanan->status === 'Pending')
                        <form id="showLunasiForm" action="{{ route('admin.seragam.pesanan.lunasi', $pesanan) }}" method="POST" class="d-inline">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="print_struk" id="showLunasiPrintInput" value="0">
                            <button type="button" id="showLunasiBtn"
                                class="btn btn-success shadow-sm" style="border-radius: 8px;"
                                title="Tandai pesanan Pending ini sudah dibayar / lunas">
                                <i class="fa fa-check-circle mr-1"></i> Tandai Lunas
                            </button>
                        </form>
                    @endif
                @endcan
                <button type="button" id="printStrukNowBtn"
                    class="btn btn-primary shadow-sm" style="border-radius: 8px;"
                    title="Langsung cetak struk thermal 80mm (Iware C-80BT)">
                    <i class="fa fa-print mr-1"></i> Cetak Struk 80mm
                </button>
                <a href="{{ route('admin.seragam.pesanan.struk-pdf', $pesanan) }}"
                    class="btn btn-outline-secondary shadow-sm" style="border-radius: 8px;"
                    title="Download file PDF struk 80mm">
                    <i class="fa fa-receipt mr-1"></i> Download PDF 80mm
                </a>
                @can('create', \App\Models\Admin\Seragam\Retur::class)
                    @if ($pesanan->status !== 'Gagal')
                        <a href="{{ route('admin.seragam.retur.create', ['pesanan_id' => $pesanan->id]) }}"
                            class="btn btn-warning shadow-sm" style="border-radius: 8px;">
                            <i class="fa fa-undo mr-1"></i> Proses Retur
                        </a>
                    @endif
                @endcan
                @can('update', $pesanan)
                    <a href="{{ route('admin.seragam.pesanan.edit', $pesanan) }}"
                        class="btn btn-secondary shadow-sm" style="border-radius: 8px;">
                        <i class="fa fa-edit mr-1"></i> Edit Pesanan
                    </a>
                @endcan
            </x-slot:actions>
        </x-seragam.page-header>

        <div class="main-card card mb-3">
            <div class="card-header">Informasi Pesanan</div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-2">
                        <div class="small text-muted">Kode Invoice</div>
                        <strong>{{ $pesanan->id }}</strong>
                    </div>
                    <div class="col-md-3 mb-2">
                        <div class="small text-muted">Nama Siswa</div>
                        <strong>{{ $pesanan->nama_siswa }}</strong>
                    </div>
                    <div class="col-md-3 mb-2">
                        <div class="small text-muted">Nama Pemesan</div>
                        <strong>{{ $pesanan->nama_pemesan }}</strong>
                    </div>
                    <div class="col-md-3 mb-2">
                        <div class="small text-muted">Kelas</div>
                        <strong>{{ $pesanan->kelas }}</strong>
                    </div>
                    <div class="col-md-3 mb-2">
                        <div class="small text-muted">Status</div>
                        <x-seragam.status-badge :value="$pesanan->status" />
                    </div>
                    <div class="col-md-3 mb-2">
                        <div class="small text-muted">Total Harga</div>
                        <strong>Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}</strong>
                    </div>
                    <div class="col-md-3 mb-2">
                        <div class="small text-muted">Petugas</div>
                        <strong>{{ $pesanan->user?->name ?? '-' }}</strong>
                    </div>
                    <div class="col-md-3 mb-2">
                        <div class="small text-muted">Waktu Transaksi</div>
                        <strong>{{ $pesanan->created_at?->format('d/m/Y H:i') ?? '-' }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="main-card card mb-3">
            <div class="card-header">Rincian Item Pesanan</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="mb-0 table table-hover table-striped">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode Ukuran</th>
                                <th>Barang</th>
                                <th>Ukuran</th>
                                <th class="text-center">Kuantitas</th>
                                <th class="text-right">Harga</th>
                                <th class="text-right">Diskon</th>
                                <th class="text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pesanan->details as $index => $detail)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td><strong>{{ $detail->barang_ukuran_id }}</strong></td>
                                    <td>{{ $detail->barangUkuran?->barang?->nama_barang ?? '-' }}</td>
                                    <td>{{ $detail->barangUkuran?->ukuran ?? '-' }}</td>
                                    <td class="text-center">{{ $detail->kuantitas }}</td>
                                    <td class="text-right">Rp {{ number_format($detail->harga, 0, ',', '.') }}</td>
                                    <td class="text-right">Rp {{ number_format($detail->diskon, 0, ',', '.') }}</td>
                                    <td class="text-right"><strong>Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if ($pesanan->returs->isNotEmpty())
            <div class="main-card card mb-3">
                <div class="card-header">Riwayat Retur Terkait</div>
                <div class="card-body">
                    @foreach ($pesanan->returs as $retur)
                        <div class="mb-3">
                            <div class="font-weight-bold mb-1">
                                <a href="{{ route('admin.seragam.retur.show', $retur) }}" class="text-orange-600">
                                    {{ $retur->id }}
                                </a>
                                <span class="small text-muted ml-2">{{ $retur->created_at?->format('d/m/Y H:i') ?? '-' }}</span>
                            </div>
                            <ul class="mb-0 pl-4 small">
                                @foreach ($retur->details as $rDetail)
                                    <li>
                                        {{ $rDetail->pesananDetail?->barangUkuran?->barang?->nama_barang ?? '-' }}
                                        ({{ $rDetail->pesananDetail?->barangUkuran?->ukuran ?? '-' }})
                                        &times; {{ $rDetail->kuantitas }}
                                        @if ($rDetail->barangUkuran)
                                            &rarr; Diganti dengan {{ $rDetail->barangUkuran->barang?->nama_barang ?? '-' }} ({{ $rDetail->barangUkuran->ukuran }})
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <iframe id="strukPrintFrame" class="d-none" title="Cetak Struk 80mm" aria-hidden="true"></iframe>
    </div>
@endsection

@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const printBtn = document.getElementById('printStrukNowBtn');
            const frame = document.getElementById('strukPrintFrame');
            const printUrl = @js(route('admin.seragam.pesanan.struk-pdf', ['pesanan' => $pesanan, 'print' => 1]));

            const triggerStrukPrint = () => {
                if (!frame) {
                    window.open(printUrl, '_blank');
                    return;
                }

                frame.onload = () => {
                    try {
                        frame.contentWindow?.focus();
                        frame.contentWindow?.print();
                    } catch (err) {
                        window.open(printUrl, '_blank');
                    }
                };
                frame.src = `${printUrl}&t=${Date.now()}`;
            };

            printBtn?.addEventListener('click', triggerStrukPrint);

            const showLunasiBtn = document.getElementById('showLunasiBtn');
            const showLunasiForm = document.getElementById('showLunasiForm');
            const showLunasiPrintInput = document.getElementById('showLunasiPrintInput');

            showLunasiBtn?.addEventListener('click', async () => {
                if (!showLunasiForm) return;
                if (typeof window.Swal !== 'function') {
                    if (showLunasiPrintInput) showLunasiPrintInput.value = '1';
                    showLunasiForm.submit();
                    return;
                }

                const result = await Swal.fire({
                    title: 'Pelunasan Pesanan',
                    html: `
                        <div class="text-left" style="font-size: 0.9rem;">
                            <p class="mb-2">Tandai pesanan <strong>{{ e($pesanan->id) }}</strong> sebesar <strong>Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}</strong> sebagai <strong>Selesai / Lunas</strong>?</p>
                            <div class="small text-muted">Stok tidak dipotong ulang karena sudah berkurang saat transaksi dibuat.</div>
                        </div>
                    `,
                    icon: 'question',
                    showCancelButton: true,
                    showDenyButton: true,
                    confirmButtonText: '<i class="fa fa-print mr-1"></i> Lunasi &amp; Cetak Struk 80mm',
                    denyButtonText: '<i class="fa fa-check mr-1"></i> Lunasi Saja',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#ea580c',
                    denyButtonColor: '#059669',
                });

                if (result.isConfirmed || result.isDenied) {
                    if (showLunasiPrintInput) {
                        showLunasiPrintInput.value = result.isConfirmed ? '1' : '0';
                    }
                    showLunasiForm.submit();
                }
            });

            @if (session('auto_print_struk'))
                setTimeout(triggerStrukPrint, 250);
            @endif
        });
    </script>
@endsection

