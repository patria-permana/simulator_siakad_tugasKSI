<?php

namespace App\Policies;

use App\Models\TagihanMahasiswa;
use App\Models\User;

class TagihanMahasiswaPolicy
{
    public function manage(User $user, ?TagihanMahasiswa $tagihan = null): bool
    {
        if ($user->hasAnyRole(['super_admin', 'admin_akademik'])) {
            return true;
        }

        if ($user->hasRole('admin_prodi')) {
            if ($tagihan) {
                return $user->canAccessProdi($tagihan->mahasiswa?->id_prodi);
            }

            return true;
        }

        return false;
    }

    public function view(User $user, TagihanMahasiswa $tagihan): bool
    {
        if ($user->mahasiswa && $user->mahasiswa->nim === $tagihan->nim) {
            return true;
        }

        if ($user->anak()->whereKey($tagihan->nim)->exists()) {
            return true;
        }

        if ($user->hasAnyRole(['super_admin', 'admin_akademik', 'pimpinan'])) {
            return true;
        }

        return $user->canAccessProdi($tagihan->mahasiswa?->id_prodi);
    }
}
