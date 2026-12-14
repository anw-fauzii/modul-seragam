@php
    $isEdit = isset($barang);
    $val = fn (string $field, mixed $default = null): mixed => old($field, $isEdit ? $barang->{$field} : $default);
@endphp

<div class="row">
    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="nama_barang">Nama Barang <span class="text-danger">*</span></label>
            <input name="nama_barang" id="nama_barang" placeholder="Masukkan Nama Barang" type="text"
                maxlength="255"
                class="form-control @error('nama_barang') border-red-500 @enderror"
                value="{{ $val('nama_barang') }}">
            <x-seragam.field-error name="nama_barang" />
        </div>
    </div>

    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="unit">Unit <span class="text-danger">*</span></label>
            <select name="unit" id="unit"
                data-searchable-select data-placeholder="Pilih Unit"
                class="form-select @error('unit') border-red-500 @enderror">
                <option value="">Pilih Unit</option>
                @foreach ($units as $unit)
                    <option value="{{ $unit }}" @selected($val('unit') === $unit)>{{ $unit }}</option>
                @endforeach
            </select>
            <x-seragam.field-error name="unit" />
        </div>
    </div>

    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="kategori_id">Kategori <span class="text-danger">*</span></label>
            <select name="kategori_id" id="kategori_id"
                data-searchable-select data-placeholder="Pilih Kategori"
                class="form-select @error('kategori_id') border-red-500 @enderror">
                <option value="">Pilih Kategori</option>
                @foreach ($kategoris as $kategori)
                    <option value="{{ $kategori->id }}" @selected($val('kategori_id') === $kategori->id)>
                        {{ $kategori->nama_kategori }}
                    </option>
                @endforeach
            </select>
            <x-seragam.field-error name="kategori_id" />
        </div>
    </div>

    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="supplier_id">Supplier <span class="text-danger">*</span></label>
            <select name="supplier_id" id="supplier_id"
                data-searchable-select data-placeholder="Pilih Supplier"
                class="form-select @error('supplier_id') border-red-500 @enderror">
                <option value="">Pilih Supplier</option>
                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier->id }}" @selected($val('supplier_id') === $supplier->id)>
                        {{ $supplier->nama_supplier }}
                    </option>
                @endforeach
            </select>
            <x-seragam.field-error name="supplier_id" />
        </div>
    </div>

    <div class="col-md-12">
        <div class="position-relative form-group">
            <label for="foto">Foto Barang (Opsional)</label>
            <input type="file" name="foto" id="foto" accept="image/*"
                class="form-control @error('foto') border-red-500 @enderror">
            <x-seragam.field-error name="foto" />

            @if ($isEdit && $barang->foto)
                <div class="mt-2 d-flex align-items-center gap-3">
                    <img src="{{ asset('storage/' . $barang->foto) }}" alt="{{ $barang->nama_barang }}"
                        class="rounded border" style="width: 64px; height: 64px; object-fit: cover;">
                    <label class="d-inline-flex align-items-center gap-2 mb-0" style="cursor: pointer;">
                        <input type="checkbox" name="hapus_foto" value="1">
                        <span class="small text-danger">Hapus foto saat ini</span>
                    </label>
                </div>
            @endif
        </div>
    </div>
</div>

<x-seragam.form-actions />

