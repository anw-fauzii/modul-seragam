@php
    $isEdit = isset($stokBarang);
    $val = fn (string $field, mixed $default = null): mixed => old($field, $isEdit ? $stokBarang->{$field} : $default);
    $currentUkuranId = $val('barang_ukuran_id', $selectedBarangUkuranId ?? null);
    $currentJenis = $val('jenis', \App\Models\Admin\Seragam\StokBarang::JENIS_MUTASI);
@endphp

<div class="row">
    <div class="col-md-5">
        <div class="position-relative form-group">
            <label for="barang_ukuran_id">Barang &amp; Ukuran <span class="text-danger">*</span></label>
            <select name="barang_ukuran_id" id="barang_ukuran_id"
                data-searchable-select data-placeholder="Cari barang, unit, atau ukuran..."
                class="form-select @error('barang_ukuran_id') border-red-500 @enderror">
                <option value="">Pilih Barang &amp; Ukuran</option>
                @foreach ($barangUkurans as $ukuran)
                    <option value="{{ $ukuran->id }}" @selected($currentUkuranId === $ukuran->id)>
                        [{{ $ukuran->barang?->unit ?? '-' }}] {{ $ukuran->barang?->nama_barang ?? '-' }} - Ukuran {{ $ukuran->ukuran }} (Stok: {{ $ukuran->stok ?? 0 }})
                    </option>
                @endforeach
            </select>
            <x-seragam.field-error name="barang_ukuran_id" />
        </div>
    </div>

    <div class="col-md-3">
        <div class="position-relative form-group">
            <label for="jenis">Jenis Mutasi</label>
            <select name="jenis" id="jenis"
                data-searchable-select data-placeholder="Pilih Jenis"
                class="form-select @error('jenis') border-red-500 @enderror">
                @foreach ($manualJenisOptions ?? \App\Models\Admin\Seragam\StokBarang::JENIS_LABELS as $kode => $label)
                    <option value="{{ $kode }}" @selected($currentJenis === $kode)>{{ $label }}</option>
                @endforeach
            </select>
            <x-seragam.field-error name="jenis" />
        </div>
    </div>

    <div class="col-md-4">
        <div class="position-relative form-group">
            <label for="stok">Jumlah Mutasi Stok <span class="text-danger">*</span></label>
            <input name="stok" id="stok" type="number"
                placeholder="Contoh: 10 atau -2"
                class="form-control @error('stok') border-red-500 @enderror"
                value="{{ $val('stok') }}">
            <div class="small text-muted mt-1">Positif untuk stok masuk, negatif untuk koreksi keluar.</div>
            <x-seragam.field-error name="stok" />
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="position-relative form-group">
            <label for="keterangan">Keterangan / Referensi Supplier</label>
            <input name="keterangan" id="keterangan" type="text" maxlength="255"
                placeholder="Contoh: Kiriman PO konveksi / barang rusak jahitan"
                class="form-control @error('keterangan') border-red-500 @enderror"
                value="{{ $val('keterangan') }}">
            <x-seragam.field-error name="keterangan" />
        </div>
    </div>
</div>

<x-seragam.form-actions />

@if ($isEdit)
    @section('js')
        <x-seragam.searchable-select-script />
    @endsection
@endif
