@extends('layouts.appui')

@section('title')
    <title>Edit Supplier Seragam</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Perbarui Supplier"
            subtitle="Perbarui data supplier {{ $supplier->id }}."
            icon="pe-7s-users"
            :back-route="route('admin.seragam.supplier.index')"
        />

        <div class="main-card card">
            <div class="card-header">
                Update Data
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.seragam.supplier.update', $supplier) }}" id="editForm">
                    @csrf
                    @method('PUT')
                    @include('admin.seragam.supplier._form')
                </form>
            </div>
        </div>
    </div>
@endsection

