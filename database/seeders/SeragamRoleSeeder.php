<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SeragamRoleSeeder extends Seeder
{
    public const ROLE_BAGIAN_SERAGAM = 'bagian seragam';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::query()->firstOrCreate([
            'name' => self::ROLE_BAGIAN_SERAGAM,
            'guard_name' => 'web',
        ]);
    }
}
