@extends('layouts.appui')

@section('title')
    <title>Tambah Barang Seragam</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Tambah Barang"
            subtitle="Tambah data master barang seragam baru."
            icon="pe-7s-box2"
            :back-route="route('admin.seragam.barang.index')"
        />

        <div class="main-card card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.seragam.barang.store') }}" enctype="multipart/form-data" id="createForm">
                    @csrf
                    @include('admin.seragam.barang._form')
                </form>
            </div>
        </div>
    </div>
@endsection

