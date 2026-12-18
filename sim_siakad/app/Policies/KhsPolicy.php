<?php

namespace App\Policies;

use App\Models\Khs;
use App\Models\User;

class KhsPolicy
{
    public function view(User $user, Khs $khs): bool
    {
        if ($user->mahasiswa && $user->mahasiswa->nim === $khs->nim) {
            return true;
        }

        if ($user->anak()->whereKey($khs->nim)->exists()) {
            return true;
        }

        if ($user->hasAnyRole(['super_admin', 'admin_akademik', 'pimpinan'])) {
            return true;
        }

        return $user->canAccessProdi($khs->mahasiswa?->id_prodi);
    }
}
