<?php

namespace App\Policies;

use App\Models\Jadwal;
use App\Models\User;

class PresensiPolicy
{
    public function kelola(User $user, Jadwal $jadwal): bool
    {
        return $jadwal->isDiampuOleh($user) || $user->hasAnyRole(['super_admin', 'admin_akademik']);
    }
}
