<?php

namespace App\Policies;

use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use App\Models\User;

class PengumpulanTugasPolicy
{
    public function create(User $user, Tugas $tugas): bool
    {
        $mahasiswa = $user->mahasiswa;

        return $mahasiswa !== null && ($tugas->jadwal?->terdaftarUntuk($mahasiswa) ?? false);
    }

    public function nilai(User $user, PengumpulanTugas $pengumpulan): bool
    {
        return $pengumpulan->tugas?->jadwal?->isDiampuOleh($user) ?? false;
    }
}
