<?php

namespace App\Policies;

use App\Models\Jadwal;
use App\Models\User;

class JadwalPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin_akademik', 'admin_prodi']);
    }

    public function update(User $user, Jadwal $jadwal): bool
    {
        if ($user->hasAnyRole(['super_admin', 'admin_akademik'])) {
            return true;
        }

        return $user->hasRole('admin_prodi')
            && $user->canAccessProdi($jadwal->mataKuliah?->id_prodi);
    }

    public function delete(User $user, Jadwal $jadwal): bool
    {
        return $this->update($user, $jadwal);
    }
}
