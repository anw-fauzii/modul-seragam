<?php

namespace Tests\Feature;

use Database\Seeders\SeragamRoleSeeder;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Processors\MySqlProcessor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SeragamMigrationAndRoleTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_seragam_migrations_are_ordered_after_shared_tables_and_respect_foreign_key_dependencies(): void
    {
        $migrationFiles = array_map(
            static fn (string $path): string => basename($path),
            glob(database_path('migrations/*.php')) ?: []
        );
        sort($migrationFiles);

        $seragamMigrations = array_values(array_filter(
            $migrationFiles,
            static fn (string $file): bool => str_contains($file, '_create_seragam_')
        ));

        $this->assertCount(9, $seragamMigrations);

        $expectedOrder = [
            'create_seragam_supplier_table.php',
            'create_seragam_kategori_table.php',
            'create_seragam_barang_table.php',
            'create_seragam_barang_ukuran_table.php',
            'create_seragam_stok_barang_table.php',
            'create_seragam_pesanan_table.php',
            'create_seragam_pesanan_detail_table.php',
            'create_seragam_retur_table.php',
            'create_seragam_retur_detail_table.php',
        ];

        foreach ($expectedOrder as $index => $suffix) {
            $this->assertStringEndsWith($suffix, $seragamMigrations[$index]);
        }

        $usersIndex = array_search('0001_01_01_000000_create_users_table.php', $migrationFiles, true);
        $permissionIndex = array_search('2026_11_26_000000_create_permission_tables.php', $migrationFiles, true);
        $firstSeragamIndex = array_search($seragamMigrations[0], $migrationFiles, true);

        $this->assertIsInt($usersIndex);
        $this->assertIsInt($permissionIndex);
        $this->assertIsInt($firstSeragamIndex);
        $this->assertGreaterThan($usersIndex, $firstSeragamIndex);
        $this->assertGreaterThan($permissionIndex, $firstSeragamIndex);
    }

    public function test_seragam_migrations_compile_exact_mysql_ddl_and_rollback(): void
    {
        $connection = new class(static fn (): null => null, 'pion_sso', '', ['driver' => 'mysql', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '']) extends MySqlConnection
        {
            public function isMaria(): bool
            {
                return false;
            }

            public function getServerVersion(): string
            {
                return '8.0.0';
            }
        };
        $connection->useDefaultSchemaGrammar();

        $originalSchema = Schema::getFacadeRoot();
        Schema::swap($connection->getSchemaBuilder());

        try {
            $migrationFiles = glob(database_path('migrations/*_create_seragam_*_table.php')) ?: [];
            sort($migrationFiles);

            $compiled = [];
            foreach ($migrationFiles as $file) {
                $migration = require $file;

                $upQueries = $connection->pretend(static function () use ($migration): void {
                    $migration->up();
                });
                $downQueries = $connection->pretend(static function () use ($migration): void {
                    $migration->down();
                });

                $compiled[basename($file)] = [
                    'up' => array_column($upQueries, 'query'),
                    'down' => array_column($downQueries, 'query'),
                ];
            }
        } finally {
            Schema::swap($originalSchema);
        }

        $queriesBySuffix = [];
        foreach ($compiled as $filename => $sql) {
            $suffix = preg_replace('/^\d{4}_\d{2}_\d{2}_\d{6}_/', '', $filename);
            $queriesBySuffix[$suffix] = $sql;
        }

        $this->assertSame(
            [
                "create table `seragam_supplier` (`id` varchar(255) not null, `nama_supplier` varchar(255) not null, `penanggung_jawab` varchar(255) null, `telepon` varchar(255) null, `alamat` varchar(255) not null, `created_at` timestamp null, `updated_at` timestamp null, primary key (`id`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci'",
            ],
            $queriesBySuffix['create_seragam_supplier_table.php']['up']
        );
        $this->assertSame(['drop table if exists `seragam_supplier`'], $queriesBySuffix['create_seragam_supplier_table.php']['down']);

        $this->assertSame(
            [
                "create table `seragam_kategori` (`id` varchar(255) not null, `nama_kategori` varchar(255) not null, `created_at` timestamp null, `updated_at` timestamp null, primary key (`id`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci'",
            ],
            $queriesBySuffix['create_seragam_kategori_table.php']['up']
        );
        $this->assertSame(['drop table if exists `seragam_kategori`'], $queriesBySuffix['create_seragam_kategori_table.php']['down']);

        $this->assertSame(
            [
                "create table `seragam_barang` (`id` varchar(255) not null, `kategori_id` varchar(255) not null, `supplier_id` varchar(255) not null, `nama_barang` varchar(255) not null, `unit` enum('PG', 'TK', 'SD') not null, `foto` text null, `created_at` timestamp null, `updated_at` timestamp null, primary key (`id`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci'",
                'alter table `seragam_barang` add constraint `seragam_barang_kategori_id_foreign` foreign key (`kategori_id`) references `seragam_kategori` (`id`)',
                'alter table `seragam_barang` add constraint `seragam_barang_supplier_id_foreign` foreign key (`supplier_id`) references `seragam_supplier` (`id`)',
            ],
            $queriesBySuffix['create_seragam_barang_table.php']['up']
        );
        $this->assertSame(['drop table if exists `seragam_barang`'], $queriesBySuffix['create_seragam_barang_table.php']['down']);

        $this->assertSame(
            [
                "create table `seragam_barang_ukuran` (`id` varchar(255) not null, `barang_id` varchar(255) not null, `ukuran` varchar(255) not null, `harga_dasar` int not null, `harga_jual` int not null, `stok` int null, `diskon` int null, `created_at` timestamp null, `updated_at` timestamp null, primary key (`id`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci'",
                'alter table `seragam_barang_ukuran` add constraint `seragam_barang_ukuran_barang_id_foreign` foreign key (`barang_id`) references `seragam_barang` (`id`) on delete cascade on update cascade',
            ],
            $queriesBySuffix['create_seragam_barang_ukuran_table.php']['up']
        );
        $this->assertSame(['drop table if exists `seragam_barang_ukuran`'], $queriesBySuffix['create_seragam_barang_ukuran_table.php']['down']);

        $this->assertSame(
            [
                "create table `seragam_stok_barang` (`id` bigint unsigned not null auto_increment primary key, `barang_ukuran_id` varchar(255) not null, `stok` int not null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci'",
                'alter table `seragam_stok_barang` add constraint `seragam_stok_barang_barang_ukuran_id_foreign` foreign key (`barang_ukuran_id`) references `seragam_barang_ukuran` (`id`)',
            ],
            $queriesBySuffix['create_seragam_stok_barang_table.php']['up']
        );
        $this->assertSame(['drop table if exists `seragam_stok_barang`'], $queriesBySuffix['create_seragam_stok_barang_table.php']['down']);

        $this->assertSame(
            [
                "create table `seragam_pesanan` (`id` varchar(255) not null, `nama_siswa` varchar(255) not null, `nama_pemesan` varchar(255) not null, `kelas` varchar(255) not null, `total_harga` int not null, `user_id` bigint unsigned not null, `status` enum('Selesai', 'Pending', 'Gagal', 'Retur') not null, `created_at` timestamp null, `updated_at` timestamp null, primary key (`id`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci'",
                'alter table `seragam_pesanan` add constraint `seragam_pesanan_user_id_foreign` foreign key (`user_id`) references `users` (`id`)',
            ],
            $queriesBySuffix['create_seragam_pesanan_table.php']['up']
        );
        $this->assertSame(['drop table if exists `seragam_pesanan`'], $queriesBySuffix['create_seragam_pesanan_table.php']['down']);

        $this->assertSame(
            [
                "create table `seragam_pesanan_detail` (`id` bigint unsigned not null auto_increment primary key, `pesanan_id` varchar(255) not null, `barang_ukuran_id` varchar(255) not null, `kuantitas` int not null, `harga` int not null, `diskon` int not null, `subtotal` int not null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci'",
                'alter table `seragam_pesanan_detail` add constraint `seragam_pesanan_detail_pesanan_id_foreign` foreign key (`pesanan_id`) references `seragam_pesanan` (`id`)',
                'alter table `seragam_pesanan_detail` add constraint `seragam_pesanan_detail_barang_ukuran_id_foreign` foreign key (`barang_ukuran_id`) references `seragam_barang_ukuran` (`id`)',
            ],
            $queriesBySuffix['create_seragam_pesanan_detail_table.php']['up']
        );
        $this->assertSame(['drop table if exists `seragam_pesanan_detail`'], $queriesBySuffix['create_seragam_pesanan_detail_table.php']['down']);

        $this->assertSame(
            [
                "create table `seragam_retur` (`id` varchar(255) not null, `pesanan_id` varchar(255) not null, `created_at` timestamp null, `updated_at` timestamp null, primary key (`id`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci'",
                'alter table `seragam_retur` add constraint `seragam_retur_pesanan_id_foreign` foreign key (`pesanan_id`) references `seragam_pesanan` (`id`)',
            ],
            $queriesBySuffix['create_seragam_retur_table.php']['up']
        );
        $this->assertSame(['drop table if exists `seragam_retur`'], $queriesBySuffix['create_seragam_retur_table.php']['down']);

        $this->assertSame(
            [
                "create table `seragam_retur_detail` (`id` bigint unsigned not null auto_increment primary key, `retur_id` varchar(255) not null, `pesanan_detail_id` bigint unsigned not null, `kuantitas` int not null, `barang_ukuran_id` varchar(255) null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci'",
                'alter table `seragam_retur_detail` add constraint `seragam_retur_detail_pesanan_detail_id_foreign` foreign key (`pesanan_detail_id`) references `seragam_pesanan_detail` (`id`)',
                'alter table `seragam_retur_detail` add constraint `seragam_retur_detail_retur_id_foreign` foreign key (`retur_id`) references `seragam_retur` (`id`)',
                'alter table `seragam_retur_detail` add constraint `seragam_retur_detail_barang_ukuran_id_foreign` foreign key (`barang_ukuran_id`) references `seragam_barang_ukuran` (`id`)',
            ],
            $queriesBySuffix['create_seragam_retur_detail_table.php']['up']
        );
        $this->assertSame(['drop table if exists `seragam_retur_detail`'], $queriesBySuffix['create_seragam_retur_detail_table.php']['down']);

        $alterPesananFile = database_path('migrations/2026_12_14_125500_add_siswa_nis_to_seragam_pesanan_table.php');
        $this->assertFileExists($alterPesananFile);
        $alterMigration = require $alterPesananFile;
        $originalSchema2 = Schema::getFacadeRoot();
        Schema::swap($connection->getSchemaBuilder());
        try {
            $alterUp = array_column($connection->pretend(static fn () => $alterMigration->up()), 'query');
            $alterDown = array_column($connection->pretend(static fn () => $alterMigration->down()), 'query');
        } finally {
            Schema::swap($originalSchema2);
        }

        $this->assertSame([
            'alter table `seragam_pesanan` add `siswa_nis` varchar(255) null after `id`',
            'alter table `seragam_pesanan` modify `nama_siswa` varchar(255) null',
            'alter table `seragam_pesanan` modify `kelas` varchar(255) null',
            'alter table `seragam_pesanan` add index `seragam_pesanan_siswa_nis_index`(`siswa_nis`)',
        ], $alterUp);

        $this->assertSame([
            'alter table `seragam_pesanan` drop index `seragam_pesanan_siswa_nis_index`',
            'alter table `seragam_pesanan` drop `siswa_nis`',
            'alter table `seragam_pesanan` modify `nama_siswa` varchar(255) not null',
            'alter table `seragam_pesanan` modify `kelas` varchar(255) not null',
        ], $alterDown);

        $opnameMigrationFile = database_path('migrations/2026_12_15_093500_add_opname_and_audit_columns_to_seragam_stok_tables.php');
        $this->assertFileExists($opnameMigrationFile);
        $opnameMigration = require $opnameMigrationFile;
        $originalSchema3 = Schema::getFacadeRoot();
        Schema::swap($connection->getSchemaBuilder());
        try {
            $opnameUp = array_column($connection->pretend(static fn () => $opnameMigration->up()), 'query');
            $opnameDown = array_column($connection->pretend(static fn () => $opnameMigration->down()), 'query');
        } finally {
            Schema::swap($originalSchema3);
        }

        $joinedOpnameUp = implode("\n", $opnameUp);
        $this->assertStringContainsString('create table `seragam_stock_opname`', $joinedOpnameUp);
        $this->assertStringContainsString('create table `seragam_stock_opname_detail`', $joinedOpnameUp);
        $this->assertStringContainsString('alter table `seragam_stok_barang` add `jenis` varchar(30)', $joinedOpnameUp);
        $this->assertStringContainsString('add constraint `seragam_stok_barang_opname_id_foreign`', $joinedOpnameUp);

        $joinedOpnameDown = implode("\n", $opnameDown);
        $this->assertStringContainsString('drop table if exists `seragam_stock_opname_detail`', $joinedOpnameDown);
        $this->assertStringContainsString('drop table if exists `seragam_stock_opname`', $joinedOpnameDown);
    }

    public function test_seragam_role_seeder_targets_shared_roles_table_and_is_idempotent(): void
    {
        $this->assertSame('bagian seragam', SeragamRoleSeeder::ROLE_BAGIAN_SERAGAM);
        $this->assertSame('roles', (new Role)->getTable());

        $cacheKey = config('permission.cache.key');
        Cache::put($cacheKey, ['stale' => true]);
        $this->assertTrue(Cache::has($cacheKey));

        $recordedQueries = [];
        $selectCalls = 0;

        $mockConnection = new class($recordedQueries, $selectCalls) extends MySqlConnection
        {
            /** @var array<int, array{type: string, query: string, bindings: array<int|string, mixed>}> */
            private array $recorded;

            private int $selectCount;

            /**
             * @param  array<int, array{type: string, query: string, bindings: array<int|string, mixed>}>  $recorded
             */
            public function __construct(array &$recorded, int &$selectCount)
            {
                parent::__construct(static fn (): null => null, 'pion_sso', '', [
                    'driver' => 'mysql',
                    'charset' => 'utf8mb4',
                    'collation' => 'utf8mb4_unicode_ci',
                    'prefix' => '',
                ]);
                $this->useDefaultQueryGrammar();
                $this->useDefaultPostProcessor();
                $this->recorded = &$recorded;
                $this->selectCount = &$selectCount;
            }

            /**
             * @param  array<int|string, mixed>  $bindings
             * @param  array<string, mixed>  $fetchUsing
             * @return array<int, object>
             */
            public function select($query, $bindings = [], $useReadPdo = true, array $fetchUsing = []): array
            {
                if (str_contains($query, 'information_schema.columns')) {
                    return [];
                }

                $this->selectCount++;
                $this->recorded[] = ['type' => 'select', 'query' => $query, 'bindings' => $bindings];

                if ($this->selectCount === 1) {
                    return [];
                }

                return [
                    (object) [
                        'id' => 10,
                        'name' => 'bagian seragam',
                        'guard_name' => 'web',
                    ],
                ];
            }

            /**
             * @param  array<int|string, mixed>  $bindings
             */
            public function insert($query, $bindings = [], $sequence = null): bool
            {
                $this->recorded[] = ['type' => 'insert', 'query' => $query, 'bindings' => $bindings];

                return true;
            }

            public function getPostProcessor(): MySqlProcessor
            {
                $connection = $this;

                return new class($connection) extends MySqlProcessor
                {
                    public function __construct(private MySqlConnection $conn) {}

                    /**
                     * @param  array<int|string, mixed>  $values
                     */
                    public function processInsertGetId(Builder $query, $sql, $values, $sequence = null): int
                    {
                        $this->conn->insert($sql, $values, $sequence);

                        return 10;
                    }
                };
            }
        };

        $defaultConnection = DB::getDefaultConnection();
        $originalResolver = Role::getConnectionResolver();

        $resolver = Mockery::mock(ConnectionResolverInterface::class);
        $resolver->shouldReceive('connection')->andReturn($mockConnection);
        $resolver->shouldReceive('getDefaultConnection')->andReturn($defaultConnection);
        Role::setConnectionResolver($resolver);

        try {
            $seeder = new SeragamRoleSeeder;
            $seeder->run();
            $seeder->run();
        } finally {
            Role::setConnectionResolver($originalResolver);
        }

        $inserts = array_values(array_filter(
            $recordedQueries,
            static fn (array $item): bool => $item['type'] === 'insert'
        ));
        $selects = array_values(array_filter(
            $recordedQueries,
            static fn (array $item): bool => $item['type'] === 'select'
        ));

        $this->assertFalse(Cache::has($cacheKey));
        $this->assertCount(2, $selects);
        $this->assertStringContainsString('from `roles`', $selects[0]['query']);
        $this->assertSame(['bagian seragam', 'web'], $selects[0]['bindings']);

        $this->assertCount(1, $inserts);
        $this->assertStringContainsString('insert into `roles`', $inserts[0]['query']);
        $this->assertContains('bagian seragam', $inserts[0]['bindings']);
        $this->assertContains('web', $inserts[0]['bindings']);
    }
}
