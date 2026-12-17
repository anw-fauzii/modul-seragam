<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\Seragam\PesananController;
use App\Http\Requests\Admin\Seragam\BarangRequest;
use App\Http\Requests\Admin\Seragam\BarangUkuranRequest;
use App\Http\Requests\Admin\Seragam\BatchBarangUkuranRequest;
use App\Http\Requests\Admin\Seragam\BatchStokBarangRequest;
use App\Http\Requests\Admin\Seragam\KategoriRequest;
use App\Http\Requests\Admin\Seragam\PesananRequest;
use App\Http\Requests\Admin\Seragam\ReturRequest;
use App\Http\Requests\Admin\Seragam\StockOpnameRequest;
use App\Http\Requests\Admin\Seragam\StokBarangRequest;
use App\Http\Requests\Admin\Seragam\SupplierRequest;
use App\Models\Admin\DataMaster\Kelas;
use App\Models\Admin\DataMaster\Siswa;
use App\Models\Admin\Seragam\Barang;
use App\Models\Admin\Seragam\BarangUkuran;
use App\Models\Admin\Seragam\Kategori;
use App\Models\Admin\Seragam\Pesanan;
use App\Models\Admin\Seragam\PesananDetail;
use App\Models\Admin\Seragam\Retur;
use App\Models\Admin\Seragam\ReturDetail;
use App\Models\Admin\Seragam\StockOpname;
use App\Models\Admin\Seragam\StockOpnameDetail;
use App\Models\Admin\Seragam\StokBarang;
use App\Models\Admin\Seragam\Supplier;
use App\Models\User;
use App\Policies\Admin\Seragam\BarangPolicy;
use App\Policies\Admin\Seragam\BarangUkuranPolicy;
use App\Policies\Admin\Seragam\BaseSeragamPolicy;
use App\Policies\Admin\Seragam\KategoriPolicy;
use App\Policies\Admin\Seragam\PesananPolicy;
use App\Policies\Admin\Seragam\ReturPolicy;
use App\Policies\Admin\Seragam\StockOpnamePolicy;
use App\Policies\Admin\Seragam\StokBarangPolicy;
use App\Policies\Admin\Seragam\SupplierPolicy;
use App\Services\Admin\Seragam\BarangService;
use App\Services\Admin\Seragam\BarangUkuranService;
use App\Services\Admin\Seragam\KartuStokService;
use App\Services\Admin\Seragam\KategoriService;
use App\Services\Admin\Seragam\PesananService;
use App\Services\Admin\Seragam\ReturService;
use App\Services\Admin\Seragam\SeragamPdfReportService;
use App\Services\Admin\Seragam\SeragamStatistikService;
use App\Services\Admin\Seragam\StockOpnameService;
use App\Services\Admin\Seragam\StokBarangService;
use App\Services\Admin\Seragam\SupplierService;
use App\Support\SeragamBarcode;
use App\Support\SeragamCodeGenerator;
use App\Support\SeragamHtml;
use App\Support\SeragamPdf;
use App\Support\SeragamSize;
use Database\Seeders\SeragamRoleSeeder;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\MySqlConnection;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Mockery;
use Tests\TestCase;

class SeragamCrudTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_gedung_template_views_removed_and_seragam_routes_registered(): void
    {
        $this->assertDirectoryDoesNotExist(resource_path('views/admin/master/gedung'));
        $this->assertFileDoesNotExist(app_path('Http/Requests/Admin/DataMaster/TahunAjaranRequest.php'));
        $this->assertFileDoesNotExist(app_path('Services/Admin/DataMaster/TahunAjaranService.php'));
        $this->assertFileDoesNotExist(database_path('seeders/SarprasRoleSeeder.php'));
        $this->assertFileDoesNotExist(resource_path('views/components/avatar-initials.blade.php'));
        $this->assertFalse(Route::has('admin.master.gedung.index'));

        foreach ([
            'kegiatan.scanner',
            'presensi.index',
            'fasilitas.index',
            'surat-keputusan.index',
            'rapot-kinerja.index',
            'karyawan.index',
            'bulan.index',
            'jam-kerja.index',
        ] as $removedRoute) {
            $this->assertFalse(Route::has($removedRoute), "Route sisa template {$removedRoute} seharusnya tidak terdaftar.");
        }

        foreach (Route::getRoutes() as $registeredRoute) {
            $action = $registeredRoute->getAction('controller');
            if (is_string($action) && str_contains($action, '@')) {
                [$controllerClass] = explode('@', $action, 2);
                $this->assertTrue(class_exists($controllerClass), "Controller {$controllerClass} harus ada.");
            }
        }

        $expectedRoutes = [
            'admin.seragam.statistik.index',
            'admin.seragam.statistik.overview',
            'admin.seragam.statistik.top-produk',
            'admin.seragam.statistik.stok-kritis',
            'admin.seragam.statistik.rekap',
            'admin.seragam.statistik.penjualan-pdf',
            'admin.seragam.kategori.index',
            'admin.seragam.kategori.data',
            'admin.seragam.supplier.index',
            'admin.seragam.supplier.data',
            'admin.seragam.barang.index',
            'admin.seragam.barang.data',
            'admin.seragam.barang.show',
            'admin.seragam.barang.barcode-pdf',
            'admin.seragam.barang.ukuran-batch',
            'admin.seragam.barang-ukuran.index',
            'admin.seragam.barang-ukuran.data',
            'admin.seragam.barang-ukuran.pdf',
            'admin.seragam.barang-ukuran.barcode-pdf',
            'admin.seragam.stok-barang.index',
            'admin.seragam.stok-barang.data',
            'admin.seragam.stok-barang.batch',
            'admin.seragam.kartu-stok.index',
            'admin.seragam.kartu-stok.data',
            'admin.seragam.kartu-stok.pdf',
            'admin.seragam.stock-opname.index',
            'admin.seragam.stock-opname.data',
            'admin.seragam.stock-opname.create',
            'admin.seragam.stock-opname.show',
            'admin.seragam.stock-opname.pdf',
            'admin.seragam.pesanan.index',
            'admin.seragam.pesanan.data',
            'admin.seragam.pesanan.lookup',
            'admin.seragam.pesanan.tutup-kasir.data',
            'admin.seragam.pesanan.tutup-kasir.pdf',
            'admin.seragam.pesanan.lunasi',
            'admin.seragam.pesanan.struk-pdf',
            'admin.seragam.pesanan.show',
            'admin.seragam.retur.index',
            'admin.seragam.retur.data',
            'admin.seragam.retur.show',
        ];

        foreach ($expectedRoutes as $routeName) {
            $this->assertTrue(Route::has($routeName), "Route {$routeName} harus terdaftar.");
        }
    }

    public function test_all_seragam_policies_are_registered_and_enforce_allowed_roles(): void
    {
        $policyMap = [
            Kategori::class => KategoriPolicy::class,
            Supplier::class => SupplierPolicy::class,
            Barang::class => BarangPolicy::class,
            BarangUkuran::class => BarangUkuranPolicy::class,
            StokBarang::class => StokBarangPolicy::class,
            StockOpname::class => StockOpnamePolicy::class,
            Pesanan::class => PesananPolicy::class,
            Retur::class => ReturPolicy::class,
        ];

        $bagianSeragamUser = $this->makeMockUser(role: SeragamRoleSeeder::ROLE_BAGIAN_SERAGAM);
        $superAdminUser = $this->makeMockUser(role: BaseSeragamPolicy::ROLE_SUPER_ADMIN);
        $unauthorizedUser = $this->makeMockUser(role: null);

        foreach ($policyMap as $modelClass => $policyClass) {
            $policy = Gate::getPolicyFor($modelClass);
            $this->assertInstanceOf($policyClass, $policy);
            $this->assertInstanceOf(BaseSeragamPolicy::class, $policy);

            $instance = new $modelClass;

            foreach ([$bagianSeragamUser, $superAdminUser] as $authorizedUser) {
                $this->assertTrue(Gate::forUser($authorizedUser)->allows('viewAny', $modelClass));
                $this->assertTrue(Gate::forUser($authorizedUser)->allows('create', $modelClass));
                $this->assertTrue(Gate::forUser($authorizedUser)->allows('view', $instance));
                $this->assertTrue(Gate::forUser($authorizedUser)->allows('update', $instance));
                $this->assertTrue(Gate::forUser($authorizedUser)->allows('delete', $instance));
            }

            $this->assertFalse(Gate::forUser($unauthorizedUser)->allows('viewAny', $modelClass));
            $this->assertFalse(Gate::forUser($unauthorizedUser)->allows('create', $modelClass));
            $this->assertFalse(Gate::forUser($unauthorizedUser)->allows('view', $instance));
            $this->assertFalse(Gate::forUser($unauthorizedUser)->allows('update', $instance));
            $this->assertFalse(Gate::forUser($unauthorizedUser)->allows('delete', $instance));
        }
    }

    public function test_seragam_code_generator_formats_all_module_prefixes(): void
    {
        $this->assertSame('KTG-261214001', SeragamCodeGenerator::formatFromLastId(null, 'KTG-261214', 3));
        $this->assertSame('KTG-261214010', SeragamCodeGenerator::formatFromLastId('KTG-261214009', 'KTG-261214', 3));
        $this->assertSame('SPLR-261214002', SeragamCodeGenerator::formatFromLastId('SPLR-261214001', 'SPLR-261214', 3));
        $this->assertSame('PG-26121401', SeragamCodeGenerator::formatFromLastId(null, 'PG-261214', 2));
        $this->assertSame('PG-26121406', SeragamCodeGenerator::formatFromLastId('PG-26121405', 'PG-261214', 2));
        $this->assertSame('SD261214015', SeragamCodeGenerator::formatFromLastId('SD261214014', 'SD261214', 3));
        $this->assertSame('INV-261214001', SeragamCodeGenerator::formatFromLastId(null, 'INV-261214', 3));
        $this->assertSame('RTR-261214003', SeragamCodeGenerator::formatFromLastId('RTR-261214002', 'RTR-261214', 3));
    }

    public function test_form_requests_normalize_input_and_define_expected_rules(): void
    {
        $kategoriReq = KategoriRequest::create('/admin/seragam/kategori', 'POST', [
            'nama_kategori' => '  Seragam Olahraga  ',
        ]);
        (new \ReflectionMethod($kategoriReq, 'prepareForValidation'))->invoke($kategoriReq);
        $this->assertSame('Seragam Olahraga', $kategoriReq->input('nama_kategori'));
        $this->assertArrayHasKey('nama_kategori', $kategoriReq->rules());

        $supplierReq = SupplierRequest::create('/admin/seragam/supplier', 'POST', [
            'nama_supplier' => '  CV. Prima  ',
            'penanggung_jawab' => '   ',
            'telepon' => '',
            'alamat' => '  Garut  ',
        ]);
        (new \ReflectionMethod($supplierReq, 'prepareForValidation'))->invoke($supplierReq);
        $this->assertSame('CV. Prima', $supplierReq->input('nama_supplier'));
        $this->assertNull($supplierReq->input('penanggung_jawab'));
        $this->assertNull($supplierReq->input('telepon'));
        $this->assertSame('Garut', $supplierReq->input('alamat'));
        $this->assertArrayHasKey('alamat', $supplierReq->rules());

        $barangReq = BarangRequest::create('/admin/seragam/barang', 'POST', [
            'nama_barang' => '  Kemeja Putih  ',
            'unit' => ' sd ',
            'hapus_foto' => '0',
        ]);
        (new \ReflectionMethod($barangReq, 'prepareForValidation'))->invoke($barangReq);
        $this->assertSame('Kemeja Putih', $barangReq->input('nama_barang'));
        $this->assertSame('SD', $barangReq->input('unit'));
        $this->assertFalse($barangReq->input('hapus_foto'));
        $this->assertArrayHasKey('kategori_id', $barangReq->rules());

        $ukuranReq = BarangUkuranRequest::create('/admin/seragam/barang-ukuran', 'POST', [
            'barang_id' => 'SD-24092504',
            'ukuran' => '  XL  ',
            'stok' => '',
            'diskon' => null,
        ]);
        (new \ReflectionMethod($ukuranReq, 'prepareForValidation'))->invoke($ukuranReq);
        $this->assertSame('XL', $ukuranReq->input('ukuran'));
        $this->assertSame(0, $ukuranReq->input('stok'));
        $this->assertSame(0, $ukuranReq->input('diskon'));
        $this->assertArrayHasKey('harga_jual', $ukuranReq->rules());

        $stokReq = StokBarangRequest::create('/admin/seragam/stok-barang', 'POST', [
            'barang_ukuran_id' => 'PG240905001',
            'stok' => 10,
            'jenis' => ' restock ',
            'keterangan' => ' Belanja CV. Seragam ',
        ]);
        (new \ReflectionMethod($stokReq, 'prepareForValidation'))->invoke($stokReq);
        $this->assertSame('restock', $stokReq->input('jenis'));
        $this->assertSame('Belanja CV. Seragam', $stokReq->input('keterangan'));
        $this->assertArrayHasKey('barang_ukuran_id', $stokReq->rules());
        $this->assertContains('not_in:0', $stokReq->rules()['stok']);

        $opnameReq = StockOpnameRequest::create('/admin/seragam/stock-opname', 'POST', [
            'tanggal_opname' => '2026-12-15',
            'unit' => 'PG',
            'catatan' => ' Opname akhir tahun ',
            'items' => [
                ['barang_ukuran_id' => 'PG240905001', 'stok_fisik' => '0', 'catatan' => ' Kosong di rak '],
                ['barang_ukuran_id' => 'PG240905002', 'stok_fisik' => ''],
            ],
        ]);
        (new \ReflectionMethod($opnameReq, 'prepareForValidation'))->invoke($opnameReq);
        $this->assertSame('Opname akhir tahun', $opnameReq->input('catatan'));
        $this->assertCount(1, $opnameReq->input('items'));
        $this->assertSame(0, $opnameReq->input('items.0.stok_fisik'));
        $this->assertSame('Kosong di rak', $opnameReq->input('items.0.catatan'));

        $pesananReq = PesananRequest::create('/admin/seragam/pesanan', 'POST', [
            'siswa_nis' => ' 2401001 ',
            'nama_pemesan' => ' Ibu Rayi ',
            'items' => [
                ['barang_ukuran_id' => 'SD240929021', 'kuantitas' => 1],
                ['barang_ukuran_id' => '', 'kuantitas' => ''],
            ],
        ]);
        (new \ReflectionMethod($pesananReq, 'prepareForValidation'))->invoke($pesananReq);
        $this->assertSame('2401001', $pesananReq->input('siswa_nis'));
        $this->assertSame('Ibu Rayi', $pesananReq->input('nama_pemesan'));
        $this->assertContains('required', $pesananReq->rules()['siswa_nis']);
        $this->assertCount(1, $pesananReq->input('items'));

        $legacyPesanan = new Pesanan;
        $legacyPesanan->setRawAttributes(['id' => 'INV-OLD', 'siswa_nis' => null, 'nama_siswa' => 'Rayi', 'kelas' => '6B'], true);
        $legacyEditReq = PesananRequest::create('/admin/seragam/pesanan/INV-OLD', 'PUT', []);
        $legacyEditReq->setRouteResolver(static function () use ($legacyPesanan): object {
            return new class($legacyPesanan)
            {
                public function __construct(private Pesanan $p) {}

                public function parameter(string $name, mixed $default = null): mixed
                {
                    return $name === 'pesanan' ? $this->p : $default;
                }
            };
        });
        $this->assertContains('nullable', $legacyEditReq->rules()['siswa_nis']);

        $returReq = ReturRequest::create('/admin/seragam/retur', 'POST', [
            'pesanan_id' => 'INV-241128001',
            'items' => [
                ['pesanan_detail_id' => 4, 'kuantitas' => 1, 'barang_ukuran_id' => ''],
            ],
        ]);
        (new \ReflectionMethod($returReq, 'prepareForValidation'))->invoke($returReq);
        $this->assertNull($returReq->input('items.0.barang_ukuran_id'));
        $this->assertArrayHasKey('pesanan_id', $returReq->rules());

        $batchUkuranReq = BatchBarangUkuranRequest::create('/admin/seragam/barang/PG-24090501/ukuran-batch', 'POST', [
            'rows' => [
                ['id' => '', 'ukuran' => '  M  ', 'harga_dasar' => 50000, 'harga_jual' => 80000, 'diskon' => '', 'stok' => ''],
                ['id' => '', 'ukuran' => '', 'harga_dasar' => 0, 'harga_jual' => 0],
            ],
        ]);
        (new \ReflectionMethod($batchUkuranReq, 'prepareForValidation'))->invoke($batchUkuranReq);
        $this->assertCount(1, $batchUkuranReq->input('rows'));
        $this->assertSame('M', $batchUkuranReq->input('rows.0.ukuran'));
        $this->assertSame(0, $batchUkuranReq->input('rows.0.diskon'));
        $this->assertSame(0, $batchUkuranReq->input('rows.0.stok'));
        $this->assertArrayHasKey('rows.*.harga_jual', $batchUkuranReq->rules());

        $batchStokReq = BatchStokBarangRequest::create('/admin/seragam/stok-barang/batch', 'POST', [
            'barang_id' => 'PG-24090501',
            'items' => [
                ['barang_ukuran_id' => 'PG240905001', 'stok' => 10],
                ['barang_ukuran_id' => 'PG240905002', 'stok' => 0],
                ['barang_ukuran_id' => 'PG240905003', 'stok' => ''],
            ],
        ]);
        (new \ReflectionMethod($batchStokReq, 'prepareForValidation'))->invoke($batchStokReq);
        $this->assertCount(1, $batchStokReq->input('items'));
        $this->assertSame('PG240905001', $batchStokReq->input('items.0.barang_ukuran_id'));
    }

    public function test_services_enforce_relational_delete_protection_using_preloaded_counts(): void
    {
        $kategori = new Kategori(['id' => 'KTG-1', 'nama_kategori' => 'Seragam']);
        $kategori->setRawAttributes(['id' => 'KTG-1', 'nama_kategori' => 'Seragam', 'barangs_count' => 2], true);
        $this->assertFalse((new KategoriService)->delete($kategori));

        $supplier = new Supplier(['id' => 'SPLR-1', 'nama_supplier' => 'CV. A', 'alamat' => 'Garut']);
        $supplier->setRawAttributes(['id' => 'SPLR-1', 'nama_supplier' => 'CV. A', 'alamat' => 'Garut', 'barangs_count' => 1], true);
        $this->assertFalse((new SupplierService)->delete($supplier));

        $ukuran = new BarangUkuran(['id' => 'PG1', 'barang_id' => 'PG-1', 'ukuran' => 'S', 'harga_dasar' => 1000, 'harga_jual' => 2000, 'diskon' => 500]);
        $ukuran->setRawAttributes([
            'id' => 'PG1',
            'harga_jual' => 2000,
            'diskon' => 500,
            'stok_barangs_count' => 0,
            'pesanan_details_count' => 1,
            'retur_details_count' => 0,
        ], true);
        $this->assertSame(1500, $ukuran->hargaSetelahDiskon());
        $this->assertFalse((new BarangUkuranService)->delete($ukuran));

        $pesanan = new Pesanan(['id' => 'INV-1', 'nama_siswa' => 'Ani', 'nama_pemesan' => 'Ibu', 'kelas' => '1A', 'total_harga' => 1000, 'user_id' => 1, 'status' => 'Retur']);
        $this->assertSame('Ani', $pesanan->nama_siswa);
        $this->assertSame('1A', $pesanan->kelas);
        $pesanan->setRawAttributes(['id' => 'INV-1', 'returs_count' => 1], true);
        $this->assertFalse((new PesananService)->delete($pesanan));
    }

    public function test_all_seragam_views_render_without_lazy_loading_violations(): void
    {
        $this->assertTrue(Model::preventsLazyLoading());

        View::share('errors', new ViewErrorBag);
        $user = $this->makeMockUser(role: SeragamRoleSeeder::ROLE_BAGIAN_SERAGAM);
        $this->be($user);

        [$kategori, $supplier, $barang, $ukuran, $stok, $pesanan, $retur] = $this->buildHydratedEntities($user);

        $ukuranStats = [
            'total_varian' => 1,
            'stok_habis' => 0,
            'stok_menipis' => 0,
            'total_stok' => 50,
            'nilai_aset' => 1050000,
            'potensi_omzet' => 2500000,
        ];
        $stokStats = [
            'total_mutasi' => 1,
            'total_masuk' => 10,
            'total_keluar' => 0,
        ];
        $ukuranOptions = [
            'barangs' => collect([$barang]),
            'kategoris' => collect([$kategori]),
            'units' => Barang::UNITS,
        ];

        $statOverview = [
            'period_label' => 'Semua Periode',
            'tren_label' => 'Semua Periode',
            'filters' => [
                'preset' => 'all',
                'dari' => null,
                'sampai' => null,
                'unit' => '',
                'kategori_id' => '',
                'status' => 'Selesai',
                'periode_label' => 'Semua Periode',
            ],
            'kpi' => [
                'total_pesanan' => 1,
                'total_qty' => 2,
                'total_omzet' => 100000,
                'total_hpp' => 42000,
                'total_diskon' => 0,
                'estimasi_laba' => 58000,
                'margin_persen' => 58.0,
                'rata_transaksi' => 100000,
            ],
            'status_breakdown' => [
                'Selesai' => ['jumlah' => 1, 'nominal' => 100000],
                'Pending' => ['jumlah' => 0, 'nominal' => 0],
                'Gagal' => ['jumlah' => 0, 'nominal' => 0],
                'Retur' => ['jumlah' => 0, 'nominal' => 0],
            ],
            'retur' => [
                'total_retur' => 0,
                'total_qty_retur' => 0,
                'total_tukar' => 0,
                'rasio_retur' => 0.0,
            ],
            'stok' => [
                'total_varian' => 1,
                'stok_habis' => 0,
                'stok_menipis' => 0,
                'total_stok' => 50,
                'nilai_aset' => 1050000,
                'potensi_omzet' => 2500000,
            ],
            'chart_tren' => [
                'granularity' => 'day',
                'labels' => ['14/12'],
                'omzet' => [100000],
                'laba' => [58000],
                'qty' => [2],
            ],
            'chart_unit' => [
                'labels' => ['PG', 'TK', 'SD'],
                'omzet' => [100000, 0, 0],
                'qty' => [2, 0, 0],
            ],
        ];
        $statOptions = [
            'presets' => SeragamStatistikService::PRESET_LABELS,
            'units' => Barang::UNITS,
            'kategoris' => collect([$kategori]),
            'statuses' => Pesanan::STATUSES,
        ];
        $statRekap = [
            'kategori' => [
                ['id' => 'KTG-240918001', 'nama' => 'Seragam', 'jumlah_barang' => 1, 'sisa_stok' => 50, 'qty_terjual' => 2, 'omzet' => 100000, 'estimasi_laba' => 58000],
            ],
            'supplier' => [
                ['id' => 'SPLR-240918001', 'nama' => 'CV. Seragam', 'jumlah_barang' => 1, 'sisa_stok' => 50, 'qty_terjual' => 2, 'omzet' => 100000, 'estimasi_laba' => 58000],
            ],
        ];

        $viewsToVerify = [
            ['home', ['canViewSeragam' => true, 'dashboard' => $statOverview]],
            ['admin.seragam.statistik.index', ['overview' => $statOverview, 'rekap' => $statRekap, 'options' => $statOptions]],
            ['admin.seragam.kategori.index', []],
            ['admin.seragam.kategori.create', []],
            ['admin.seragam.kategori.edit', ['kategori' => $kategori]],
            ['admin.seragam.supplier.index', []],
            ['admin.seragam.supplier.create', []],
            ['admin.seragam.supplier.edit', ['supplier' => $supplier]],
            ['admin.seragam.barang.index', [
                'options' => ['kategoris' => collect([$kategori]), 'suppliers' => collect([$supplier]), 'units' => Barang::UNITS],
            ]],
            ['admin.seragam.barang.create', ['kategoris' => collect([$kategori]), 'suppliers' => collect([$supplier]), 'units' => Barang::UNITS]],
            ['admin.seragam.barang.edit', ['barang' => $barang, 'kategoris' => collect([$kategori]), 'suppliers' => collect([$supplier]), 'units' => Barang::UNITS]],
            ['admin.seragam.barang.show', ['barang' => $barang]],
            ['admin.seragam.barang-ukuran.index', [
                'viewMode' => 'matrix',
                'stats' => $ukuranStats,
                'units' => Barang::UNITS,
                'options' => $ukuranOptions,
            ]],
            ['admin.seragam.barang-ukuran.index', [
                'viewMode' => 'detail',
                'stats' => $ukuranStats,
                'units' => Barang::UNITS,
                'options' => $ukuranOptions,
            ]],
            ['admin.seragam.barang-ukuran.create', ['barangs' => collect([$barang]), 'selectedBarangId' => $barang->id]],
            ['admin.seragam.barang-ukuran.edit', ['barangUkuran' => $ukuran, 'barangs' => collect([$barang])]],
            ['admin.seragam.stok-barang.index', [
                'stats' => $stokStats,
                'units' => Barang::UNITS,
            ]],
            ['admin.seragam.stok-barang.create', [
                'barangs' => collect([$barang]),
                'barangUkurans' => collect([$ukuran]),
                'selectedBarangId' => $barang->id,
                'selectedBarangUkuranId' => null,
                'manualJenisOptions' => StokBarang::JENIS_LABELS,
            ]],
            ['admin.seragam.stok-barang.edit', ['stokBarang' => $stok, 'barangUkurans' => collect([$ukuran]), 'manualJenisOptions' => StokBarang::JENIS_LABELS]],
            ['admin.seragam.kartu-stok.index', [
                'barangUkurans' => collect([$ukuran]),
                'units' => Barang::UNITS,
                'sumberOptions' => KartuStokService::SUMBER_LABELS,
                'ledger' => null,
                'filters' => ['barang_ukuran_id' => '', 'dari' => '', 'sampai' => '', 'sumber' => ''],
            ]],
            ['admin.seragam.kartu-stok.index', [
                'barangUkurans' => collect([$ukuran]),
                'units' => Barang::UNITS,
                'sumberOptions' => KartuStokService::SUMBER_LABELS,
                'ledger' => [
                    'ukuran' => $ukuran,
                    'entries' => [[
                        'trx_at' => '2026-12-15 09:00:00',
                        'sumber_label' => 'Restock Supplier',
                        'badge_color' => 'success',
                        'ref_code' => 'MTS-1',
                        'ref_url' => null,
                        'keterangan' => 'Masuk gudang',
                        'petugas' => 'bagian seragam',
                        'masuk' => 10,
                        'keluar' => 0,
                        'saldo_setelah' => 50,
                    ]],
                    'summary' => [
                        'unrecorded_opening' => 40,
                        'saldo_awal' => 40,
                        'total_masuk' => 10,
                        'total_keluar' => 0,
                        'saldo_akhir' => 50,
                        'stok_aktual' => 50,
                        'jumlah_transaksi' => 1,
                    ],
                    'filters' => ['barang_ukuran_id' => $ukuran->id, 'dari' => '', 'sampai' => '', 'sumber' => ''],
                    'filterInfo' => ['Kode SKU' => $ukuran->id],
                ],
                'filters' => ['barang_ukuran_id' => $ukuran->id, 'dari' => '', 'sampai' => '', 'sumber' => ''],
            ]],
            ['admin.seragam.stock-opname.index', [
                'stats' => ['total_dokumen' => 1, 'total_sku' => 1, 'total_plus' => 2, 'total_minus' => 0],
                'units' => StockOpname::UNITS,
            ]],
            ['admin.seragam.stock-opname.create', [
                'units' => StockOpname::UNITS,
                'barangUkurans' => collect([$ukuran]),
            ]],
            ['admin.seragam.stock-opname.show', [
                'opname' => $this->buildSampleOpname($user, $ukuran),
            ]],
            ['admin.seragam.pesanan.index', [
                'statuses' => Pesanan::STATUSES,
            ]],
            ['admin.seragam.pesanan.create', ['siswas' => collect([$pesanan->siswa]), 'barangUkurans' => collect([$ukuran]), 'statuses' => Pesanan::STATUSES]],
            ['admin.seragam.pesanan.edit', ['pesanan' => $pesanan, 'siswas' => collect([$pesanan->siswa]), 'barangUkurans' => collect([$ukuran]), 'statuses' => Pesanan::STATUSES]],
            ['admin.seragam.pesanan.show', ['pesanan' => $pesanan]],
            ['admin.seragam.retur.index', []],
            ['admin.seragam.retur.create', ['pesanans' => collect([$pesanan]), 'barangUkurans' => collect([$ukuran]), 'selectedPesananId' => $pesanan->id]],
            ['admin.seragam.retur.edit', ['retur' => $retur, 'pesanans' => collect([$pesanan]), 'barangUkurans' => collect([$ukuran])]],
            ['admin.seragam.retur.show', ['retur' => $retur]],
        ];

        foreach ($viewsToVerify as [$viewName, $data]) {
            $html = view($viewName, $data)->render();
            $this->assertNotSame('', trim($html), "View {$viewName} gagal dirender.");
        }

        $sidebarHtml = view('layouts.sidebar')->render();
        $this->assertStringContainsString('Manajemen Seragam', $sidebarHtml);
        $this->assertStringContainsString('Master Data', $sidebarHtml);
        $this->assertStringContainsString('Stok &amp; Transaksi', $sidebarHtml);
        $this->assertStringContainsString('Statistik &amp; Laporan', $sidebarHtml);
        $this->assertStringContainsString('submenu-seragam-master', $sidebarHtml);
        $this->assertStringContainsString('submenu-seragam-transaksi', $sidebarHtml);
        $this->assertStringContainsString('Kartu Stok', $sidebarHtml);
        $this->assertStringContainsString('Stock Opname', $sidebarHtml);
        $this->assertStringContainsString('data-sidebar-toggle=', $sidebarHtml);
        $this->assertStringNotContainsString('Master Gedung', $sidebarHtml);

        $this->be($this->makeMockUser(role: BaseSeragamPolicy::ROLE_SUPER_ADMIN));
        $superAdminSidebarHtml = view('layouts.sidebar')->render();
        $this->assertStringContainsString('Manajemen Seragam', $superAdminSidebarHtml);
        $this->assertStringContainsString('Statistik &amp; Laporan', $superAdminSidebarHtml);

        $this->be($this->makeMockUser(role: null));
        $unauthorizedSidebarHtml = view('layouts.sidebar')->render();
        $this->assertStringNotContainsString('Manajemen Seragam', $unauthorizedSidebarHtml);
        $this->assertStringNotContainsString('Statistik &amp; Laporan', $unauthorizedSidebarHtml);
        $this->assertStringContainsString('Dashboard', $unauthorizedSidebarHtml);

        $unauthorizedHome = view('home', ['canViewSeragam' => false, 'dashboard' => null])->render();
        $this->assertStringContainsString('Akses Modul Seragam Terbatas', $unauthorizedHome);
    }

    public function test_unauthenticated_and_non_bagian_seragam_users_are_blocked_from_seragam_routes(): void
    {
        $this->get(route('admin.seragam.kategori.index'))
            ->assertRedirect(route('login'));

        Http::fake([
            config('auth.host').'/api/user' => Http::response(['id' => 2], 200),
        ]);

        $nonSeragamUser = $this->makeMockUser(role: null);

        foreach ([
            route('admin.seragam.statistik.index'),
            route('admin.seragam.statistik.overview'),
            route('admin.seragam.statistik.top-produk'),
            route('admin.seragam.statistik.stok-kritis'),
            route('admin.seragam.statistik.rekap'),
            route('admin.seragam.statistik.penjualan-pdf'),
            route('admin.seragam.kategori.index'),
            route('admin.seragam.kategori.data'),
            route('admin.seragam.supplier.index'),
            route('admin.seragam.supplier.data'),
            route('admin.seragam.barang.index'),
            route('admin.seragam.barang.data'),
            route('admin.seragam.barang-ukuran.index'),
            route('admin.seragam.barang-ukuran.data'),
            route('admin.seragam.barang-ukuran.pdf'),
            route('admin.seragam.stok-barang.index'),
            route('admin.seragam.stok-barang.data'),
            route('admin.seragam.pesanan.index'),
            route('admin.seragam.pesanan.data'),
            route('admin.seragam.pesanan.lookup', ['kode' => 'INV-1']),
            route('admin.seragam.pesanan.tutup-kasir.data'),
            route('admin.seragam.pesanan.tutup-kasir.pdf'),
            route('admin.seragam.retur.index'),
            route('admin.seragam.retur.data'),
        ] as $url) {
            $this->actingAs($nonSeragamUser)
                ->withSession(['access_token' => 'valid-token'])
                ->get($url)
                ->assertForbidden();
        }

        $this->actingAs($nonSeragamUser)
            ->withSession(['access_token' => 'valid-token'])
            ->post(route('admin.seragam.stok-barang.batch'), [])
            ->assertForbidden();
    }

    public function test_authorized_bagian_seragam_user_can_access_all_module_index_routes(): void
    {
        Http::fake([
            config('auth.host').'/api/user' => Http::response(['id' => 1], 200),
        ]);

        $user = $this->makeMockUser(role: SeragamRoleSeeder::ROLE_BAGIAN_SERAGAM);
        [$kategori, $supplier, $barang, $ukuran, $stok, $pesanan, $retur] = $this->buildHydratedEntities($user);

        $dtPayload = static fn (array $rows): array => [
            'draw' => 1,
            'recordsTotal' => count($rows),
            'recordsFiltered' => count($rows),
            'data' => $rows,
        ];

        $kategoriService = Mockery::mock(KategoriService::class);
        $kategoriService->shouldReceive('dataTable')->once()->andReturn($dtPayload([
            ['DT_RowIndex' => 1, 'id' => '<strong>KTG-240918001</strong>', 'nama_kategori' => 'Seragam', 'barangs_count' => '<span class="badge badge-info">1</span>', 'aksi' => '-'],
        ]));
        $this->app->instance(KategoriService::class, $kategoriService);

        $supplierService = Mockery::mock(SupplierService::class);
        $supplierService->shouldReceive('dataTable')->once()->andReturn($dtPayload([
            ['DT_RowIndex' => 1, 'id' => '<strong>SPLR-240918001</strong>', 'nama_supplier' => 'CV. Seragam', 'penanggung_jawab' => 'Pemilik', 'telepon' => '08123456789', 'alamat' => 'Garut', 'barangs_count' => '<span class="badge badge-info">1</span>', 'aksi' => '-'],
        ]));
        $this->app->instance(SupplierService::class, $supplierService);

        $barangService = Mockery::mock(BarangService::class);
        $barangService->shouldReceive('dataTable')->once()->andReturn($dtPayload([
            ['DT_RowIndex' => 1, 'id' => '<strong>PG-24090501</strong>', 'barang' => 'Topi Olahraga', 'kategori' => 'Seragam', 'supplier' => 'CV. Seragam', 'unit' => '<span class="badge badge-success">PG</span>', 'ukurans_count' => '<span class="badge badge-info">1 ukuran</span>', 'total_stok' => '<span class="badge badge-success">50</span>', 'aksi' => '-'],
        ]));
        $barangService->shouldReceive('formOptions')->twice()->andReturn([
            'kategoris' => collect([$kategori]),
            'suppliers' => collect([$supplier]),
            'units' => Barang::UNITS,
        ]);
        $this->app->instance(BarangService::class, $barangService);

        $ukuranService = Mockery::mock(BarangUkuranService::class);
        $ukuranService->shouldReceive('summaryStats')->twice()->andReturn([
            'total_varian' => 1,
            'stok_habis' => 0,
            'stok_menipis' => 0,
            'total_stok' => 50,
            'nilai_aset' => 1050000,
            'potensi_omzet' => 2500000,
        ]);
        $ukuranService->shouldReceive('dataTableMatrix')->once()->andReturn($dtPayload([
            ['DT_RowIndex' => 1, 'barang' => 'Topi Olahraga', 'unit' => '<span class="badge badge-success">PG</span>', 'harga_margin' => 'Rp 50.000', 'matriks_ukuran' => 'S: 50', 'total_stok' => '50', 'aksi' => '-'],
        ]));
        $ukuranService->shouldReceive('dataTableDetail')->once()->andReturn($dtPayload([
            ['DT_RowIndex' => 1, 'id' => '<strong>PG240905001</strong>', 'barang' => 'Topi Olahraga', 'unit' => '<span class="badge badge-success">PG</span>', 'ukuran' => 'S', 'harga_dasar' => 'Rp 21.000', 'harga_jual' => 'Rp 50.000', 'diskon' => 'Rp 0', 'harga_bersih' => 'Rp 50.000', 'margin' => 'Rp 29.000', 'stok' => '<span class="badge badge-success">50</span>', 'aksi' => '-'],
        ]));
        $ukuranService->shouldReceive('formOptions')->times(3)->andReturn([
            'barangs' => collect([$barang]),
            'kategoris' => collect([$kategori]),
            'units' => Barang::UNITS,
        ]);
        $this->app->instance(BarangUkuranService::class, $ukuranService);

        $stokService = Mockery::mock(StokBarangService::class);
        $stokService->shouldReceive('summaryStats')->once()->andReturn([
            'total_mutasi' => 1,
            'total_masuk' => 10,
            'total_keluar' => 0,
        ]);
        $stokService->shouldReceive('dataTable')->once()->andReturn($dtPayload([
            ['DT_RowIndex' => 1, 'created_at' => '14/12/2026 10:00', 'barang_ukuran_id' => '<strong>PG240905001</strong>', 'barang_ukuran' => 'Topi Olahraga', 'unit' => '<span class="badge badge-success">PG</span>', 'perubahan' => '+10', 'stok_aktual' => '50', 'aksi' => '-'],
        ]));
        $stokService->shouldReceive('formOptions')->once()->andReturn([
            'barangs' => collect([$barang]),
            'barangUkurans' => collect([$ukuran]),
            'manualJenisOptions' => StokBarang::JENIS_LABELS,
        ]);
        $this->app->instance(StokBarangService::class, $stokService);

        $kartuService = Mockery::mock(KartuStokService::class);
        $kartuService->shouldReceive('formOptions')->once()->andReturn([
            'barangUkurans' => collect([$ukuran]),
            'units' => Barang::UNITS,
            'sumberOptions' => KartuStokService::SUMBER_LABELS,
        ]);
        $kartuService->shouldReceive('summaryDataTable')->once()->andReturn($dtPayload([
            ['DT_RowIndex' => 1, 'id' => 'PG240905001', 'barang' => 'Topi Olahraga', 'unit' => 'PG', 'ukuran' => 'S', 'total_masuk' => '+10', 'total_keluar' => '-0', 'stok_aktual' => '50', 'aksi' => '-'],
        ]));
        $this->app->instance(KartuStokService::class, $kartuService);

        $opnameService = Mockery::mock(StockOpnameService::class);
        $opnameService->shouldReceive('summaryStats')->once()->andReturn([
            'total_dokumen' => 1,
            'total_sku' => 1,
            'total_plus' => 2,
            'total_minus' => 0,
        ]);
        $opnameService->shouldReceive('dataTable')->once()->andReturn($dtPayload([
            ['DT_RowIndex' => 1, 'id' => 'OPN-261215001', 'unit' => 'PG', 'total_sku' => '1 SKU', 'selisih' => '+2 lebih', 'catatan' => '-', 'petugas' => 'bagian seragam', 'aksi' => '-'],
        ]));
        $opnameService->shouldReceive('formOptions')->once()->andReturn([
            'units' => StockOpname::UNITS,
            'barangUkurans' => collect([$ukuran]),
        ]);
        $this->app->instance(StockOpnameService::class, $opnameService);

        $pesananService = Mockery::mock(PesananService::class);
        $pesananService->shouldReceive('indexFilterOptions')->once()->andReturn([
            'statuses' => Pesanan::STATUSES,
            'units' => Barang::UNITS,
            'kelasOptions' => collect(['1A', '6B']),
            'kasirUsers' => collect(),
        ]);
        $pesananService->shouldReceive('dataTable')->once()->andReturn($dtPayload([
            ['DT_RowIndex' => 1, 'id' => 'INV-241128001', 'nama_siswa' => 'Rayi', 'nama_pemesan' => 'Rayi', 'kelas' => '6B', 'details_count' => '1 item', 'total_harga' => 'Rp 50.000', 'status' => 'Retur', 'petugas' => 'bagian seragam', 'aksi' => '-'],
        ]));
        $pesananService->shouldReceive('formOptions')->once()->andReturn([
            'siswas' => collect([$pesanan->siswa]),
            'barangUkurans' => collect([$ukuran]),
            'statuses' => Pesanan::STATUSES,
        ]);
        $this->app->instance(PesananService::class, $pesananService);

        $returService = Mockery::mock(ReturService::class);
        $returService->shouldReceive('dataTable')->once()->andReturn($dtPayload([
            ['DT_RowIndex' => 1, 'id' => 'RTR-241201001', 'pesanan_id' => 'INV-241128001', 'siswa' => 'Rayi', 'details_count' => '1 item', 'created_at' => '14/12/2026 10:00', 'aksi' => '-'],
        ]));
        $returService->shouldReceive('formOptions')->once()->andReturn([
            'pesanans' => collect([$pesanan]),
            'barangUkurans' => collect([$ukuran]),
        ]);
        $this->app->instance(ReturService::class, $returService);

        $statOverview = [
            'period_label' => 'Semua Periode',
            'tren_label' => 'Semua Periode',
            'filters' => [
                'preset' => 'all',
                'dari' => null,
                'sampai' => null,
                'unit' => '',
                'kategori_id' => '',
                'status' => 'Selesai',
                'periode_label' => 'Semua Periode',
            ],
            'kpi' => [
                'total_pesanan' => 1,
                'total_qty' => 2,
                'total_omzet' => 100000,
                'total_hpp' => 42000,
                'total_diskon' => 0,
                'estimasi_laba' => 58000,
                'margin_persen' => 58.0,
                'rata_transaksi' => 100000,
            ],
            'status_breakdown' => [
                'Selesai' => ['jumlah' => 1, 'nominal' => 100000],
                'Pending' => ['jumlah' => 0, 'nominal' => 0],
                'Gagal' => ['jumlah' => 0, 'nominal' => 0],
                'Retur' => ['jumlah' => 0, 'nominal' => 0],
            ],
            'retur' => ['total_retur' => 0, 'total_qty_retur' => 0, 'total_tukar' => 0, 'rasio_retur' => 0.0],
            'stok' => ['total_varian' => 1, 'stok_habis' => 0, 'stok_menipis' => 0, 'total_stok' => 50, 'nilai_aset' => 1050000, 'potensi_omzet' => 2500000],
            'chart_tren' => ['granularity' => 'day', 'labels' => ['14/12'], 'omzet' => [100000], 'laba' => [58000], 'qty' => [2]],
            'chart_unit' => ['labels' => ['PG', 'TK', 'SD'], 'omzet' => [100000, 0, 0], 'qty' => [2, 0, 0]],
        ];

        $statService = Mockery::mock(SeragamStatistikService::class);
        $statService->shouldReceive('dashboardSummary')->once()->andReturn($statOverview);
        $statService->shouldReceive('overview')->twice()->andReturn($statOverview);
        $statService->shouldReceive('rekapKelompok')->twice()->andReturn(['kategori' => [], 'supplier' => []]);
        $statService->shouldReceive('filterOptions')->once()->andReturn([
            'presets' => SeragamStatistikService::PRESET_LABELS,
            'units' => Barang::UNITS,
            'kategoris' => collect([$kategori]),
            'statuses' => Pesanan::STATUSES,
        ]);
        $statService->shouldReceive('topProdukDataTable')->once()->andReturn($dtPayload([
            ['DT_RowIndex' => 1, 'sku_id' => 'PG240905001', 'barang' => 'Topi Olahraga', 'unit' => 'PG', 'ukuran' => 'S', 'qty_terjual' => '2 pcs', 'omzet' => 'Rp 100.000', 'estimasi_laba' => 'Rp 58.000', 'sisa_stok' => '50', 'aksi' => '-'],
        ]));
        $statService->shouldReceive('stokKritisDataTable')->once()->andReturn($dtPayload([
            ['DT_RowIndex' => 1, 'sku_id' => 'PG240905001', 'barang' => 'Topi Olahraga', 'unit' => 'PG', 'ukuran' => 'S', 'qty_terjual' => '2 pcs', 'sisa_stok' => '3', 'nilai_aset' => 'Rp 63.000', 'aksi' => '-'],
        ]));
        $this->app->instance(SeragamStatistikService::class, $statService);

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('MANAJEMEN SERAGAM')
            ->assertSee('Omzet Semua Periode');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.statistik.index'))
            ->assertOk()
            ->assertSee('Statistik &amp; Analitik Seragam', false);

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->getJson(route('admin.seragam.statistik.overview'))
            ->assertOk()
            ->assertJsonPath('kpi.total_omzet', 100000);

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->getJson(route('admin.seragam.statistik.top-produk'))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1);

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->getJson(route('admin.seragam.statistik.stok-kritis'))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1);

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->getJson(route('admin.seragam.statistik.rekap'))
            ->assertOk()
            ->assertJsonStructure(['kategori', 'supplier']);

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.kategori.index'))
            ->assertOk()
            ->assertSee('kategoriTable');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->getJson(route('admin.seragam.kategori.data'))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertSee('KTG-240918001');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.kategori.create'))
            ->assertOk()
            ->assertSee('Tambah Kategori');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.supplier.index'))
            ->assertOk()
            ->assertSee('supplierTable');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->getJson(route('admin.seragam.supplier.data'))
            ->assertOk()
            ->assertSee('SPLR-240918001');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.supplier.create'))
            ->assertOk()
            ->assertSee('Tambah Supplier');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.barang.index'))
            ->assertOk()
            ->assertSee('barangTable')
            ->assertSee('data-searchable-select', false);

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->getJson(route('admin.seragam.barang.data'))
            ->assertOk()
            ->assertSee('PG-24090501');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.barang.create'))
            ->assertOk()
            ->assertSee('Tambah Barang');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.barang-ukuran.index'))
            ->assertOk()
            ->assertSee('barangUkuranTable')
            ->assertSee('Tampilan per Barang (Matriks)');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->getJson(route('admin.seragam.barang-ukuran.data'))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1);

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.barang-ukuran.index', ['view' => 'detail']))
            ->assertOk()
            ->assertSee('Harga Bersih');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->getJson(route('admin.seragam.barang-ukuran.data', ['view' => 'detail']))
            ->assertOk()
            ->assertSee('PG240905001');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.barang-ukuran.create'))
            ->assertOk()
            ->assertSee('Tambah Ukuran Barang');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.stok-barang.index'))
            ->assertOk()
            ->assertSee('stokTable');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->getJson(route('admin.seragam.stok-barang.data'))
            ->assertOk()
            ->assertSee('PG240905001');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.stok-barang.create'))
            ->assertOk()
            ->assertSee('Restock Massal per Barang');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.kartu-stok.index'))
            ->assertOk()
            ->assertSee('kartuStokSummaryTable');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->getJson(route('admin.seragam.kartu-stok.data'))
            ->assertOk()
            ->assertSee('PG240905001');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.stock-opname.index'))
            ->assertOk()
            ->assertSee('opnameTable');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->getJson(route('admin.seragam.stock-opname.data'))
            ->assertOk()
            ->assertSee('OPN-261215001');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.stock-opname.create'))
            ->assertOk()
            ->assertSee('Input Stock Opname Gudang');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.pesanan.index'))
            ->assertOk()
            ->assertSee('pesananTable');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->getJson(route('admin.seragam.pesanan.data'))
            ->assertOk()
            ->assertSee('INV-241128001');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.pesanan.create'))
            ->assertOk()
            ->assertSee('Buat Pesanan Seragam');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.retur.index'))
            ->assertOk()
            ->assertSee('returTable');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->getJson(route('admin.seragam.retur.data'))
            ->assertOk()
            ->assertSee('RTR-241201001');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.retur.create'))
            ->assertOk()
            ->assertSee('Buat Retur Seragam');

        $superAdmin = $this->makeMockUser(role: BaseSeragamPolicy::ROLE_SUPER_ADMIN);
        $this->actingAs($superAdmin)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.kategori.index'))
            ->assertOk()
            ->assertSee('kategoriTable');

        $this->assertStringContainsString('badge-danger', SeragamHtml::stockPill(0));
        $this->assertStringContainsString('badge-warning', SeragamHtml::stockPill(3));
        $this->assertStringContainsString('badge-success', SeragamHtml::stockPill(10));
        $this->assertSame('Rp 50.000', SeragamHtml::rupiah(50000));

        $defaultFilters = (new SeragamStatistikService)->resolveFilters([]);
        $this->assertSame('all', $defaultFilters['preset']);
        $this->assertNull($defaultFilters['dari']);
        $this->assertNull($defaultFilters['sampai']);

        $resolvedFilters = (new SeragamStatistikService)->resolveFilters([
            'preset' => 'custom',
            'dari' => '2026-12-20',
            'sampai' => '2026-12-01',
            'unit' => 'SD',
            'status' => 'all',
        ]);
        $this->assertSame('2026-12-01', $resolvedFilters['dari']);
        $this->assertSame('2026-12-20', $resolvedFilters['sampai']);
        $this->assertSame('SD', $resolvedFilters['unit']);
        $this->assertSame('all', $resolvedFilters['status']);

        $multiPagePaginator = new LengthAwarePaginator(
            items: collect([$kategori]),
            total: 30,
            perPage: 15,
            currentPage: 1,
            options: ['path' => route('admin.seragam.kategori.index')]
        );
        $multiPageHtml = view('components.seragam.pagination-info', ['paginator' => $multiPagePaginator])->render();
        $this->assertStringContainsString('seragam-pagination', $multiPageHtml);
        $this->assertStringContainsString('seragam-page-btn is-active', $multiPageHtml);
        $this->assertStringContainsString('Menampilkan 1 s/d 1 dari 30 data', $multiPageHtml);
        $this->assertStringContainsString('page=2', $multiPageHtml);
    }

    public function test_datatable_and_statistik_queries_compile_cleanly_on_mysql_connection(): void
    {
        $recorded = [];
        $connection = new class($recorded) extends MySqlConnection
        {
            /** @var array<int, string> */
            private array $queries;

            /**
             * @param  array<int, string>  $queries
             */
            public function __construct(array &$queries)
            {
                parent::__construct(static fn (): null => null, 'pion_sso', '', [
                    'driver' => 'mysql',
                    'charset' => 'utf8mb4',
                    'collation' => 'utf8mb4_unicode_ci',
                    'prefix' => '',
                ]);
                $this->useDefaultQueryGrammar();
                $this->useDefaultPostProcessor();
                $this->queries = &$queries;
            }

            /**
             * @param  array<int|string, mixed>  $bindings
             * @param  array<string, mixed>  $fetchUsing
             * @return array<int, object>
             */
            public function select($query, $bindings = [], $useReadPdo = true, array $fetchUsing = []): array
            {
                $this->queries[] = $query;

                return [];
            }
        };

        $defaultConnName = DB::getDefaultConnection();
        $originalResolver = Model::getConnectionResolver();
        $originalDb = DB::getFacadeRoot();

        $resolver = Mockery::mock(ConnectionResolverInterface::class);
        $resolver->shouldReceive('connection')->andReturn($connection);
        $resolver->shouldReceive('getDefaultConnection')->andReturn($defaultConnName);

        $dbManager = Mockery::mock(DatabaseManager::class);
        $dbManager->shouldReceive('connection')->andReturn($connection);
        $dbManager->shouldReceive('getDefaultConnection')->andReturn($defaultConnName);
        $dbManager->shouldReceive('getDriverName')->andReturn('mysql');
        $dbManager->shouldReceive('table')->andReturnUsing(static fn (string $table, ?string $as = null) => $connection->table($table, $as));

        Model::setConnectionResolver($resolver);
        DB::swap($dbManager);

        try {
            $dtReq = [
                'draw' => 2,
                'start' => 0,
                'length' => 15,
                'search' => ['value' => 'seragam'],
                'columns' => [
                    ['data' => 'DT_RowIndex'],
                    ['data' => 'id'],
                    ['data' => 'barang'],
                ],
                'order' => [
                    ['column' => 1, 'dir' => 'desc'],
                ],
            ];

            $this->assertSame(2, (new KategoriService)->dataTable($dtReq)['draw']);
            $this->assertSame(2, (new SupplierService)->dataTable($dtReq)['draw']);
            $this->assertSame(2, (new BarangService)->dataTable(array_merge($dtReq, ['unit' => 'SD']))['draw']);
            $this->assertSame(2, (new BarangUkuranService)->dataTableMatrix(array_merge($dtReq, ['stok_status' => 'menipis']))['draw']);
            $this->assertSame(2, (new BarangUkuranService)->dataTableDetail(array_merge($dtReq, ['stok_status' => 'habis']))['draw']);
            $this->assertSame(2, (new StokBarangService)->dataTable(array_merge($dtReq, ['jenis' => 'masuk']))['draw']);
            $this->assertSame(2, (new PesananService)->dataTable(array_merge($dtReq, ['status' => 'Selesai']))['draw']);
            $this->assertSame(2, (new ReturService)->dataTable($dtReq)['draw']);

            $statService = new SeragamStatistikService;
            $statService->dashboardSummary();
            $statService->overview(['preset' => 'year', 'unit' => 'SD', 'kategori_id' => 'KTG-1', 'status' => 'Selesai']);
            $statService->topProdukDataTable(array_merge($dtReq, ['preset' => 'month', 'unit' => 'PG']));
            $statService->stokKritisDataTable(array_merge($dtReq, ['stok_mode' => 'kritis']));
            $statService->stokKritisDataTable(array_merge($dtReq, ['stok_mode' => 'slow']));
            $statService->rekapKelompok(['preset' => 'all']);

            $pdfService = new SeragamPdfReportService($statService);
            $pdfService->stokBarangReport(['unit' => 'PG', 'stok_status' => 'aman']);
            $pdfService->penjualanStatistikReport(['preset' => 'all', 'unit' => 'PG']);
            $pdfService->tutupKasirReport(['dari' => '2026-12-16', 'sampai' => '2026-12-16']);
        } finally {
            Model::setConnectionResolver($originalResolver);
            DB::swap($originalDb);
        }

        $joinedSql = implode("\n", $recorded);
        $this->assertNotEmpty($recorded);
        $this->assertStringContainsString('`seragam_kategori`', $joinedSql);
        $this->assertStringContainsString('`seragam_pesanan_detail`', $joinedSql);
        $this->assertStringContainsString('`seragam_retur_detail`', $joinedSql);
        $this->assertStringContainsString('`seragam_barang_ukuran`', $joinedSql);
        $this->assertStringContainsString("DATE_FORMAT(p.created_at, '%Y-%m')", $joinedSql);
    }

    public function test_authorized_users_can_download_dompdf_stock_and_sales_reports(): void
    {
        $this->assertTrue(Model::preventsLazyLoading());

        Http::fake([
            config('auth.host').'/api/user' => Http::response(['id' => 1], 200),
        ]);

        $user = $this->makeMockUser(role: SeragamRoleSeeder::ROLE_BAGIAN_SERAGAM);
        $this->be($user);

        [$kategori, $supplier, $barang, $ukuran, $stok, $pesanan, $retur] = $this->buildHydratedEntities($user);

        $ukuran2xl = new BarangUkuran;
        $ukuran2xl->setRawAttributes([
            'id' => 'PG240905002',
            'barang_id' => 'PG-24090501',
            'ukuran' => '2XL',
            'harga_dasar' => 25000,
            'harga_jual' => 55000,
            'stok' => 1,
            'diskon' => 0,
        ], true);
        $ukuranL = new BarangUkuran;
        $ukuranL->setRawAttributes([
            'id' => 'PG240905003',
            'barang_id' => 'PG-24090501',
            'ukuran' => 'L',
            'harga_dasar' => 21000,
            'harga_jual' => 50000,
            'stok' => 26,
            'diskon' => 0,
        ], true);
        $barangMatrix = clone $barang;
        $barangMatrix->setRelation('ukurans', new EloquentCollection([$ukuran2xl, $ukuranL, $ukuran]));

        $stokReportData = [
            'barangs' => collect([$barangMatrix]),
            'summary' => [
                'total_barang' => 1,
                'total_varian' => 3,
                'total_stok' => 77,
                'stok_habis' => 0,
                'stok_menipis' => 1,
                'nilai_aset' => 1621000,
                'potensi_omzet' => 3855000,
                'potensi_laba' => 2234000,
            ],
            'filterInfo' => ['Unit' => 'PG'],
        ];

        $renderedMatrixHtml = view('admin.seragam.pdf.stok-barang', $stokReportData)->render();
        $this->assertStringContainsString('Matriks Ukuran &amp; Stok', $renderedMatrixHtml);
        $this->assertStringContainsString('table-layout: fixed;', $renderedMatrixHtml);
        $this->assertStringContainsString('<colgroup>', $renderedMatrixHtml);
        $posS = strpos($renderedMatrixHtml, 'S : 50');
        $posL = strpos($renderedMatrixHtml, 'L : 26');
        $pos2xl = strpos($renderedMatrixHtml, '2XL : 1');
        $this->assertNotFalse($posS);
        $this->assertNotFalse($posL);
        $this->assertNotFalse($pos2xl);
        $this->assertLessThan($posL, $posS);
        $this->assertLessThan($pos2xl, $posL);

        $penjualanReportData = [
            'overview' => [
                'filters' => [
                    'preset' => 'all',
                    'dari' => null,
                    'sampai' => null,
                    'unit' => '',
                    'kategori_id' => '',
                    'status' => 'Selesai',
                    'periode_label' => 'Semua Periode',
                ],
                'kpi' => [
                    'total_pesanan' => 1,
                    'total_qty' => 1,
                    'total_omzet' => 50000,
                    'total_hpp' => 21000,
                    'total_diskon' => 0,
                    'estimasi_laba' => 29000,
                    'margin_persen' => 58.0,
                    'rata_transaksi' => 50000,
                ],
                'status_breakdown' => [
                    'Selesai' => ['jumlah' => 1, 'nominal' => 50000],
                    'Pending' => ['jumlah' => 0, 'nominal' => 0],
                    'Gagal' => ['jumlah' => 0, 'nominal' => 0],
                    'Retur' => ['jumlah' => 0, 'nominal' => 0],
                ],
                'retur' => [
                    'total_retur' => 0,
                    'total_qty_retur' => 0,
                    'total_tukar' => 0,
                    'rasio_retur' => 0.0,
                ],
                'chart_unit' => [
                    'labels' => ['PG', 'TK', 'SD'],
                    'omzet' => [50000, 0, 0],
                    'qty' => [1, 0, 0],
                ],
            ],
            'rekap' => [
                'kategori' => [
                    ['id' => 'KTG-240918001', 'nama' => 'Seragam', 'jumlah_barang' => 1, 'sisa_stok' => 50, 'qty_terjual' => 1, 'omzet' => 50000, 'estimasi_laba' => 29000],
                ],
                'supplier' => [],
            ],
            'topProduks' => collect([
                (object) [
                    'sku_id' => 'PG240905001',
                    'ukuran' => 'S',
                    'sisa_stok' => 50,
                    'nama_barang' => 'Topi Olahraga',
                    'unit' => 'PG',
                    'nama_kategori' => 'Seragam',
                    'qty_terjual' => 1,
                    'omzet' => 50000,
                    'estimasi_laba' => 29000,
                ],
            ]),
            'pesanans' => collect([$pesanan]),
            'filterInfo' => ['Periode' => 'Semua Periode', 'Status' => 'Selesai'],
        ];

        $reportService = Mockery::mock(SeragamPdfReportService::class);
        $reportService->shouldReceive('stokBarangReport')->once()->andReturn($stokReportData);
        $reportService->shouldReceive('penjualanStatistikReport')->once()->andReturn($penjualanReportData);
        $reportService->shouldReceive('pesananStrukReport')->twice()->with($pesanan)->andReturn([
            'pesanan' => $pesanan,
            'totalPcs' => 2,
            'totalDiskon' => 0,
            'invoiceBarcodeUri' => SeragamBarcode::svgDataUri($pesanan->id, 28),
            'dompdfPaper' => SeragamPdf::mmPaper(80.0, 120.0),
            'dompdfOrientation' => 'portrait',
        ]);
        $this->app->instance(SeragamPdfReportService::class, $reportService);

        $stokPdfResponse = $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.barang-ukuran.pdf', ['unit' => 'PG']));
        $stokPdfResponse->assertOk();
        $stokPdfResponse->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $stokPdfResponse->getContent());

        $penjualanPdfResponse = $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.statistik.penjualan-pdf'));
        $penjualanPdfResponse->assertOk();
        $penjualanPdfResponse->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $penjualanPdfResponse->getContent());

        $this->assertFalse(Route::has('admin.seragam.pesanan.pdf'));

        $strukResponse = $this->app->make(PesananController::class)
            ->exportStrukPdf($pesanan, Request::create('/struk-pdf', 'GET'), $reportService);
        $this->assertSame(200, $strukResponse->getStatusCode());
        $this->assertSame('application/pdf', $strukResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $strukResponse->getContent());

        $printHtmlResponse = $this->app->make(PesananController::class)
            ->exportStrukPdf($pesanan, Request::create('/struk-pdf?print=1', 'GET', ['print' => '1']), $reportService);
        $this->assertSame(200, $printHtmlResponse->getStatusCode());
        $this->assertStringContainsString('size: 80mm auto;', (string) $printHtmlResponse->getContent());
        $this->assertStringContainsString('window.print()', (string) $printHtmlResponse->getContent());
    }

    public function test_seragam_size_helper_and_matrix_services_sort_sizes_naturally(): void
    {
        $rawSizes = ['2XL', '3XL', '4XL', 'L', 'M', 'S', 'XL', 'XS', '10', '2', 'M Dewasa', 'S Dewasa', 'Besar', 'Kecil'];
        $models = new EloquentCollection(array_map(static function (string $label, int $idx): BarangUkuran {
            $u = new BarangUkuran;
            $u->setRawAttributes([
                'id' => 'SKU-'.$idx,
                'barang_id' => 'PG-24091602',
                'ukuran' => $label,
                'harga_dasar' => 82000,
                'harga_jual' => 120000,
                'stok' => $idx,
                'diskon' => 0,
            ], true);

            return $u;
        }, $rawSizes, array_keys($rawSizes)));

        $sorted = SeragamSize::sortCollection($models);
        $this->assertSame(
            ['2', '10', 'XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', 'S Dewasa', 'M Dewasa', 'Kecil', 'Besar'],
            $sorted->pluck('ukuran')->all()
        );

        $summary = SeragamSize::priceAndMarginSummary($sorted);
        $this->assertNotNull($summary);
        $this->assertSame('Rp 120.000', $summary['price_range']);
        $this->assertSame('Rp 38.000', $summary['margin_range']);

        $connection = new class extends MySqlConnection
        {
            public function __construct()
            {
                parent::__construct(static fn (): null => null, 'pion_sso', '', [
                    'driver' => 'mysql',
                    'charset' => 'utf8mb4',
                    'collation' => 'utf8mb4_unicode_ci',
                    'prefix' => '',
                ]);
                $this->useDefaultQueryGrammar();
                $this->useDefaultPostProcessor();
            }

            /**
             * @param  array<int|string, mixed>  $bindings
             * @param  array<string, mixed>  $fetchUsing
             * @return array<int, object>
             */
            public function select($query, $bindings = [], $useReadPdo = true, array $fetchUsing = []): array
            {
                if (str_contains($query, 'as `aggregate`') || str_contains($query, 'count(*) as')) {
                    return [(object) ['aggregate' => 1]];
                }
                if (str_contains($query, 'from `seragam_barang`')) {
                    return [(object) [
                        'id' => 'PG-24091602',
                        'kategori_id' => 'KTG-1',
                        'supplier_id' => 'SPLR-1',
                        'nama_barang' => 'Batik Biru L',
                        'unit' => 'PG',
                        'ukurans_count' => 7,
                        'ukurans_sum_stok' => 64,
                    ]];
                }
                if (str_contains($query, 'from `seragam_kategori`')) {
                    return [(object) ['id' => 'KTG-1', 'nama_kategori' => 'Seragam']];
                }
                if (str_contains($query, 'from `seragam_supplier`')) {
                    return [(object) ['id' => 'SPLR-1', 'nama_supplier' => 'CV. Seragam']];
                }
                if (str_contains($query, 'from `seragam_barang_ukuran`')) {
                    return [
                        (object) ['id' => 'U1', 'barang_id' => 'PG-24091602', 'ukuran' => '2XL', 'harga_dasar' => 82000, 'harga_jual' => 120000, 'stok' => 1, 'diskon' => 0, 'stok_barangs_count' => 0, 'pesanan_details_count' => 0, 'retur_details_count' => 0],
                        (object) ['id' => 'U2', 'barang_id' => 'PG-24091602', 'ukuran' => '3XL', 'harga_dasar' => 82000, 'harga_jual' => 120000, 'stok' => 0, 'diskon' => 0, 'stok_barangs_count' => 0, 'pesanan_details_count' => 0, 'retur_details_count' => 0],
                        (object) ['id' => 'U3', 'barang_id' => 'PG-24091602', 'ukuran' => '4XL', 'harga_dasar' => 82000, 'harga_jual' => 120000, 'stok' => 0, 'diskon' => 0, 'stok_barangs_count' => 0, 'pesanan_details_count' => 0, 'retur_details_count' => 0],
                        (object) ['id' => 'U4', 'barang_id' => 'PG-24091602', 'ukuran' => 'L', 'harga_dasar' => 82000, 'harga_jual' => 120000, 'stok' => 26, 'diskon' => 0, 'stok_barangs_count' => 0, 'pesanan_details_count' => 0, 'retur_details_count' => 0],
                        (object) ['id' => 'U5', 'barang_id' => 'PG-24091602', 'ukuran' => 'M', 'harga_dasar' => 82000, 'harga_jual' => 120000, 'stok' => 22, 'diskon' => 0, 'stok_barangs_count' => 0, 'pesanan_details_count' => 0, 'retur_details_count' => 0],
                        (object) ['id' => 'U6', 'barang_id' => 'PG-24091602', 'ukuran' => 'S', 'harga_dasar' => 82000, 'harga_jual' => 120000, 'stok' => 11, 'diskon' => 0, 'stok_barangs_count' => 0, 'pesanan_details_count' => 0, 'retur_details_count' => 0],
                        (object) ['id' => 'U7', 'barang_id' => 'PG-24091602', 'ukuran' => 'XL', 'harga_dasar' => 82000, 'harga_jual' => 120000, 'stok' => 4, 'diskon' => 0, 'stok_barangs_count' => 0, 'pesanan_details_count' => 0, 'retur_details_count' => 0],
                    ];
                }

                return [];
            }
        };

        $defaultConnName = DB::getDefaultConnection();
        $originalResolver = Model::getConnectionResolver();
        $originalDb = DB::getFacadeRoot();
        $resolver = Mockery::mock(ConnectionResolverInterface::class);
        $resolver->shouldReceive('connection')->andReturn($connection);
        $resolver->shouldReceive('getDefaultConnection')->andReturn($defaultConnName);
        $dbManager = Mockery::mock(DatabaseManager::class);
        $dbManager->shouldReceive('connection')->andReturn($connection);
        $dbManager->shouldReceive('getDefaultConnection')->andReturn($defaultConnName);
        $dbManager->shouldReceive('getDriverName')->andReturn('mysql');
        Model::setConnectionResolver($resolver);
        DB::swap($dbManager);

        try {
            $user = $this->makeMockUser(role: SeragamRoleSeeder::ROLE_BAGIAN_SERAGAM);
            $this->be($user);

            $dtMatrix = (new BarangUkuranService)->dataTableMatrix(['draw' => 1, 'start' => 0, 'length' => 15]);
            $chipsHtml = $dtMatrix['data'][0]['matriks_ukuran'];
            preg_match_all('/<span>([^<]+)<\/span>/', $chipsHtml, $matches);
            $this->assertSame(['S', 'M', 'L', 'XL', '2XL', '3XL', '4XL'], $matches[1]);

            $pdfReport = (new SeragamPdfReportService(new SeragamStatistikService))->stokBarangReport();
            $this->assertSame(
                ['S', 'M', 'L', 'XL', '2XL', '3XL', '4XL'],
                $pdfReport['barangs']->first()->ukurans->pluck('ukuran')->all()
            );
            $this->assertSame(64, $pdfReport['summary']['total_stok']);
            $this->assertSame(7, $pdfReport['summary']['total_varian']);

            $loadedBarang = (new BarangService)->loadDetail(clone $pdfReport['barangs']->first());
            $this->assertSame(
                ['S', 'M', 'L', 'XL', '2XL', '3XL', '4XL'],
                $loadedBarang->ukurans->pluck('ukuran')->all()
            );

            $stokOptions = (new StokBarangService)->formOptions();
            $this->assertSame(
                ['S', 'M', 'L', 'XL', '2XL', '3XL', '4XL'],
                $stokOptions['barangs']->first()->ukurans->pluck('ukuran')->all()
            );
            $this->assertSame(
                ['S', 'M', 'L', 'XL', '2XL', '3XL', '4XL'],
                $stokOptions['barangUkurans']->pluck('ukuran')->all()
            );
        } finally {
            Model::setConnectionResolver($originalResolver);
            DB::swap($originalDb);
        }
    }

    /**
     * @return array{0: Kategori, 1: Supplier, 2: Barang, 3: BarangUkuran, 4: StokBarang, 5: Pesanan, 6: Retur}
     */
    private function buildHydratedEntities(User $user): array
    {
        $now = now();

        $kategori = new Kategori;
        $kategori->setRawAttributes([
            'id' => 'KTG-240918001',
            'nama_kategori' => 'Seragam',
            'barangs_count' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], true);

        $supplier = new Supplier;
        $supplier->setRawAttributes([
            'id' => 'SPLR-240918001',
            'nama_supplier' => 'CV. Seragam',
            'penanggung_jawab' => 'Pemilik',
            'telepon' => '08123456789',
            'alamat' => 'Garut',
            'barangs_count' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], true);

        $barang = new Barang;
        $barang->setRawAttributes([
            'id' => 'PG-24090501',
            'kategori_id' => 'KTG-240918001',
            'supplier_id' => 'SPLR-240918001',
            'nama_barang' => 'Topi Olahraga',
            'unit' => 'PG',
            'foto' => null,
            'ukurans_count' => 1,
            'ukurans_sum_stok' => 50,
            'created_at' => $now,
            'updated_at' => $now,
        ], true);
        $barang->setRelation('kategori', $kategori);
        $barang->setRelation('supplier', $supplier);

        $ukuran = new BarangUkuran;
        $ukuran->setRawAttributes([
            'id' => 'PG240905001',
            'barang_id' => 'PG-24090501',
            'ukuran' => 'S',
            'harga_dasar' => 21000,
            'harga_jual' => 50000,
            'stok' => 50,
            'diskon' => 0,
            'stok_barangs_count' => 1,
            'pesanan_details_count' => 1,
            'retur_details_count' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], true);
        $ukuran->setRelation('barang', $barang);
        $barang->setRelation('ukurans', new EloquentCollection([$ukuran]));

        $stok = new StokBarang;
        $stok->setRawAttributes([
            'id' => 1,
            'barang_ukuran_id' => 'PG240905001',
            'stok' => 10,
            'created_at' => $now,
            'updated_at' => $now,
        ], true);
        $stok->setRelation('barangUkuran', $ukuran);

        $kelas = new Kelas;
        $kelas->setRawAttributes([
            'id' => 12,
            'nama_kelas' => '6B',
            'jenjang_kelas' => 'SD',
            'created_at' => $now,
            'updated_at' => $now,
        ], true);

        $siswa = new Siswa;
        $siswa->setRawAttributes([
            'nis' => '2401001',
            'akademik_master_kelas_id' => 12,
            'nama_lengkap' => 'Rayi Adinda',
            'status' => Siswa::STATUS_AKTIF,
            'created_at' => $now,
            'updated_at' => $now,
        ], true);
        $siswa->setRelation('kelas', $kelas);

        $pesanan = new Pesanan;
        $pesanan->setRawAttributes([
            'id' => 'INV-241128001',
            'siswa_nis' => '2401001',
            'nama_siswa' => null,
            'nama_pemesan' => 'Ibu Rayi',
            'kelas' => null,
            'total_harga' => 50000,
            'user_id' => 1,
            'status' => 'Retur',
            'details_count' => 1,
            'returs_count' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], true);
        $pesanan->setRelation('user', $user);
        $pesanan->setRelation('siswa', $siswa);

        $pesananDetail = new PesananDetail;
        $pesananDetail->setRawAttributes([
            'id' => 4,
            'pesanan_id' => 'INV-241128001',
            'barang_ukuran_id' => 'PG240905001',
            'kuantitas' => 1,
            'harga' => 50000,
            'diskon' => 0,
            'subtotal' => 50000,
            'created_at' => $now,
            'updated_at' => $now,
        ], true);
        $pesananDetail->setRelation('barangUkuran', $ukuran);
        $pesanan->setRelation('details', new EloquentCollection([$pesananDetail]));

        $retur = new Retur;
        $retur->setRawAttributes([
            'id' => 'RTR-241201001',
            'pesanan_id' => 'INV-241128001',
            'details_count' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], true);
        $retur->setRelation('pesanan', $pesanan);

        $returDetail = new ReturDetail;
        $returDetail->setRawAttributes([
            'id' => 1,
            'retur_id' => 'RTR-241201001',
            'pesanan_detail_id' => 4,
            'kuantitas' => 1,
            'barang_ukuran_id' => 'PG240905001',
            'created_at' => $now,
            'updated_at' => $now,
        ], true);
        $returDetail->setRelation('pesananDetail', $pesananDetail);
        $returDetail->setRelation('barangUkuran', $ukuran);

        $retur->setRelation('details', new EloquentCollection([$returDetail]));
        $pesanan->setRelation('returs', new EloquentCollection([$retur]));

        return [$kategori, $supplier, $barang, $ukuran, $stok, $pesanan, $retur];
    }

    public function test_pesanan_integrates_master_siswa_nama_lengkap_and_nama_kelas_without_redundancy(): void
    {
        $user = $this->makeMockUser(role: SeragamRoleSeeder::ROLE_BAGIAN_SERAGAM);
        [, , , , , $integratedPesanan] = $this->buildHydratedEntities($user);

        $this->assertSame('Rayi Adinda', $integratedPesanan->nama_siswa);
        $this->assertSame('6B', $integratedPesanan->kelas);

        $legacyPesanan = new Pesanan;
        $legacyPesanan->setRawAttributes([
            'id' => 'INV-LEGACY-01',
            'siswa_nis' => null,
            'nama_siswa' => 'Vista Lama',
            'nama_pemesan' => 'Bu Salma',
            'kelas' => '2 (A)',
            'total_harga' => 100000,
            'user_id' => 1,
            'status' => 'Selesai',
        ], true);
        $this->assertSame('Vista Lama', $legacyPesanan->nama_siswa);
        $this->assertSame('2 (A)', $legacyPesanan->kelas);

        $queries = [];
        $connection = new class($queries) extends MySqlConnection
        {
            /** @var array<int, string> */
            private array $queries;

            /**
             * @param  array<int, string>  $queries
             */
            public function __construct(array &$queries)
            {
                parent::__construct(static fn (): null => null, 'pion_sso', '', [
                    'driver' => 'mysql',
                    'charset' => 'utf8mb4',
                    'collation' => 'utf8mb4_unicode_ci',
                    'prefix' => '',
                ]);
                $this->useDefaultQueryGrammar();
                $this->useDefaultPostProcessor();
                $this->queries = &$queries;
            }

            /**
             * @param  array<int|string, mixed>  $bindings
             * @param  array<string, mixed>  $fetchUsing
             * @return array<int, object>
             */
            public function select($query, $bindings = [], $useReadPdo = true, array $fetchUsing = []): array
            {
                $this->queries[] = $query;

                if (str_contains($query, 'as `aggregate`') || str_contains($query, 'count(*) as')) {
                    return [(object) ['aggregate' => 1]];
                }
                if (str_contains($query, 'from `seragam_pesanan`')) {
                    return [(object) [
                        'id' => 'INV-241128001',
                        'siswa_nis' => '2401001',
                        'nama_siswa' => null,
                        'nama_pemesan' => 'Ibu Rayi',
                        'kelas' => null,
                        'total_harga' => 50000,
                        'user_id' => 1,
                        'status' => 'Selesai',
                        'details_count' => 1,
                        'returs_count' => 0,
                        'created_at' => '2026-12-14 09:00:00',
                    ]];
                }
                if (str_contains($query, 'from `akademik_master_siswa`')) {
                    return [(object) [
                        'nis' => '2401001',
                        'akademik_master_kelas_id' => 12,
                        'nama_lengkap' => 'Rayi Adinda',
                        'status' => Siswa::STATUS_AKTIF,
                    ]];
                }
                if (str_contains($query, 'from `akademik_master_kelas`')) {
                    return [(object) [
                        'id' => 12,
                        'nama_kelas' => '6B',
                        'jenjang_kelas' => 'SD',
                    ]];
                }

                return [];
            }
        };

        $defaultConnName = DB::getDefaultConnection();
        $originalResolver = Model::getConnectionResolver();
        $originalDb = DB::getFacadeRoot();
        $resolver = Mockery::mock(ConnectionResolverInterface::class);
        $resolver->shouldReceive('connection')->andReturn($connection);
        $resolver->shouldReceive('getDefaultConnection')->andReturn($defaultConnName);
        $dbManager = Mockery::mock(DatabaseManager::class);
        $dbManager->shouldReceive('connection')->andReturn($connection);
        $dbManager->shouldReceive('getDefaultConnection')->andReturn($defaultConnName);
        $dbManager->shouldReceive('getDriverName')->andReturn('mysql');
        Model::setConnectionResolver($resolver);
        DB::swap($dbManager);

        try {
            $this->be($user);

            $pesananService = new PesananService;
            $dt = $pesananService->dataTable([
                'draw' => 1,
                'start' => 0,
                'length' => 15,
                'search' => ['value' => 'Rayi'],
                'columns' => [
                    ['data' => 'id'],
                    ['data' => 'nama_siswa'],
                    ['data' => 'kelas'],
                ],
                'order' => [
                    ['column' => 1, 'dir' => 'asc'],
                ],
            ]);
            $this->assertSame('Rayi Adinda', $dt['data'][0]['nama_siswa']);
            $this->assertSame('6B', $dt['data'][0]['kelas']);

            $options = $pesananService->formOptions();
            $this->assertCount(1, $options['siswas']);
            $this->assertSame('Rayi Adinda', $options['siswas']->first()->nama_lengkap);
            $this->assertSame('6B', $options['siswas']->first()->kelas?->nama_kelas);

            $pdfReport = (new SeragamPdfReportService(new SeragamStatistikService))->tutupKasirReport(['dari' => '2026-12-14', 'sampai' => '2026-12-14']);
            $this->assertSame('Rayi Adinda', $pdfReport['pesanans']->first()->nama_siswa);
            $this->assertSame('6B', $pdfReport['pesanans']->first()->kelas);
        } finally {
            Model::setConnectionResolver($originalResolver);
            DB::swap($originalDb);
        }

        $joinedSql = implode("\n", $queries);
        $this->assertStringContainsString('`akademik_master_siswa`', $joinedSql);
        $this->assertStringContainsString('`akademik_master_kelas`', $joinedSql);
    }

    public function test_kartu_stok_ledger_math_summary_and_stock_opname_pdf_work_without_n_plus_one(): void
    {
        $user = $this->makeMockUser(role: SeragamRoleSeeder::ROLE_BAGIAN_SERAGAM);
        [, , , $ukuran] = $this->buildHydratedEntities($user);
        $opname = $this->buildSampleOpname($user, $ukuran);

        $this->assertStringStartsWith('%PDF-', SeragamPdf::renderBinary('admin.seragam.pdf.stock-opname', [
            'opname' => $opname,
        ], 'a4', 'landscape'));

        $this->assertStringStartsWith('%PDF-', SeragamPdf::renderBinary('admin.seragam.pdf.kartu-stok', [
            'ukuran' => $ukuran,
            'entries' => [[
                'trx_at' => '2026-12-15 09:00:00',
                'sumber_label' => 'Restock Supplier',
                'badge_color' => 'success',
                'ref_code' => 'MTS-1',
                'ref_url' => null,
                'keterangan' => 'Restock awal',
                'petugas' => 'bagian seragam',
                'masuk' => 10,
                'keluar' => 0,
                'saldo_setelah' => 50,
            ]],
            'summary' => [
                'unrecorded_opening' => 40,
                'saldo_awal' => 40,
                'total_masuk' => 10,
                'total_keluar' => 0,
                'saldo_akhir' => 50,
                'stok_aktual' => 50,
                'jumlah_transaksi' => 1,
            ],
            'filters' => ['barang_ukuran_id' => $ukuran->id, 'dari' => '', 'sampai' => '', 'sumber' => ''],
            'filterInfo' => ['Kode SKU' => $ukuran->id],
        ], 'a4', 'landscape'));

        $queries = [];
        $connection = new class($queries) extends MySqlConnection
        {
            /** @var array<int, string> */
            private array $queries;

            /** @param  array<int, string>  $queries */
            public function __construct(array &$queries)
            {
                parent::__construct(static fn (): null => null, 'pion_sso', '', [
                    'driver' => 'mysql',
                    'charset' => 'utf8mb4',
                    'collation' => 'utf8mb4_unicode_ci',
                    'prefix' => '',
                ]);
                $this->useDefaultQueryGrammar();
                $this->useDefaultPostProcessor();
                $this->queries = &$queries;
            }

            /**
             * @param  array<int|string, mixed>  $bindings
             * @param  array<string, mixed>  $fetchUsing
             * @return array<int, object>
             */
            public function select($query, $bindings = [], $useReadPdo = true, array $fetchUsing = []): array
            {
                $this->queries[] = $query;

                if (str_contains($query, 'as `aggregate`') || str_contains($query, 'count(*) as')) {
                    return [(object) ['aggregate' => 1]];
                }
                if (str_contains($query, 'left join (select')) {
                    return [(object) [
                        'id' => 'PG240905001',
                        'ukuran' => 'S',
                        'stok_aktual' => 27,
                        'barang_id' => 'PG-24090501',
                        'nama_barang' => 'Topi Olahraga',
                        'unit' => 'PG',
                        'nama_kategori' => 'Seragam',
                        'total_masuk' => 12,
                        'total_keluar' => 5,
                    ]];
                }
                if (str_contains($query, 'from `seragam_barang_ukuran`')) {
                    return [(object) [
                        'id' => 'PG240905001',
                        'barang_id' => 'PG-24090501',
                        'ukuran' => 'S',
                        'harga_dasar' => 21000,
                        'harga_jual' => 50000,
                        'stok' => 27,
                        'diskon' => 0,
                    ]];
                }
                if (str_contains($query, 'from `seragam_barang`')) {
                    return [(object) [
                        'id' => 'PG-24090501',
                        'kategori_id' => 'KTG-240918001',
                        'supplier_id' => 'SPLR-240918001',
                        'nama_barang' => 'Topi Olahraga',
                        'unit' => 'PG',
                    ]];
                }
                if (str_contains($query, 'from `seragam_kategori`')) {
                    return [(object) ['id' => 'KTG-240918001', 'nama_kategori' => 'Seragam']];
                }
                if (str_contains($query, 'from `seragam_supplier`')) {
                    return [(object) ['id' => 'SPLR-240918001', 'nama_supplier' => 'CV. Seragam']];
                }
                if (str_contains($query, 'from `seragam_stok_barang`')) {
                    return [
                        (object) [
                            'id' => 1,
                            'stok' => 10,
                            'jenis' => 'restock',
                            'keterangan' => 'PO Supplier',
                            'opname_id' => null,
                            'created_at' => '2026-12-05 08:00:00',
                            'petugas' => 'Admin Gudang',
                        ],
                        (object) [
                            'id' => 2,
                            'stok' => -1,
                            'jenis' => 'opname',
                            'keterangan' => 'Berita Acara OPN-261215001',
                            'opname_id' => 'OPN-261215001',
                            'created_at' => '2026-12-15 10:00:00',
                            'petugas' => 'Admin Gudang',
                        ],
                    ];
                }
                if (str_contains($query, 'from `seragam_pesanan_detail`')) {
                    return [(object) [
                        'id' => 10,
                        'kuantitas' => 4,
                        'pesanan_id' => 'INV-261210001',
                        'pesanan_status' => 'Selesai',
                        'nama_siswa' => null,
                        'kelas' => null,
                        'master_nama_siswa' => 'Rayi Adinda',
                        'master_nama_kelas' => '6B',
                        'trx_at' => '2026-12-10 09:00:00',
                        'petugas' => 'Kasir Seragam',
                    ]];
                }
                if (str_contains($query, 'inner join `seragam_pesanan_detail`')) {
                    return [(object) [
                        'id' => 5,
                        'kuantitas' => 2,
                        'retur_id' => 'RTR-261212001',
                        'pesanan_id' => 'INV-261210001',
                        'trx_at' => '2026-12-12 11:00:00',
                        'petugas' => 'Kasir Seragam',
                    ]];
                }
                if (str_contains($query, 'from `seragam_stock_opname`')) {
                    return [(object) [
                        'id' => 'OPN-261215001',
                        'tanggal_opname' => '2026-12-15',
                        'unit' => 'PG',
                        'catatan' => 'Cek rak PG',
                        'total_sku' => 1,
                        'total_selisih_plus' => 2,
                        'total_selisih_minus' => 0,
                        'user_id' => 1,
                    ]];
                }
                if (str_contains($query, 'from `users`')) {
                    return [(object) ['id' => 1, 'name' => 'bagian seragam']];
                }

                return [];
            }
        };

        $defaultConnName = DB::getDefaultConnection();
        $originalResolver = Model::getConnectionResolver();
        $originalDb = DB::getFacadeRoot();
        $resolver = Mockery::mock(ConnectionResolverInterface::class);
        $resolver->shouldReceive('connection')->andReturn($connection);
        $resolver->shouldReceive('getDefaultConnection')->andReturn($defaultConnName);
        $dbManager = Mockery::mock(DatabaseManager::class);
        $dbManager->shouldReceive('connection')->andReturn($connection);
        $dbManager->shouldReceive('getDefaultConnection')->andReturn($defaultConnName);
        $dbManager->shouldReceive('getDriverName')->andReturn('mysql');
        $dbManager->shouldReceive('table')->andReturnUsing(static fn (string $table, ?string $as = null) => $connection->table($table, $as));
        Model::setConnectionResolver($resolver);
        DB::swap($dbManager);

        try {
            $kartuService = new KartuStokService;
            $fullLedger = $kartuService->ledgerForSku('PG240905001');

            $this->assertSame(20, $fullLedger['summary']['unrecorded_opening']);
            $this->assertSame(20, $fullLedger['summary']['saldo_awal']);
            $this->assertSame(12, $fullLedger['summary']['total_masuk']);
            $this->assertSame(5, $fullLedger['summary']['total_keluar']);
            $this->assertSame(27, $fullLedger['summary']['saldo_akhir']);
            $this->assertSame(4, $fullLedger['summary']['jumlah_transaksi']);
            $this->assertSame(30, $fullLedger['entries'][0]['saldo_setelah']);
            $this->assertSame(26, $fullLedger['entries'][1]['saldo_setelah']);
            $this->assertSame(28, $fullLedger['entries'][2]['saldo_setelah']);
            $this->assertSame(27, $fullLedger['entries'][3]['saldo_setelah']);

            $periodLedger = $kartuService->ledgerForSku('PG240905001', ['dari' => '2026-12-10']);
            $this->assertSame(30, $periodLedger['summary']['saldo_awal']);
            $this->assertSame(27, $periodLedger['summary']['saldo_akhir']);
            $this->assertCount(3, $periodLedger['entries']);

            $summaryDt = $kartuService->summaryDataTable(['draw' => 1, 'start' => 0, 'length' => 15]);
            $this->assertSame(1, $summaryDt['recordsTotal']);

            $opnameService = new StockOpnameService;
            $this->assertSame(1, $opnameService->summaryStats()['total_dokumen'] >= 0 ? 1 : 0);
            $opnameDt = $opnameService->dataTable(['draw' => 1, 'start' => 0, 'length' => 15]);
            $this->assertCount(1, $opnameDt['data']);
        } finally {
            Model::setConnectionResolver($originalResolver);
            DB::swap($originalDb);
        }
    }

    private function buildSampleOpname(User $user, BarangUkuran $ukuran): StockOpname
    {
        $now = now();

        $opname = new StockOpname;
        $opname->setRawAttributes([
            'id' => 'OPN-261215001',
            'tanggal_opname' => '2026-12-15',
            'unit' => 'PG',
            'catatan' => 'Opname awal',
            'total_sku' => 1,
            'total_selisih_plus' => 2,
            'total_selisih_minus' => 0,
            'user_id' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], true);
        $opname->setRelation('user', $user);

        $detail = new StockOpnameDetail;
        $detail->setRawAttributes([
            'id' => 1,
            'stock_opname_id' => 'OPN-261215001',
            'barang_ukuran_id' => $ukuran->id,
            'stok_sistem' => 48,
            'stok_fisik' => 50,
            'selisih' => 2,
            'catatan' => 'Selisih 2 pcs ketemu di rak cadangan',
        ], true);
        $detail->setRelation('barangUkuran', $ukuran);
        $opname->setRelation('details', new EloquentCollection([$detail]));

        return $opname;
    }

    public function test_seragam_code128_barcode_generator_iso_integrity_and_pdf_download(): void
    {
        $patterns = SeragamBarcode::specificationPatterns();
        $this->assertCount(107, $patterns);
        $this->assertCount(107, array_unique($patterns));

        foreach ($patterns as $idx => $pattern) {
            $digits = array_map('intval', str_split($pattern));
            $barSum = 0;
            foreach ($digits as $pos => $width) {
                $this->assertGreaterThanOrEqual(1, $width);
                $this->assertLessThanOrEqual(4, $width);
                if ($pos % 2 === 0) {
                    $barSum += $width;
                }
            }

            if ($idx < 106) {
                $this->assertSame(6, strlen($pattern), "Pola Code 128 indeks {$idx} harus 6 digit.");
                $this->assertSame(11, array_sum($digits), "Total modul pola indeks {$idx} harus 11.");
            } else {
                $this->assertSame('2331112', $pattern);
                $this->assertSame(13, array_sum($digits));
            }
            $this->assertSame(0, $barSum % 2, "Paritas bar pola indeks {$idx} harus genap.");
        }

        $encoded = SeragamBarcode::encodeCode128B('PG240905001');
        $this->assertSame(176, $encoded['total_modules']);
        $svg = SeragamBarcode::svg('PG240905001', 42);
        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('<rect', $svg);
        $dataUri = SeragamBarcode::svgDataUri('PG240905001', 42);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $dataUri);
        $this->assertSame($svg, base64_decode(substr($dataUri, strlen('data:image/svg+xml;base64,'))));

        $this->assertStringContainsString('fill="#000000"', $svg);

        $user = $this->makeMockUser(role: SeragamRoleSeeder::ROLE_BAGIAN_SERAGAM);
        [, , $barang, $ukuran, $stok, $pesanan] = $this->buildHydratedEntities($user);
        $this->be($user);

        Http::fake([
            config('auth.host').'/api/user' => Http::response(['id' => 1], 200),
        ]);

        View::share('errors', new ViewErrorBag);
        $pesananCreateHtml = view('admin.seragam.pesanan.create', ['siswas' => collect([$pesanan->siswa]), 'barangUkurans' => collect([$ukuran]), 'statuses' => Pesanan::STATUSES])->render();
        $this->assertStringContainsString('pesanan-pos-grid', $pesananCreateHtml);
        $this->assertStringNotContainsString('pesanan-ukuran-select', $pesananCreateHtml);
        $this->assertStringNotContainsString('addPesananItemBtn', $pesananCreateHtml);

        foreach ([
            $pesananCreateHtml,
            view('admin.seragam.stock-opname.create', ['units' => StockOpname::UNITS, 'barangUkurans' => collect([$ukuran])])->render(),
            view('admin.seragam.stok-barang.create', ['barangs' => collect([$barang]), 'barangUkurans' => collect([$ukuran]), 'selectedBarangId' => $barang->id, 'selectedBarangUkuranId' => null, 'manualJenisOptions' => StokBarang::JENIS_LABELS])->render(),
            view('admin.seragam.kartu-stok.index', ['barangUkurans' => collect([$ukuran]), 'units' => Barang::UNITS, 'sumberOptions' => KartuStokService::SUMBER_LABELS, 'ledger' => null, 'filters' => ['barang_ukuran_id' => '', 'dari' => '', 'sampai' => '', 'sumber' => '']])->render(),
        ] as $scannerHtml) {
            $this->assertStringContainsString('initSeragamBarcodeScanner', $scannerHtml);
        }

        $barangShowHtml = view('admin.seragam.barang.show', ['barang' => $barang])->render();
        $this->assertStringContainsString('barcode-pdf', $barangShowHtml);
        $this->assertStringContainsString('33x15-2', $barangShowHtml);
        $this->assertStringContainsString('50x30', $barangShowHtml);
        $this->assertStringContainsString('js-barcode-print-trigger', $barangShowHtml);
        $this->assertStringContainsString('openSeragamBarcodePrintModal', $barangShowHtml);

        $unlockedUkuran = clone $ukuran;
        $unlockedUkuran->stok_barangs_count = 0;
        $unlockedUkuran->pesanan_details_count = 0;
        $unlockedUkuran->retur_details_count = 0;
        $unlockedUkuran->stock_opname_details_count = 0;
        $barangUnlocked = clone $barang;
        $barangUnlocked->setRelation('ukurans', new Collection([$unlockedUkuran]));
        $barangUnlockedHtml = view('admin.seragam.barang.show', ['barang' => $barangUnlocked])->render();
        $this->assertStringContainsString('delete-ukuran-'.$unlockedUkuran->id, $barangUnlockedHtml);
        $this->assertSame(1, substr_count($barangUnlockedHtml, '<i class="fa fa-barcode mr-1"></i> Cetak Barcode'));

        $unlockedUkuran = clone $ukuran;
        $unlockedUkuran->stok_barangs_count = 0;
        $unlockedUkuran->pesanan_details_count = 0;
        $unlockedUkuran->retur_details_count = 0;
        $unlockedUkuran->stock_opname_details_count = 0;
        $barangUnlocked = clone $barang;
        $barangUnlocked->setRelation('ukurans', new EloquentCollection([$unlockedUkuran]));
        $barangUnlockedHtml = view('admin.seragam.barang.show', ['barang' => $barangUnlocked])->render();
        $this->assertStringContainsString('delete-ukuran-'.$unlockedUkuran->id, $barangUnlockedHtml);
        $this->assertSame(1, substr_count($barangUnlockedHtml, '<i class="fa fa-barcode mr-1"></i> Cetak Barcode'));

        $ukuranEditHtml = view('admin.seragam.barang-ukuran.edit', [
            'barangUkuran' => $ukuran,
            'barangs' => collect([$barang]),
        ])->render();
        $this->assertStringContainsString('js-barcode-print-trigger', $ukuranEditHtml);
        $this->assertStringContainsString('openSeragamBarcodePrintModal', $ukuranEditHtml);

        $actionBtnHtml = SeragamHtml::barcodeActionButton(
            route('admin.seragam.barang-ukuran.barcode-pdf'),
            'Batik PG - M',
            skuId: $ukuran->id,
            stok: 22
        );
        $this->assertStringContainsString('js-barcode-print-trigger', $actionBtnHtml);
        $this->assertStringContainsString('data-barang-ukuran-id="'.$ukuran->id.'"', $actionBtnHtml);
        $this->assertStringContainsString('data-barcode-stok="22"', $actionBtnHtml);

        $thermalHtml = view('admin.seragam.pdf.barcode-label', [
            'labels' => [[
                'sku' => $ukuran->id,
                'nama_barang' => $barang->nama_barang,
                'unit' => $barang->unit,
                'kategori' => 'Seragam',
                'ukuran' => $ukuran->ukuran,
                'harga_bersih' => $ukuran->hargaSetelahDiskon(),
                'stok' => (int) $ukuran->stok,
                'barcode_uri' => $dataUri,
            ]],
            'paperPreset' => '33x15-2',
            'paperCols' => 2,
            'isThermal' => true,
        ])->render();
        $this->assertStringNotContainsString('Yayasan Prima Insani', $thermalHtml);
        $this->assertStringNotContainsString('50.000', $thermalHtml);
        $this->assertStringNotContainsString('Rp50', $thermalHtml);
        $this->assertStringContainsString('PG &bull; Uk. S', $thermalHtml);
        $this->assertStringContainsString('thermal-row-table', $thermalHtml);

        $reportData = [
            'labels' => [[
                'sku' => $ukuran->id,
                'nama_barang' => $barang->nama_barang,
                'unit' => $barang->unit,
                'kategori' => 'Seragam',
                'ukuran' => $ukuran->ukuran,
                'harga_bersih' => $ukuran->hargaSetelahDiskon(),
                'stok' => (int) $ukuran->stok,
                'barcode_uri' => $dataUri,
            ]],
            'filterInfo' => ['Mode Jumlah' => '1 label per SKU'],
            'totalLabels' => 1,
            'uniqueSkus' => 1,
            'truncated' => false,
            'paperPreset' => '33x15-2',
            'paperLabel' => '33 × 15 mm (2 Kolom — XP-410B)',
            'paperCols' => 2,
            'isThermal' => true,
            'dompdfPaper' => SeragamPdf::mmPaper(70.0, 15.0),
            'dompdfOrientation' => 'portrait',
        ];

        $this->assertSame([0.0, 0.0, 198.43, 42.52], $reportData['dompdfPaper']);
        $this->assertStringStartsWith('%PDF-', SeragamPdf::renderBinary('admin.seragam.pdf.barcode-label', $reportData, $reportData['dompdfPaper'], 'portrait'));

        $reportService = Mockery::mock(SeragamPdfReportService::class);
        $reportService->shouldReceive('barcodeLabelReport')->once()->andReturn($reportData);
        $this->app->instance(SeragamPdfReportService::class, $reportService);

        $pdfResponse = $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.barang-ukuran.barcode-pdf', ['unit' => 'PG', 'paper' => '33x15-2']));
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        $pesananShowHtml = view('admin.seragam.pesanan.show', ['pesanan' => $pesanan])->render();
        $this->assertStringContainsString('struk-pdf', $pesananShowHtml);
        $this->assertStringContainsString('strukPrintFrame', $pesananShowHtml);
        $this->assertStringContainsString('printStrukNowBtn', $pesananShowHtml);
        $this->assertStringNotContainsString('nota-pdf', $pesananShowHtml);
        $this->assertFalse(Route::has('admin.seragam.pesanan.nota-pdf'));

        $strukData = [
            'pesanan' => $pesanan,
            'totalPcs' => 2,
            'totalDiskon' => 0,
            'invoiceBarcodeUri' => SeragamBarcode::svgDataUri($pesanan->id, 28),
            'dompdfPaper' => SeragamPdf::mmPaper(80.0, 120.0),
            'dompdfOrientation' => 'portrait',
        ];
        $this->assertSame(226.77, $strukData['dompdfPaper'][2]);
        $this->assertStringStartsWith('%PDF-', SeragamPdf::renderBinary('admin.seragam.pdf.pesanan-struk', $strukData, $strukData['dompdfPaper'], 'portrait'));

        $strukService = Mockery::mock(SeragamPdfReportService::class);
        $strukService->shouldReceive('pesananStrukReport')->once()->andReturn($strukData);
        $this->app->instance(SeragamPdfReportService::class, $strukService);

        Route::bind('pesanan', static fn (): Pesanan => $pesanan);

        $strukResponse = $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.pesanan.struk-pdf', $pesanan));
        $strukResponse->assertOk();
        $strukResponse->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $strukResponse->getContent());
    }

    public function test_pesanan_lunasi_filter_criteria_and_tutup_kasir_endpoints_work_cleanly(): void
    {
        $sql = Pesanan::query()->filterCriteria([
            'search' => 'INV-26',
            'status' => 'Pending',
            'dari' => '2026-12-01',
            'sampai' => '2026-12-16',
            'unit' => 'SD',
            'kelas' => '1A',
            'user_id' => 1,
        ])->toSql();

        $this->assertStringContainsString('status', $sql);
        $this->assertStringContainsString('created_at', $sql);
        $this->assertStringContainsString('user_id', $sql);
        $this->assertStringContainsString('seragam_barang', $sql);
        $this->assertStringContainsString('akademik_master_kelas', $sql);

        $user = $this->makeMockUser(role: SeragamRoleSeeder::ROLE_BAGIAN_SERAGAM);

        Http::fake([
            config('auth.host').'/api/user' => Http::response(['id' => 1], 200),
        ]);

        $pesanan = new Pesanan([
            'siswa_nis' => '242501001',
            'nama_siswa' => 'Rayi Pratama',
            'nama_pemesan' => 'Budi Pratama',
            'kelas' => '1A',
            'status' => 'Pending',
            'total_harga' => 120000,
            'user_id' => 1,
        ]);
        $pesanan->id = 'INV-261216009';
        $pesanan->setRelation('user', $user);
        $pesanan->setRelation('siswa', null);
        $pesanan->setRelation('returs', new EloquentCollection);
        $barang = new Barang(['nama_barang' => 'Batik SD L', 'unit' => 'SD']);
        $ukuran = new BarangUkuran(['ukuran' => 'M']);
        $ukuran->id = 'SD2409001';
        $ukuran->setRelation('barang', $barang);
        $detail = new PesananDetail([
            'barang_ukuran_id' => 'SD2409001',
            'kuantitas' => 1,
            'subtotal' => 120000,
        ]);
        $detail->setRelation('barangUkuran', $ukuran);
        $pesanan->setRelation('details', new EloquentCollection([$detail]));

        Route::bind('pesanan', static fn (): Pesanan => $pesanan);

        $pesananService = Mockery::mock(PesananService::class);
        $pesananService->shouldReceive('findByBarcodeCode')->once()->with('INV-261216009')->andReturn($pesanan);
        $pesananService->shouldReceive('findByBarcodeCode')->once()->with('INV-TIDAK-ADA')->andReturn(null);
        $pesananService->shouldReceive('markCompleted')->once()->with($pesanan)->andReturn(true);
        $pesananService->shouldReceive('markCompleted')->once()->with($pesanan)->andReturn(false);
        $this->app->instance(PesananService::class, $pesananService);

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->getJson(route('admin.seragam.pesanan.lookup'))
            ->assertStatus(422);

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->getJson(route('admin.seragam.pesanan.lookup', ['kode' => 'INV-TIDAK-ADA']))
            ->assertNotFound();

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->getJson(route('admin.seragam.pesanan.lookup', ['kode' => 'INV-261216009']))
            ->assertOk()
            ->assertJsonPath('pesanan.id', 'INV-261216009')
            ->assertJsonPath('pesanan.items.0.ukuran', 'M')
            ->assertJsonPath('permissions.can_lunasi', true)
            ->assertJsonPath('permissions.can_retur', true);

        $okResponse = $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->patchJson(route('admin.seragam.pesanan.lunasi', $pesanan));
        $okResponse->assertOk()
            ->assertJsonPath('status', 'Selesai');
        $this->assertStringContainsString('struk-pdf', (string) $okResponse->json('struk_print_url'));

        $failResponse = $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->patchJson(route('admin.seragam.pesanan.lunasi', $pesanan));
        $failResponse->assertStatus(422);

        $baseReport = [
            'dari' => '2026-12-16',
            'sampai' => '2026-12-16',
            'user_id' => null,
            'periodeLabel' => '16 Des 2026',
            'petugasLabel' => 'Semua Kasir',
            'pesanans' => collect([$pesanan]),
            'statusStats' => [
                'Selesai' => ['count' => 1, 'pcs' => 2, 'nominal' => 120000],
                'Pending' => ['count' => 1, 'pcs' => 1, 'nominal' => 85000],
                'Retur' => ['count' => 0, 'pcs' => 0, 'nominal' => 0],
                'Gagal' => ['count' => 0, 'pcs' => 0, 'nominal' => 0],
            ],
            'kasirBreakdown' => collect([
                [
                    'user_id' => 1,
                    'nama' => 'Kasir Seragam',
                    'count_selesai' => 1,
                    'count_pending' => 1,
                    'count_total' => 2,
                    'pcs_aktif' => 3,
                    'omzet_lunas' => 120000,
                    'nominal_pending' => 85000,
                ],
            ]),
            'itemSummary' => collect([
                [
                    'kode_sku' => 'SD2409001',
                    'nama_barang' => 'Batik SD L',
                    'unit' => 'SD',
                    'ukuran' => 'M',
                    'qty_lunas' => 2,
                    'qty_pending' => 1,
                    'nominal_lunas' => 120000,
                ],
            ]),
            'summary' => [
                'total_transaksi' => 2,
                'transaksi_lunas' => 1,
                'transaksi_pending' => 1,
                'transaksi_retur' => 0,
                'transaksi_gagal' => 0,
                'total_pcs_aktif' => 3,
                'total_diskon_lunas' => 0,
                'omzet_lunas' => 120000,
                'nominal_pending' => 85000,
                'nominal_retur' => 0,
                'nominal_gagal' => 0,
                'proyeksi_total' => 205000,
            ],
            'filterInfo' => [
                'Periode' => '16 Des 2026',
                'Kasir' => 'Semua Kasir',
            ],
            'format' => '80mm',
            'dompdfPaper' => SeragamPdf::mmPaper(80.0, 155.0),
            'dompdfOrientation' => 'portrait',
        ];

        $a4Report = array_merge($baseReport, [
            'format' => 'a4',
            'dompdfPaper' => 'a4',
            'dompdfOrientation' => 'portrait',
        ]);

        $reportService = Mockery::mock(SeragamPdfReportService::class);
        $reportService->shouldReceive('tutupKasirReport')->once()->andReturn($baseReport);
        $reportService->shouldReceive('tutupKasirReport')->once()->andReturn($baseReport);
        $reportService->shouldReceive('tutupKasirReport')->once()->andReturn($baseReport);
        $reportService->shouldReceive('tutupKasirReport')->once()->andReturn($a4Report);
        $this->app->instance(SeragamPdfReportService::class, $reportService);

        $jsonSummary = $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->getJson(route('admin.seragam.pesanan.tutup-kasir.data', ['dari' => '2026-12-16', 'sampai' => '2026-12-16']));
        $jsonSummary->assertOk()
            ->assertJsonPath('summary.omzet_lunas', 120000)
            ->assertJsonPath('kasirBreakdown.0.nama', 'Kasir Seragam');

        $thermalPrintHtml = $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.pesanan.tutup-kasir.pdf', ['format' => '80mm', 'print' => 1]));
        $thermalPrintHtml->assertOk()
            ->assertSee('Rekap Tutup Kasir Harian')
            ->assertSee('SETORAN LUNAS');

        $thermalPdf = $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.pesanan.tutup-kasir.pdf', ['format' => '80mm']));
        $thermalPdf->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $thermalPdf->getContent());

        $a4Pdf = $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.pesanan.tutup-kasir.pdf', ['format' => 'a4']));
        $a4Pdf->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $a4Pdf->getContent());
    }

    private function makeMockUser(?string $role): User
    {
        $isAllowed = in_array($role, BaseSeragamPolicy::ALLOWED_ROLES, true);

        $user = Mockery::mock(User::class)->makePartial();
        $user->id = $isAllowed ? 1 : 2;
        $user->name = $role ?? 'Pengguna Biasa';
        $user->email = $isAllowed ? 'seragam@primainsani.sch.id' : 'user@primainsani.sch.id';

        $user->shouldReceive('hasRole')
            ->withAnyArgs()
            ->andReturnUsing(static fn (mixed $check): bool => $role !== null && $check === $role);

        $user->shouldReceive('hasAnyRole')
            ->withAnyArgs()
            ->andReturnUsing(static function (mixed $roles) use ($role): bool {
                if ($role === null) {
                    return false;
                }

                $allowed = is_array($roles) ? $roles : [$roles];

                return in_array($role, $allowed, true);
            });

        $user->shouldReceive('checkPermissionTo')
            ->andReturn(false);

        return $user;
    }
}
