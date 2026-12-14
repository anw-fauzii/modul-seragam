@extends('layouts.appui')

@section('title')
    <title>Edit Mutasi Stok</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Perbarui Mutasi Stok"
            subtitle="Perbarui catatan mutasi stok dan sinkronkan stok ukuran otomatis."
            icon="pe-7s-albums"
            :back-route="route('admin.seragam.stok-barang.index')"
        />

        <div class="main-card card">
            <div class="card-header">
                Update Data
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.seragam.stok-barang.update', $stokBarang) }}" id="editForm">
                    @csrf
                    @method('PUT')
                    @include('admin.seragam.stok-barang._form')
                </form>
            </div>
        </div>
    </div>
@endsection

