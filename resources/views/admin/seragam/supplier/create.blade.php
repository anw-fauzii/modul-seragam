@extends('layouts.appui')

@section('title')
    <title>Tambah Supplier Seragam</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Tambah Supplier"
            subtitle="Tambah data supplier seragam baru."
            icon="pe-7s-users"
            :back-route="route('admin.seragam.supplier.index')"
        />

        <div class="main-card card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.seragam.supplier.store') }}" id="createForm">
                    @csrf
                    @include('admin.seragam.supplier._form')
                </form>
            </div>
        </div>
    </div>
@endsection

