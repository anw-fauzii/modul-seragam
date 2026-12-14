@extends('layouts.appui')

@section('title')
    <title>Edit Barang Seragam</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Perbarui Barang"
            subtitle="Perbarui data barang {{ $barang->id }}."
            icon="pe-7s-box2"
            :back-route="route('admin.seragam.barang.index')"
        />

        <div class="main-card card">
            <div class="card-header">
                Update Data
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.seragam.barang.update', $barang) }}" enctype="multipart/form-data" id="editForm">
                    @csrf
                    @method('PUT')
                    @include('admin.seragam.barang._form')
                </form>
            </div>
        </div>
    </div>
@endsection

