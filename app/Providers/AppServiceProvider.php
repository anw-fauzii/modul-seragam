<?php

namespace App\Providers;

use App\Models\Admin\Seragam\Barang;
use App\Models\Admin\Seragam\BarangUkuran;
use App\Models\Admin\Seragam\Kategori;
use App\Models\Admin\Seragam\Pesanan;
use App\Models\Admin\Seragam\Retur;
use App\Models\Admin\Seragam\StockOpname;
use App\Models\Admin\Seragam\StokBarang;
use App\Models\Admin\Seragam\Supplier;
use App\Policies\Admin\Seragam\BarangPolicy;
use App\Policies\Admin\Seragam\BarangUkuranPolicy;
use App\Policies\Admin\Seragam\KategoriPolicy;
use App\Policies\Admin\Seragam\PesananPolicy;
use App\Policies\Admin\Seragam\ReturPolicy;
use App\Policies\Admin\Seragam\StockOpnamePolicy;
use App\Policies\Admin\Seragam\StokBarangPolicy;
use App\Policies\Admin\Seragam\SupplierPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** @var array<class-string<Model>, class-string> */
    private const SERAGAM_POLICIES = [
        Kategori::class => KategoriPolicy::class,
        Supplier::class => SupplierPolicy::class,
        Barang::class => BarangPolicy::class,
        BarangUkuran::class => BarangUkuranPolicy::class,
        StokBarang::class => StokBarangPolicy::class,
        StockOpname::class => StockOpnamePolicy::class,
        Pesanan::class => PesananPolicy::class,
        Retur::class => ReturPolicy::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! app()->isProduction());
        Paginator::defaultView('vendor.pagination.seragam-orange');

        foreach (self::SERAGAM_POLICIES as $model => $policy) {
            Gate::policy($model, $policy);
        }
    }
}
