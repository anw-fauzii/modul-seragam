@php
    $isEdit = isset($supplier);
    $val = fn (string $field, mixed $default = null): mixed => old($field, $isEdit ? $supplier->{$field} : $default);
@endphp

<div class="row">
    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="nama_supplier">Nama Supplier <span class="text-danger">*</span></label>
            <input name="nama_supplier" id="nama_supplier" placeholder="Masukkan Nama Supplier" type="text"
                maxlength="255"
                class="form-control @error('nama_supplier') border-red-500 @enderror"
                value="{{ $val('nama_supplier') }}">
            <x-seragam.field-error name="nama_supplier" />
        </div>
    </div>

    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="penanggung_jawab">Penanggung Jawab</label>
            <input name="penanggung_jawab" id="penanggung_jawab" placeholder="Masukkan Nama Penanggung Jawab" type="text"
                maxlength="255"
                class="form-control @error('penanggung_jawab') border-red-500 @enderror"
                value="{{ $val('penanggung_jawab') }}">
            <x-seragam.field-error name="penanggung_jawab" />
        </div>
    </div>

    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="telepon">Telepon</label>
            <input name="telepon" id="telepon" placeholder="Masukkan Nomor Telepon" type="text"
                maxlength="255"
                class="form-control @error('telepon') border-red-500 @enderror"
                value="{{ $val('telepon') }}">
            <x-seragam.field-error name="telepon" />
        </div>
    </div>

    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="alamat">Alamat <span class="text-danger">*</span></label>
            <input name="alamat" id="alamat" placeholder="Masukkan Alamat Supplier" type="text"
                maxlength="255"
                class="form-control @error('alamat') border-red-500 @enderror"
                value="{{ $val('alamat') }}">
            <x-seragam.field-error name="alamat" />
        </div>
    </div>
</div>

<x-seragam.form-actions />

