@extends('layouts.appui')

@section('title')
    <title>Buat Pesanan Seragam</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Buat Pesanan Seragam"
            subtitle="Catat transaksi pemesanan seragam baru."
            icon="pe-7s-cart"
            :back-route="route('admin.seragam.pesanan.index')"
        />

        <div class="main-card card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.seragam.pesanan.store') }}" id="createForm">
                    @csrf
                    @include('admin.seragam.pesanan._form')
                </form>
            </div>
        </div>
    </div>
@endsection

