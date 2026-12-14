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

        <div class="main-card card mb-3">
            <div class="card-body">
                <x-seragam.filter-bar
                    :action="route('admin.seragam.retur.index')"
                    search-placeholder="Cari kode retur, kode invoice, atau nama siswa..."
                />

                <div class="table-responsive">
                    <table class="mb-0 table table-hover table-striped">
                        <thead>
                            <tr>
                                <th style="width: 5%;">No</th>
                                <th>Kode Retur</th>
                                <th>Kode Pesanan</th>
                                <th>Siswa / Pemesan</th>
                                <th class="text-center">Jumlah Item</th>
                                <th>Tanggal Retur</th>
                                <th style="width: 12%; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($returs as $index => $item)
                                <tr>
                                    <td>{{ ($returs->firstItem() ?? 1) + $index }}</td>
                                    <td>
                                        <a href="{{ route('admin.seragam.retur.show', $item) }}"
                                            class="font-weight-bold text-slate-800 hover:text-orange-600">
                                            {{ $item->id }}
                                        </a>
                                    </td>
                                    <td>
                                        @if ($item->pesanan)
                                            <a href="{{ route('admin.seragam.pesanan.show', $item->pesanan) }}"
                                                class="font-weight-semibold text-orange-600">
                                                {{ $item->pesanan_id }}
                                            </a>
                                        @else
                                            {{ $item->pesanan_id }}
                                        @endif
                                    </td>
                                    <td>
                                        {{ $item->pesanan?->nama_siswa ?? '-' }}
                                        <div class="small text-muted">
                                            Pemesan: {{ $item->pesanan?->nama_pemesan ?? '-' }} ({{ $item->pesanan?->kelas ?? '-' }})
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-info">{{ $item->details_count ?? $item->details->count() }} item</span>
                                    </td>
                                    <td>{{ $item->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                    <td class="text-center">
                                        <x-seragam.resource-actions
                                            :model="$item"
                                            :show-route="route('admin.seragam.retur.show', $item)"
                                            :edit-route="route('admin.seragam.retur.edit', $item)"
                                            :destroy-route="route('admin.seragam.retur.destroy', $item)"
                                        />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        <i class="fa fa-info-circle mr-1"></i> Belum ada data retur seragam.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-seragam.pagination-info :paginator="$returs" />
            </div>
        </div>
    </div>
@endsection

@section('js')
    <x-seragam.action-dropdown-script />
@endsection

