@extends('layouts.appui')

@section('title')
    <title>Edit Kategori Seragam</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Perbarui Kategori"
            subtitle="Perbarui data kategori {{ $kategori->id }}."
            icon="pe-7s-ribbon"
            :back-route="route('admin.seragam.kategori.index')"
        />

        <div class="main-card card">
            <div class="card-header">
                Update Data
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.seragam.kategori.update', $kategori) }}" id="editForm">
                    @csrf
                    @method('PUT')
                    @include('admin.seragam.kategori._form')
                </form>
            </div>
        </div>
    </div>
@endsection

