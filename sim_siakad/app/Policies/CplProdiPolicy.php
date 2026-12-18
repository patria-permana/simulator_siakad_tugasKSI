<?php

namespace App\Policies;

use App\Models\CplProdi;
use App\Models\User;

class CplProdiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin_akademik', 'admin_prodi', 'kaprodi', 'ketua_jurusan', 'pimpinan']);
    }

    public function create(User $user, ?int $idProdi = null): bool
    {
        if ($user->hasAnyRole(['super_admin', 'admin_akademik'])) {
            return true;
        }

        return $user->hasAnyRole(['kaprodi', 'admin_prodi'])
            && ($idProdi === null || $user->canAccessProdi($idProdi));
    }

    public function update(User $user, CplProdi $cpl): bool
    {
        if ($user->hasAnyRole(['super_admin', 'admin_akademik'])) {
            return true;
        }

        return $user->hasAnyRole(['kaprodi', 'admin_prodi']) && $user->canAccessProdi($cpl->id_prodi);
    }

    public function delete(User $user, CplProdi $cpl): bool
    {
        return $this->update($user, $cpl);
    }
}
