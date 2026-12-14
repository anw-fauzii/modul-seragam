@extends('layouts.appui')

@section('title')
    <title>Tambah Ukuran Barang</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Tambah Ukuran Barang"
            subtitle="Tambah varian ukuran dan harga untuk barang seragam."
            icon="pe-7s-ticket"
            :back-route="route('admin.seragam.barang-ukuran.index')"
        />

        <div class="main-card card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.seragam.barang-ukuran.store') }}" id="createForm">
                    @csrf
                    @include('admin.seragam.barang-ukuran._form')
                </form>
            </div>
        </div>
    </div>
@endsection

