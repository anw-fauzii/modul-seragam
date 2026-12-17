<?php

use App\Http\Controllers\Admin\Seragam\BarangController;
use App\Http\Controllers\Admin\Seragam\BarangUkuranController;
use App\Http\Controllers\Admin\Seragam\KartuStokController;
use App\Http\Controllers\Admin\Seragam\KategoriController;
use App\Http\Controllers\Admin\Seragam\PesananController;
use App\Http\Controllers\Admin\Seragam\ReturController;
use App\Http\Controllers\Admin\Seragam\StatistikController;
use App\Http\Controllers\Admin\Seragam\StockOpnameController;
use App\Http\Controllers\Admin\Seragam\StokBarangController;
use App\Http\Controllers\Admin\Seragam\SupplierController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SSOController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/sso/login', [SSOController::class, 'getLogin'])->name('sso.login');
Route::get('/callback', [SSOController::class, 'getCallback'])->name('sso.callback');
Route::get('/sso/authuser', [SSOController::class, 'connectUser'])->name('sso.authuser');

Auth::routes();

Route::middleware(['auth', 'sso.check', 'nocache'])->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');

    // Modul Manajemen Seragam
    Route::prefix('admin/seragam')
        ->name('admin.seragam.')
        ->group(function () {
            Route::get('statistik', [StatistikController::class, 'index'])
                ->name('statistik.index');
            Route::get('statistik/overview', [StatistikController::class, 'overview'])
                ->name('statistik.overview');
            Route::get('statistik/top-produk', [StatistikController::class, 'topProdukData'])
                ->name('statistik.top-produk');
            Route::get('statistik/stok-kritis', [StatistikController::class, 'stokKritisData'])
                ->name('statistik.stok-kritis');
            Route::get('statistik/rekap', [StatistikController::class, 'rekapData'])
                ->name('statistik.rekap');
            Route::get('statistik/penjualan-pdf', [StatistikController::class, 'exportPenjualanPdf'])
                ->name('statistik.penjualan-pdf');

            Route::get('kategori/data', [KategoriController::class, 'data'])
                ->name('kategori.data');
            Route::resource('kategori', KategoriController::class)
                ->except(['show']);

            Route::get('supplier/data', [SupplierController::class, 'data'])
                ->name('supplier.data');
            Route::resource('supplier', SupplierController::class)
                ->except(['show']);

            Route::get('barang/data', [BarangController::class, 'data'])
                ->name('barang.data');
            Route::get('barang/{barang}/barcode-pdf', [BarangController::class, 'exportBarcodePdf'])
                ->name('barang.barcode-pdf');
            Route::post('barang/{barang}/ukuran-batch', [BarangController::class, 'syncUkurans'])
                ->name('barang.ukuran-batch');
            Route::resource('barang', BarangController::class);

            Route::get('barang-ukuran/data', [BarangUkuranController::class, 'data'])
                ->name('barang-ukuran.data');
            Route::get('barang-ukuran/pdf', [BarangUkuranController::class, 'exportPdf'])
                ->name('barang-ukuran.pdf');
            Route::get('barang-ukuran/barcode-pdf', [BarangUkuranController::class, 'exportBarcodePdf'])
                ->name('barang-ukuran.barcode-pdf');
            Route::resource('barang-ukuran', BarangUkuranController::class)
                ->except(['show']);

            Route::get('stok-barang/data', [StokBarangController::class, 'data'])
                ->name('stok-barang.data');
            Route::post('stok-barang/batch', [StokBarangController::class, 'storeBatch'])
                ->name('stok-barang.batch');
            Route::resource('stok-barang', StokBarangController::class)
                ->except(['show']);

            Route::get('kartu-stok', [KartuStokController::class, 'index'])
                ->name('kartu-stok.index');
            Route::get('kartu-stok/data', [KartuStokController::class, 'data'])
                ->name('kartu-stok.data');
            Route::get('kartu-stok/pdf', [KartuStokController::class, 'exportPdf'])
                ->name('kartu-stok.pdf');

            Route::get('stock-opname/data', [StockOpnameController::class, 'data'])
                ->name('stock-opname.data');
            Route::get('stock-opname/{stock_opname}/pdf', [StockOpnameController::class, 'exportPdf'])
                ->name('stock-opname.pdf');
            Route::resource('stock-opname', StockOpnameController::class)
                ->except(['edit', 'update']);

            Route::get('pesanan/data', [PesananController::class, 'data'])
                ->name('pesanan.data');
            Route::get('pesanan/lookup', [PesananController::class, 'lookup'])
                ->name('pesanan.lookup');
            Route::get('pesanan/tutup-kasir/data', [PesananController::class, 'tutupKasirSummary'])
                ->name('pesanan.tutup-kasir.data');
            Route::get('pesanan/tutup-kasir/pdf', [PesananController::class, 'exportTutupKasirPdf'])
                ->name('pesanan.tutup-kasir.pdf');
            Route::patch('pesanan/{pesanan}/lunasi', [PesananController::class, 'markCompleted'])
                ->name('pesanan.lunasi');
            Route::get('pesanan/{pesanan}/struk-pdf', [PesananController::class, 'exportStrukPdf'])
                ->name('pesanan.struk-pdf');
            Route::resource('pesanan', PesananController::class);

            Route::get('retur/data', [ReturController::class, 'data'])
                ->name('retur.data');
            Route::resource('retur', ReturController::class);
        });
});
