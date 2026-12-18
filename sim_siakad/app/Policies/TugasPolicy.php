<?php

namespace App\Policies;

use App\Models\Jadwal;
use App\Models\Tugas;
use App\Models\User;

class TugasPolicy
{
    public function create(User $user, Jadwal $jadwal): bool
    {
        return $jadwal->isDiampuOleh($user);
    }

    public function update(User $user, Tugas $tugas): bool
    {
        return $tugas->jadwal?->isDiampuOleh($user) ?? false;
    }

    public function delete(User $user, Tugas $tugas): bool
    {
        return $this->update($user, $tugas);
    }

    public function view(User $user, Tugas $tugas): bool
    {
        if ($tugas->jadwal?->isDiampuOleh($user)) {
            return true;
        }

        if ($user->hasAnyRole(['super_admin', 'admin_akademik', 'pimpinan'])) {
            return true;
        }

        $mahasiswa = $user->mahasiswa;

        return $mahasiswa !== null && ($tugas->jadwal?->terdaftarUntuk($mahasiswa) ?? false);
    }
}
