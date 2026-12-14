@extends('layouts.appui')

@section('title')
    <title>Data Barang Seragam</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Data Barang Seragam"
            subtitle="Kelola data master barang seragam dan perlengkapan per unit."
            icon="pe-7s-box2"
            :create-route="route('admin.seragam.barang.create')"
            :create-policy-model="\App\Models\Admin\Seragam\Barang::class"
        />

        <div class="main-card card mb-3">
            <div class="card-body">
                <x-seragam.filter-bar
                    :action="route('admin.seragam.barang.index')"
                    search-placeholder="Cari kode atau nama barang..."
                >
                    <div style="min-width: 140px;">
                        <select name="unit" class="form-select">
                            <option value="">Semua Unit</option>
                            @foreach ($options['units'] as $unit)
                                <option value="{{ $unit }}" @selected(request('unit') === $unit)>{{ $unit }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="min-width: 180px;">
                        <select name="kategori_id" class="form-select">
                            <option value="">Semua Kategori</option>
                            @foreach ($options['kategoris'] as $kategori)
                                <option value="{{ $kategori->id }}" @selected(request('kategori_id') === $kategori->id)>
                                    {{ $kategori->nama_kategori }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </x-seragam.filter-bar>

                <div class="table-responsive">
                    <table class="mb-0 table table-hover table-striped">
                        <thead>
                            <tr>
                                <th style="width: 5%;">No</th>
                                <th>Kode</th>
                                <th>Barang</th>
                                <th>Kategori</th>
                                <th>Supplier</th>
                                <th class="text-center">Unit</th>
                                <th class="text-center">Varian Ukuran</th>
                                <th class="text-center">Total Stok</th>
                                <th style="width: 15%; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($barangs as $index => $item)
                                <tr>
                                    <td>{{ ($barangs->firstItem() ?? 1) + $index }}</td>
                                    <td><strong>{{ $item->id }}</strong></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            @if ($item->foto)
                                                <img src="{{ asset('storage/' . $item->foto) }}" alt="{{ $item->nama_barang }}"
                                                    class="rounded" style="width: 36px; height: 36px; object-fit: cover;">
                                            @endif
                                            <a href="{{ route('admin.seragam.barang.show', $item) }}"
                                                class="font-weight-semibold text-slate-800 hover:text-orange-600">
                                                {{ $item->nama_barang }}
                                            </a>
                                        </div>
                                    </td>
                                    <td>{{ $item->kategori?->nama_kategori ?? '-' }}</td>
                                    <td>{{ $item->supplier?->nama_supplier ?? '-' }}</td>
                                    <td class="text-center">
                                        <x-seragam.status-badge :value="$item->unit" />
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-secondary">{{ $item->ukurans_count ?? 0 }}</span>
                                    </td>
                                    <td class="text-center">
                                        <strong>{{ (int) ($item->ukurans_sum_stok ?? 0) }}</strong>
                                    </td>
                                    <td class="text-center">
                                        <x-seragam.resource-actions
                                            :model="$item"
                                            :show-route="route('admin.seragam.barang.show', $item)"
                                            :edit-route="route('admin.seragam.barang.edit', $item)"
                                            :destroy-route="route('admin.seragam.barang.destroy', $item)"
                                        />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">
                                        <i class="fa fa-info-circle mr-1"></i> Belum ada data barang seragam.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-seragam.pagination-info :paginator="$barangs" />
            </div>
        </div>
    </div>
@endsection

@section('js')
    <x-seragam.action-dropdown-script />
@endsection

