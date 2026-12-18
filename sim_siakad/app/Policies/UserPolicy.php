<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, User $target): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, User $target): bool
    {
        return $user->isSuperAdmin();
    }

    public function resetPassword(User $user, User $target): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin_akademik']);
    }

    public function impersonate(User $user, User $target): bool
    {
        return $user->isSuperAdmin()
            && $user->id_user !== $target->id_user
            && $target->isMahasiswa();
    }
}
