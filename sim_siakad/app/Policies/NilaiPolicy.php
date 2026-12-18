<?php

namespace App\Policies;

use App\Models\Jadwal;
use App\Models\KrsDetail;
use App\Models\Nilai;
use App\Models\User;

class NilaiPolicy
{
    public function input(User $user, KrsDetail $detail): bool
    {
        $detail->loadMissing('jadwal');

        return $detail->jadwal !== null && $detail->jadwal->isDiampuOleh($user);
    }

    public function inputJadwal(User $user, Jadwal $jadwal): bool
    {
        return $jadwal->isDiampuOleh($user);
    }

    public function kelola(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin_akademik']);
    }

    public function release(User $user, Nilai $nilai): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin_akademik']);
    }
}
