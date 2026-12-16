@extends('layouts.appui')

@section('title')
    <title>Edit Ukuran Barang</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Perbarui Ukuran Barang"
            subtitle="Perbarui varian ukuran {{ $barangUkuran->id }}."
            icon="pe-7s-ticket"
            :back-route="route('admin.seragam.barang-ukuran.index')"
        >
            <x-slot:actions>
                <button type="button"
                    class="btn btn-primary shadow-sm js-barcode-print-trigger"
                    style="border-radius: 8px;"
                    data-barcode-url="{{ route('admin.seragam.barang-ukuran.barcode-pdf') }}"
                    data-barcode-title="[{{ $barangUkuran->barang?->unit ?? '-' }}] {{ $barangUkuran->barang?->nama_barang ?? '-' }} — Uk. {{ $barangUkuran->ukuran }} ({{ $barangUkuran->id }})"
                    data-barang-ukuran-id="{{ $barangUkuran->id }}"
                    data-barcode-stok="{{ (int) ($barangUkuran->stok ?? 0) }}">
                    <i class="fa fa-barcode mr-1"></i> Cetak Label Barcode
                </button>
            </x-slot:actions>
        </x-seragam.page-header>

        <div class="main-card card">
            <div class="card-header">
                Update Data
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.seragam.barang-ukuran.update', $barangUkuran) }}" id="editForm">
                    @csrf
                    @method('PUT')
                    @include('admin.seragam.barang-ukuran._form')
                </form>
            </div>
        </div>
    </div>
@endsection

