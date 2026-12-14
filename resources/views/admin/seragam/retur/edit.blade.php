@extends('layouts.appui')

@section('title')
    <title>Edit Retur Seragam</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Perbarui Retur"
            subtitle="Perbarui data retur {{ $retur->id }}."
            icon="pe-7s-refresh-2"
            :back-route="route('admin.seragam.retur.index')"
        />

        <div class="main-card card">
            <div class="card-header">
                Update Data
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.seragam.retur.update', $retur) }}" id="editForm">
                    @csrf
                    @method('PUT')
                    @include('admin.seragam.retur._form')
                </form>
            </div>
        </div>
    </div>
@endsection

