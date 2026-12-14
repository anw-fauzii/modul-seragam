@extends('layouts.appui')

@section('title')
    <title>Edit Pesanan Seragam</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Perbarui Pesanan"
            subtitle="Perbarui data pesanan {{ $pesanan->id }}."
            icon="pe-7s-cart"
            :back-route="route('admin.seragam.pesanan.index')"
        />

        <div class="main-card card">
            <div class="card-header">
                Update Data
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.seragam.pesanan.update', $pesanan) }}" id="editForm">
                    @csrf
                    @method('PUT')
                    @include('admin.seragam.pesanan._form')
                </form>
            </div>
        </div>
    </div>
@endsection

