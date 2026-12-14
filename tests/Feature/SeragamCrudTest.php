<?php

namespace Tests\Feature;

use App\Http\Requests\Admin\Seragam\BarangRequest;
use App\Http\Requests\Admin\Seragam\BarangUkuranRequest;
use App\Http\Requests\Admin\Seragam\KategoriRequest;
use App\Http\Requests\Admin\Seragam\PesananRequest;
use App\Http\Requests\Admin\Seragam\ReturRequest;
use App\Http\Requests\Admin\Seragam\StokBarangRequest;
use App\Http\Requests\Admin\Seragam\SupplierRequest;
use App\Models\Admin\Seragam\Barang;
use App\Models\Admin\Seragam\BarangUkuran;
use App\Models\Admin\Seragam\Kategori;
use App\Models\Admin\Seragam\Pesanan;
use App\Models\Admin\Seragam\PesananDetail;
use App\Models\Admin\Seragam\Retur;
use App\Models\Admin\Seragam\ReturDetail;
use App\Models\Admin\Seragam\StokBarang;
use App\Models\Admin\Seragam\Supplier;
use App\Models\User;
use App\Policies\Admin\Seragam\BarangPolicy;
use App\Policies\Admin\Seragam\BarangUkuranPolicy;
use App\Policies\Admin\Seragam\BaseSeragamPolicy;
use App\Policies\Admin\Seragam\KategoriPolicy;
use App\Policies\Admin\Seragam\PesananPolicy;
use App\Policies\Admin\Seragam\ReturPolicy;
use App\Policies\Admin\Seragam\StokBarangPolicy;
use App\Policies\Admin\Seragam\SupplierPolicy;
use App\Services\Admin\Seragam\BarangService;
use App\Services\Admin\Seragam\BarangUkuranService;
use App\Services\Admin\Seragam\KategoriService;
use App\Services\Admin\Seragam\PesananService;
use App\Services\Admin\Seragam\ReturService;
use App\Services\Admin\Seragam\StokBarangService;
use App\Services\Admin\Seragam\SupplierService;
use App\Support\SeragamCodeGenerator;
use Database\Seeders\SeragamRoleSeeder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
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
        $this->assertFalse(Route::has('admin.master.gedung.index'));

        $expectedRoutes = [
            'admin.seragam.kategori.index',
            'admin.seragam.supplier.index',
            'admin.seragam.barang.index',
            'admin.seragam.barang.show',
            'admin.seragam.barang-ukuran.index',
            'admin.seragam.stok-barang.index',
            'admin.seragam.pesanan.index',
            'admin.seragam.pesanan.show',
            'admin.seragam.retur.index',
            'admin.seragam.retur.show',
        ];

        foreach ($expectedRoutes as $routeName) {
            $this->assertTrue(Route::has($routeName), "Route {$routeName} harus terdaftar.");
        }
    }

    public function test_all_seragam_policies_are_registered_and_enforce_bagian_seragam_role(): void
    {
        $policyMap = [
            Kategori::class => KategoriPolicy::class,
            Supplier::class => SupplierPolicy::class,
            Barang::class => BarangPolicy::class,
            BarangUkuran::class => BarangUkuranPolicy::class,
            StokBarang::class => StokBarangPolicy::class,
            Pesanan::class => PesananPolicy::class,
            Retur::class => ReturPolicy::class,
        ];

        $authorizedUser = $this->makeMockUser(isBagianSeragam: true);
        $unauthorizedUser = $this->makeMockUser(isBagianSeragam: false);

        foreach ($policyMap as $modelClass => $policyClass) {
            $policy = Gate::getPolicyFor($modelClass);
            $this->assertInstanceOf($policyClass, $policy);
            $this->assertInstanceOf(BaseSeragamPolicy::class, $policy);

            $instance = new $modelClass;

            $this->assertTrue(Gate::forUser($authorizedUser)->allows('viewAny', $modelClass));
            $this->assertTrue(Gate::forUser($authorizedUser)->allows('create', $modelClass));
            $this->assertTrue(Gate::forUser($authorizedUser)->allows('view', $instance));
            $this->assertTrue(Gate::forUser($authorizedUser)->allows('update', $instance));
            $this->assertTrue(Gate::forUser($authorizedUser)->allows('delete', $instance));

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

        $stokReq = StokBarangRequest::create('/admin/seragam/stok-barang', 'POST', []);
        $this->assertArrayHasKey('barang_ukuran_id', $stokReq->rules());
        $this->assertContains('not_in:0', $stokReq->rules()['stok']);

        $pesananReq = PesananRequest::create('/admin/seragam/pesanan', 'POST', [
            'nama_siswa' => ' Rayi ',
            'nama_pemesan' => ' Ibu Rayi ',
            'kelas' => ' 6B ',
            'items' => [
                ['barang_ukuran_id' => 'SD240929021', 'kuantitas' => 1],
                ['barang_ukuran_id' => '', 'kuantitas' => ''],
            ],
        ]);
        (new \ReflectionMethod($pesananReq, 'prepareForValidation'))->invoke($pesananReq);
        $this->assertSame('Rayi', $pesananReq->input('nama_siswa'));
        $this->assertCount(1, $pesananReq->input('items'));

        $returReq = ReturRequest::create('/admin/seragam/retur', 'POST', [
            'pesanan_id' => 'INV-241128001',
            'items' => [
                ['pesanan_detail_id' => 4, 'kuantitas' => 1, 'barang_ukuran_id' => ''],
            ],
        ]);
        (new \ReflectionMethod($returReq, 'prepareForValidation'))->invoke($returReq);
        $this->assertNull($returReq->input('items.0.barang_ukuran_id'));
        $this->assertArrayHasKey('pesanan_id', $returReq->rules());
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
        $pesanan->setRawAttributes(['id' => 'INV-1', 'returs_count' => 1], true);
        $this->assertFalse((new PesananService)->delete($pesanan));
    }

    public function test_all_seragam_views_render_without_lazy_loading_violations(): void
    {
        $this->assertTrue(Model::preventsLazyLoading());

        View::share('errors', new ViewErrorBag);
        $user = $this->makeMockUser(isBagianSeragam: true);
        $this->be($user);

        [$kategori, $supplier, $barang, $ukuran, $stok, $pesanan, $retur] = $this->buildHydratedEntities($user);

        $viewsToVerify = [
            ['admin.seragam.kategori.index', ['kategoris' => $this->paginateCollection([$kategori], 'admin.seragam.kategori.index')]],
            ['admin.seragam.kategori.create', []],
            ['admin.seragam.kategori.edit', ['kategori' => $kategori]],
            ['admin.seragam.supplier.index', ['suppliers' => $this->paginateCollection([$supplier], 'admin.seragam.supplier.index')]],
            ['admin.seragam.supplier.create', []],
            ['admin.seragam.supplier.edit', ['supplier' => $supplier]],
            ['admin.seragam.barang.index', [
                'barangs' => $this->paginateCollection([$barang], 'admin.seragam.barang.index'),
                'options' => ['kategoris' => collect([$kategori]), 'suppliers' => collect([$supplier]), 'units' => Barang::UNITS],
            ]],
            ['admin.seragam.barang.create', ['kategoris' => collect([$kategori]), 'suppliers' => collect([$supplier]), 'units' => Barang::UNITS]],
            ['admin.seragam.barang.edit', ['barang' => $barang, 'kategoris' => collect([$kategori]), 'suppliers' => collect([$supplier]), 'units' => Barang::UNITS]],
            ['admin.seragam.barang.show', ['barang' => $barang]],
            ['admin.seragam.barang-ukuran.index', [
                'ukurans' => $this->paginateCollection([$ukuran], 'admin.seragam.barang-ukuran.index'),
                'units' => Barang::UNITS,
                'options' => ['barangs' => collect([$barang])],
            ]],
            ['admin.seragam.barang-ukuran.create', ['barangs' => collect([$barang]), 'selectedBarangId' => $barang->id]],
            ['admin.seragam.barang-ukuran.edit', ['barangUkuran' => $ukuran, 'barangs' => collect([$barang])]],
            ['admin.seragam.stok-barang.index', [
                'stokLogs' => $this->paginateCollection([$stok], 'admin.seragam.stok-barang.index'),
                'units' => Barang::UNITS,
            ]],
            ['admin.seragam.stok-barang.create', ['barangUkurans' => collect([$ukuran]), 'selectedBarangUkuranId' => $ukuran->id]],
            ['admin.seragam.stok-barang.edit', ['stokBarang' => $stok, 'barangUkurans' => collect([$ukuran])]],
            ['admin.seragam.pesanan.index', [
                'pesanans' => $this->paginateCollection([$pesanan], 'admin.seragam.pesanan.index'),
                'statuses' => Pesanan::STATUSES,
            ]],
            ['admin.seragam.pesanan.create', ['barangUkurans' => collect([$ukuran]), 'statuses' => Pesanan::STATUSES]],
            ['admin.seragam.pesanan.edit', ['pesanan' => $pesanan, 'barangUkurans' => collect([$ukuran]), 'statuses' => Pesanan::STATUSES]],
            ['admin.seragam.pesanan.show', ['pesanan' => $pesanan]],
            ['admin.seragam.retur.index', ['returs' => $this->paginateCollection([$retur], 'admin.seragam.retur.index')]],
            ['admin.seragam.retur.create', ['pesanans' => collect([$pesanan]), 'barangUkurans' => collect([$ukuran]), 'selectedPesananId' => $pesanan->id]],
            ['admin.seragam.retur.edit', ['retur' => $retur, 'pesanans' => collect([$pesanan]), 'barangUkurans' => collect([$ukuran])]],
            ['admin.seragam.retur.show', ['retur' => $retur]],
        ];

        foreach ($viewsToVerify as [$viewName, $data]) {
            $html = view($viewName, $data)->render();
            $this->assertNotSame('', trim($html), "View {$viewName} gagal dirender.");
        }

        $sidebarHtml = view('layouts.sidebar')->render();
        $this->assertStringContainsString('Master Seragam', $sidebarHtml);
        $this->assertStringContainsString('Transaksi Seragam', $sidebarHtml);
        $this->assertStringNotContainsString('Master Gedung', $sidebarHtml);
    }

    public function test_unauthenticated_and_non_bagian_seragam_users_are_blocked_from_seragam_routes(): void
    {
        $this->get(route('admin.seragam.kategori.index'))
            ->assertRedirect(route('login'));

        Http::fake([
            config('auth.host').'/api/user' => Http::response(['id' => 2], 200),
        ]);

        $nonSeragamUser = $this->makeMockUser(isBagianSeragam: false);

        foreach ([
            route('admin.seragam.kategori.index'),
            route('admin.seragam.supplier.index'),
            route('admin.seragam.barang.index'),
            route('admin.seragam.barang-ukuran.index'),
            route('admin.seragam.stok-barang.index'),
            route('admin.seragam.pesanan.index'),
            route('admin.seragam.retur.index'),
        ] as $url) {
            $this->actingAs($nonSeragamUser)
                ->withSession(['access_token' => 'valid-token'])
                ->get($url)
                ->assertForbidden();
        }
    }

    public function test_authorized_bagian_seragam_user_can_access_all_module_index_routes(): void
    {
        Http::fake([
            config('auth.host').'/api/user' => Http::response(['id' => 1], 200),
        ]);

        $user = $this->makeMockUser(isBagianSeragam: true);
        [$kategori, $supplier, $barang, $ukuran, $stok, $pesanan, $retur] = $this->buildHydratedEntities($user);

        $kategoriService = Mockery::mock(KategoriService::class);
        $kategoriService->shouldReceive('paginate')->once()->andReturn($this->paginateCollection([$kategori], 'admin.seragam.kategori.index'));
        $this->app->instance(KategoriService::class, $kategoriService);

        $supplierService = Mockery::mock(SupplierService::class);
        $supplierService->shouldReceive('paginate')->once()->andReturn($this->paginateCollection([$supplier], 'admin.seragam.supplier.index'));
        $this->app->instance(SupplierService::class, $supplierService);

        $barangService = Mockery::mock(BarangService::class);
        $barangService->shouldReceive('paginate')->once()->andReturn($this->paginateCollection([$barang], 'admin.seragam.barang.index'));
        $barangService->shouldReceive('formOptions')->twice()->andReturn([
            'kategoris' => collect([$kategori]),
            'suppliers' => collect([$supplier]),
            'units' => Barang::UNITS,
        ]);
        $this->app->instance(BarangService::class, $barangService);

        $ukuranService = Mockery::mock(BarangUkuranService::class);
        $ukuranService->shouldReceive('paginate')->once()->andReturn($this->paginateCollection([$ukuran], 'admin.seragam.barang-ukuran.index'));
        $ukuranService->shouldReceive('formOptions')->twice()->andReturn(['barangs' => collect([$barang])]);
        $this->app->instance(BarangUkuranService::class, $ukuranService);

        $stokService = Mockery::mock(StokBarangService::class);
        $stokService->shouldReceive('paginate')->once()->andReturn($this->paginateCollection([$stok], 'admin.seragam.stok-barang.index'));
        $stokService->shouldReceive('formOptions')->once()->andReturn(['barangUkurans' => collect([$ukuran])]);
        $this->app->instance(StokBarangService::class, $stokService);

        $pesananService = Mockery::mock(PesananService::class);
        $pesananService->shouldReceive('paginate')->once()->andReturn($this->paginateCollection([$pesanan], 'admin.seragam.pesanan.index'));
        $pesananService->shouldReceive('formOptions')->once()->andReturn([
            'barangUkurans' => collect([$ukuran]),
            'statuses' => Pesanan::STATUSES,
        ]);
        $this->app->instance(PesananService::class, $pesananService);

        $returService = Mockery::mock(ReturService::class);
        $returService->shouldReceive('paginate')->once()->andReturn($this->paginateCollection([$retur], 'admin.seragam.retur.index'));
        $returService->shouldReceive('formOptions')->once()->andReturn([
            'pesanans' => collect([$pesanan]),
            'barangUkurans' => collect([$ukuran]),
        ]);
        $this->app->instance(ReturService::class, $returService);

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.kategori.index'))
            ->assertOk()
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
            ->assertSee('PG240905001');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.stok-barang.create'))
            ->assertOk()
            ->assertSee('Catat Mutasi Stok');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.pesanan.index'))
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
            ->assertSee('RTR-241201001');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.seragam.retur.create'))
            ->assertOk()
            ->assertSee('Buat Retur Seragam');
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

        $pesanan = new Pesanan;
        $pesanan->setRawAttributes([
            'id' => 'INV-241128001',
            'nama_siswa' => 'Rayi',
            'nama_pemesan' => 'Rayi',
            'kelas' => '6B',
            'total_harga' => 50000,
            'user_id' => 1,
            'status' => 'Retur',
            'details_count' => 1,
            'returs_count' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], true);
        $pesanan->setRelation('user', $user);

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

    /**
     * @param  array<int, Model>  $items
     */
    private function paginateCollection(array $items, string $routeName): LengthAwarePaginator
    {
        return new LengthAwarePaginator(
            items: collect($items),
            total: count($items),
            perPage: 15,
            currentPage: 1,
            options: ['path' => route($routeName)]
        );
    }

    private function makeMockUser(bool $isBagianSeragam): User
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->id = $isBagianSeragam ? 1 : 2;
        $user->name = $isBagianSeragam ? 'Bagian Seragam' : 'Pengguna Biasa';
        $user->email = $isBagianSeragam ? 'seragam@primainsani.sch.id' : 'user@primainsani.sch.id';

        $user->shouldReceive('hasRole')
            ->with(SeragamRoleSeeder::ROLE_BAGIAN_SERAGAM)
            ->andReturn($isBagianSeragam);

        $user->shouldReceive('hasAnyRole')
            ->with([SeragamRoleSeeder::ROLE_BAGIAN_SERAGAM])
            ->andReturn($isBagianSeragam);

        $user->shouldReceive('checkPermissionTo')
            ->andReturn(false);

        return $user;
    }
}
