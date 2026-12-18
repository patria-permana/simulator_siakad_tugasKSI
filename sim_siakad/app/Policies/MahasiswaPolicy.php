<?php

namespace App\Policies;

use App\Models\Mahasiswa;
use App\Models\User;

class MahasiswaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin_akademik', 'admin_prodi', 'kaprodi', 'ketua_jurusan', 'dosen', 'pimpinan']);
    }

    public function view(User $user, Mahasiswa $mahasiswa): bool
    {
        if ($user->hasAnyRole(['super_admin', 'admin_akademik', 'pimpinan', 'dosen'])) {
            return true;
        }

        if ($user->mahasiswa && $user->mahasiswa->nim === $mahasiswa->nim) {
            return true;
        }

        if ($user->anak()->whereKey($mahasiswa->nim)->exists()) {
            return true;
        }

        return $user->canAccessProdi($mahasiswa->id_prodi);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin_akademik', 'admin_prodi']);
    }

    public function update(User $user, Mahasiswa $mahasiswa): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin_akademik'])
            || ($user->hasRole('admin_prodi') && $user->canAccessProdi($mahasiswa->id_prodi));
    }

    public function delete(User $user, Mahasiswa $mahasiswa): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin_akademik']);
    }

    public function ubahStatus(User $user, Mahasiswa $mahasiswa): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin_akademik']);
    }
}
