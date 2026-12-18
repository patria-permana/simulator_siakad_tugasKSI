<?php

namespace App\Policies;

use App\Models\Jadwal;
use App\Models\UjianCbt;
use App\Models\User;

class UjianCbtPolicy
{
    public function create(User $user, Jadwal $jadwal): bool
    {
        return $jadwal->isDiampuOleh($user);
    }

    public function update(User $user, UjianCbt $ujian): bool
    {
        return $ujian->jadwal?->isDiampuOleh($user) ?? false;
    }

    public function delete(User $user, UjianCbt $ujian): bool
    {
        return $this->update($user, $ujian);
    }

    public function view(User $user, UjianCbt $ujian): bool
    {
        if ($ujian->jadwal?->isDiampuOleh($user)) {
            return true;
        }

        if ($user->hasAnyRole(['super_admin', 'admin_akademik', 'pimpinan'])) {
            return true;
        }

        $mahasiswa = $user->mahasiswa;

        return $mahasiswa !== null && ($ujian->jadwal?->terdaftarUntuk($mahasiswa) ?? false);
    }
}
