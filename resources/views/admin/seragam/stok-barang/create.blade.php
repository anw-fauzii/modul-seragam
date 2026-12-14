@extends('layouts.appui')

@section('title')
    <title>Catat Mutasi Stok</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Catat Mutasi Stok"
            subtitle="Tambah atau sesuaikan stok barang seragam secara tercatat."
            icon="pe-7s-albums"
            :back-route="route('admin.seragam.stok-barang.index')"
        />

        <div class="main-card card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.seragam.stok-barang.store') }}" id="createForm">
                    @csrf
                    @include('admin.seragam.stok-barang._form')
                </form>
            </div>
        </div>
    </div>
@endsection

