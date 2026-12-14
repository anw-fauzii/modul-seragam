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
        />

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

