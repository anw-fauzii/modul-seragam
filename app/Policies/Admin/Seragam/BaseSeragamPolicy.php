<?php

namespace App\Policies\Admin\Seragam;

use App\Models\User;
use Database\Seeders\SeragamRoleSeeder;
use Illuminate\Database\Eloquent\Model;

abstract class BaseSeragamPolicy
{
    public const ROLE_SUPER_ADMIN = 'super admin';

    public const ROLE_BAGIAN_SERAGAM = SeragamRoleSeeder::ROLE_BAGIAN_SERAGAM;

    /** @var array<int, string> */
    public const ALLOWED_ROLES = [
        self::ROLE_SUPER_ADMIN,
        self::ROLE_BAGIAN_SERAGAM,
    ];

    public function viewAny(User $user): bool
    {
        return $this->canManageSeragam($user);
    }

    public function view(User $user, Model $model): bool
    {
        return $this->canManageSeragam($user);
    }

    public function create(User $user): bool
    {
        return $this->canManageSeragam($user);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->canManageSeragam($user);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->canManageSeragam($user);
    }

    protected function canManageSeragam(User $user): bool
    {
        return $user->hasAnyRole(self::ALLOWED_ROLES);
    }
}
