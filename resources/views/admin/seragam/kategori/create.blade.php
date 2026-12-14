@extends('layouts.appui')

@section('title')
    <title>Tambah Kategori Seragam</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Tambah Kategori"
            subtitle="Tambah data kategori barang baru."
            icon="pe-7s-ribbon"
            :back-route="route('admin.seragam.kategori.index')"
        />

        <div class="main-card card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.seragam.kategori.store') }}" id="createForm">
                    @csrf
                    @include('admin.seragam.kategori._form')
                </form>
            </div>
        </div>
    </div>
@endsection

