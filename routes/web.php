
<?php

use App\Http\Controllers\Admin\DataMaster\BulanController;
use App\Http\Controllers\Admin\DataMaster\JamKerjaController;
use App\Http\Controllers\Admin\DataMaster\KaryawanController;
use App\Http\Controllers\Admin\DataMaster\KategoriController as DataMasterKategoriController;
use App\Http\Controllers\Admin\Fasilitas\FasilitasController;
use App\Http\Controllers\Admin\Kegiatan\KegiatanLembagaController;
use App\Http\Controllers\Admin\Presensi\PresensiController;
use App\Http\Controllers\Admin\RapotKinerja\RapotKinerjaController;
use App\Http\Controllers\Admin\Seragam\BarangController;
use App\Http\Controllers\Admin\Seragam\BarangUkuranController;
use App\Http\Controllers\Admin\Seragam\KategoriController;
use App\Http\Controllers\Admin\Seragam\PesananController;
use App\Http\Controllers\Admin\Seragam\ReturController;
use App\Http\Controllers\Admin\Seragam\StatistikController;
use App\Http\Controllers\Admin\Seragam\StokBarangController;
use App\Http\Controllers\Admin\Seragam\SupplierController;
use App\Http\Controllers\Admin\SuratKeputusan\SuratKeputusanController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SSOController;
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
    Route::resource('/data-master/kategori', DataMasterKategoriController::class);
    Route::resource('/data-master/jam-kerja', JamKerjaController::class);
    Route::resource('/data-master/bulan', BulanController::class);
    Route::get('/data-master/karyawan/unit/{unit}', [KaryawanController::class, 'byUnit'])->name('karyawan.unit');
    Route::resource('/data-master/karyawan', KaryawanController::class);

    // Modul Presensi Karyawan
    Route::get('/presensi/statistik-tahunan', [PresensiController::class, 'statistikTahunan'])->name('presensi.statistik-tahunan');
    Route::get('/presensi/rekap', [PresensiController::class, 'rekap'])->name('presensi.rekap');
    Route::post('/presensi/bulk', [PresensiController::class, 'storeBulk'])->name('presensi.store-bulk');
    Route::resource('/presensi', PresensiController::class);

    // Modul Kegiatan Lembaga & Presensi QR Code
    Route::get('/kegiatan-scanner', [KegiatanLembagaController::class, 'scannerUser'])->name('kegiatan.scanner');
    Route::get('/kegiatan/presensi-qr/{token}', [KegiatanLembagaController::class, 'presensiDirect'])->name('kegiatan.presensi-direct');
    Route::post('/kegiatan/scan', [KegiatanLembagaController::class, 'scanQr'])->name('kegiatan.scan');
    Route::get('/kegiatan/{kegiatan}/qr', [KegiatanLembagaController::class, 'showQr'])->name('kegiatan.qr');
    Route::post('/kegiatan/{kegiatan}/regenerate-qr', [KegiatanLembagaController::class, 'regenerateQr'])->name('kegiatan.regenerate-qr');
    Route::post('/kegiatan/{kegiatan}/toggle-status', [KegiatanLembagaController::class, 'toggleStatus'])->name('kegiatan.toggle-status');
    Route::post('/kegiatan/{kegiatan}/manual', [KegiatanLembagaController::class, 'storeManual'])->name('kegiatan.store-manual');
    Route::resource('/kegiatan', KegiatanLembagaController::class);

    // Modul Fasilitas Karyawan
    Route::post('/fasilitas/{fasilitas}/toggle-status', [FasilitasController::class, 'toggleStatus'])->name('fasilitas.toggle-status');
    Route::resource('/fasilitas', FasilitasController::class);

    // Modul Surat Keputusan (SK) Karyawan
    Route::get('/surat-keputusan/{surat_keputusan}/download', [SuratKeputusanController::class, 'download'])->name('surat-keputusan.download');
    Route::resource('/surat-keputusan', SuratKeputusanController::class);

    // Modul Rapot Kinerja Karyawan
    Route::get('/rapot-kinerja/{rapot_kinerja}/download', [RapotKinerjaController::class, 'download'])->name('rapot-kinerja.download');
    Route::resource('/rapot-kinerja', RapotKinerjaController::class);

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
            Route::post('barang/{barang}/ukuran-batch', [BarangController::class, 'syncUkurans'])
                ->name('barang.ukuran-batch');
            Route::resource('barang', BarangController::class);

            Route::get('barang-ukuran/data', [BarangUkuranController::class, 'data'])
                ->name('barang-ukuran.data');
            Route::get('barang-ukuran/pdf', [BarangUkuranController::class, 'exportPdf'])
                ->name('barang-ukuran.pdf');
            Route::resource('barang-ukuran', BarangUkuranController::class)
                ->except(['show']);

            Route::get('stok-barang/data', [StokBarangController::class, 'data'])
                ->name('stok-barang.data');
            Route::post('stok-barang/batch', [StokBarangController::class, 'storeBatch'])
                ->name('stok-barang.batch');
            Route::resource('stok-barang', StokBarangController::class)
                ->except(['show']);

            Route::get('pesanan/data', [PesananController::class, 'data'])
                ->name('pesanan.data');
            Route::get('pesanan/pdf', [PesananController::class, 'exportPdf'])
                ->name('pesanan.pdf');
            Route::get('pesanan/{pesanan}/nota-pdf', [PesananController::class, 'exportNotaPdf'])
                ->name('pesanan.nota-pdf');
            Route::resource('pesanan', PesananController::class);

            Route::get('retur/data', [ReturController::class, 'data'])
                ->name('retur.data');
            Route::resource('retur', ReturController::class);
        });
});
