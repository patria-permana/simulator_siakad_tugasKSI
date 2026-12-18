<?php

namespace App\Policies;

use App\Models\Jadwal;
use App\Models\MateriSesi;
use App\Models\User;

class MateriSesiPolicy
{
    public function create(User $user, Jadwal $jadwal): bool
    {
        return $jadwal->isDiampuOleh($user);
    }

    public function update(User $user, MateriSesi $materi): bool
    {
        return $materi->jadwal?->isDiampuOleh($user) ?? false;
    }

    public function delete(User $user, MateriSesi $materi): bool
    {
        return $this->update($user, $materi);
    }

    public function view(User $user, MateriSesi $materi): bool
    {
        if ($materi->jadwal?->isDiampuOleh($user)) {
            return true;
        }

        if ($user->hasAnyRole(['super_admin', 'admin_akademik', 'pimpinan'])) {
            return true;
        }

        $mahasiswa = $user->mahasiswa;

        return $mahasiswa !== null && ($materi->jadwal?->terdaftarUntuk($mahasiswa) ?? false);
    }
}
