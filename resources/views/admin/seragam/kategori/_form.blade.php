@php
    $isEdit = isset($kategori);
    $val = fn (string $field, mixed $default = null): mixed => old($field, $isEdit ? $kategori->{$field} : $default);
@endphp

<div class="row">
    <div class="col-md-12">
        <div class="position-relative form-group">
            <label for="nama_kategori">Nama Kategori <span class="text-danger">*</span></label>
            <input name="nama_kategori" id="nama_kategori" placeholder="Masukkan Nama Kategori (Contoh: Seragam)" type="text"
                maxlength="255"
                class="form-control @error('nama_kategori') border-red-500 @enderror"
                value="{{ $val('nama_kategori') }}">
            <x-seragam.field-error name="nama_kategori" />
        </div>
    </div>
</div>

<x-seragam.form-actions />

