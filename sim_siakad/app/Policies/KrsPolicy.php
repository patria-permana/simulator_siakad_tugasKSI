<?php

namespace App\Policies;

use App\Enums\StatusAccKrs;
use App\Models\Krs;
use App\Models\User;

class KrsPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Krs $krs): bool
    {
        if ($user->mahasiswa && $user->mahasiswa->nim === $krs->nim) {
            return true;
        }

        if ($user->dosen && $krs->nidn_pa && $user->dosen->nidn === $krs->nidn_pa) {
            return true;
        }

        if ($user->hasAnyRole(['super_admin', 'admin_akademik', 'pimpinan'])) {
            return true;
        }

        return $user->canAccessProdi($krs->mahasiswa?->id_prodi);
    }

    public function create(User $user): bool
    {
        return $user->mahasiswa !== null;
    }

    public function tambahDetail(User $user, Krs $krs): bool
    {
        return $this->pemilik($user, $krs) && $krs->status_acc === StatusAccKrs::Draft;
    }

    public function ajukan(User $user, Krs $krs): bool
    {
        return $this->pemilik($user, $krs) && $krs->status_acc === StatusAccKrs::Draft;
    }

    public function revisi(User $user, Krs $krs): bool
    {
        return $this->pemilik($user, $krs) && $krs->status_acc === StatusAccKrs::Ditolak;
    }

    public function setujui(User $user, Krs $krs): bool
    {
        if ($user->hasAnyRole(['super_admin', 'admin_akademik'])) {
            return true;
        }

        if ($user->dosen && $krs->nidn_pa && $user->dosen->nidn === $krs->nidn_pa) {
            return true;
        }

        return $user->hasAnyRole(['admin_prodi', 'kaprodi']) && $user->canAccessProdi($krs->mahasiswa?->id_prodi);
    }

    public function tolak(User $user, Krs $krs): bool
    {
        return $this->setujui($user, $krs);
    }

    private function pemilik(User $user, Krs $krs): bool
    {
        return $user->mahasiswa !== null && $user->mahasiswa->nim === $krs->nim;
    }
}
