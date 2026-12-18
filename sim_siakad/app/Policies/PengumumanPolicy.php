<?php

namespace App\Policies;

use App\Models\Pengumuman;
use App\Models\User;

class PengumumanPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function manage(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin_akademik']);
    }

    public function update(User $user, Pengumuman $pengumuman): bool
    {
        return $this->manage($user);
    }

    public function delete(User $user, Pengumuman $pengumuman): bool
    {
        return $this->manage($user);
    }
}
