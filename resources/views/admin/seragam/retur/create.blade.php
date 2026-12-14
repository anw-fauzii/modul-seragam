@extends('layouts.appui')

@section('title')
    <title>Buat Retur Seragam</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Buat Retur Seragam"
            subtitle="Catat pengembalian atau penukaran item pesanan seragam."
            icon="pe-7s-refresh-2"
            :back-route="route('admin.seragam.retur.index')"
        />

        <div class="main-card card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.seragam.retur.store') }}" id="createForm">
                    @csrf
                    @include('admin.seragam.retur._form')
                </form>
            </div>
        </div>
    </div>
@endsection

