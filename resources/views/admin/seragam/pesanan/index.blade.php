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
        />

        <div class="main-card card mb-3">
            <div class="card-body">
                <x-seragam.filter-bar
                    :action="route('admin.seragam.pesanan.index')"
                    search-placeholder="Cari kode invoice, nama siswa, pemesan, atau kelas..."
                >
                    <div style="min-width: 160px;">
                        <select name="status" class="form-select">
                            <option value="">Semua Status</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                    </div>
                </x-seragam.filter-bar>

                <div class="table-responsive">
                    <table class="mb-0 table table-hover table-striped">
                        <thead>
                            <tr>
                                <th style="width: 5%;">No</th>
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
                        <tbody>
                            @forelse ($pesanans as $index => $item)
                                <tr>
                                    <td>{{ ($pesanans->firstItem() ?? 1) + $index }}</td>
                                    <td>
                                        <a href="{{ route('admin.seragam.pesanan.show', $item) }}"
                                            class="font-weight-bold text-slate-800 hover:text-orange-600">
                                            {{ $item->id }}
                                        </a>
                                        <div class="small text-muted">{{ $item->created_at?->format('d/m/Y H:i') ?? '-' }}</div>
                                    </td>
                                    <td>{{ $item->nama_siswa }}</td>
                                    <td>{{ $item->nama_pemesan }}</td>
                                    <td>{{ $item->kelas }}</td>
                                    <td>
                                        <span class="badge badge-secondary">{{ $item->details_count ?? $item->details->count() }} item</span>
                                    </td>
                                    <td class="text-right">
                                        <strong>Rp {{ number_format($item->total_harga, 0, ',', '.') }}</strong>
                                    </td>
                                    <td class="text-center">
                                        <x-seragam.status-badge :value="$item->status" />
                                    </td>
                                    <td>{{ $item->user?->name ?? '-' }}</td>
                                    <td class="text-center">
                                        <x-seragam.resource-actions
                                            :model="$item"
                                            :show-route="route('admin.seragam.pesanan.show', $item)"
                                            :edit-route="route('admin.seragam.pesanan.edit', $item)"
                                            :destroy-route="route('admin.seragam.pesanan.destroy', $item)"
                                        />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="text-center text-muted py-4">
                                        <i class="fa fa-info-circle mr-1"></i> Belum ada data pesanan seragam.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-seragam.pagination-info :paginator="$pesanans" />
            </div>
        </div>
    </div>
@endsection

@section('js')
    <x-seragam.action-dropdown-script />
@endsection

