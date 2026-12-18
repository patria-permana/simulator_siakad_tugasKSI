<?php

namespace App\Policies;

use App\Models\Dosen;
use App\Models\User;

class DosenPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin_akademik', 'admin_prodi', 'kaprodi', 'ketua_jurusan', 'pimpinan', 'mahasiswa']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin_akademik']);
    }

    public function update(User $user, Dosen $dosen): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin_akademik'])
            || ($user->hasRole('admin_prodi') && $user->canAccessProdi($dosen->id_prodi));
    }

    public function delete(User $user, Dosen $dosen): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin_akademik']);
    }
}
