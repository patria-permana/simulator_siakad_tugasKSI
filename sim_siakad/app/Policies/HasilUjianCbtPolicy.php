<?php

namespace App\Policies;

use App\Models\HasilUjianCbt;
use App\Models\User;

class HasilUjianCbtPolicy
{
    public function view(User $user, HasilUjianCbt $hasil): bool
    {
        if ($user->mahasiswa && $user->mahasiswa->nim === $hasil->nim) {
            return true;
        }

        if ($hasil->ujian?->jadwal?->isDiampuOleh($user)) {
            return true;
        }

        return $user->hasAnyRole(['super_admin', 'admin_akademik', 'pimpinan']);
    }

    public function kerjakan(User $user, HasilUjianCbt $hasil): bool
    {
        return $user->mahasiswa !== null && $user->mahasiswa->nim === $hasil->nim;
    }

    public function nilai(User $user, HasilUjianCbt $hasil): bool
    {
        return $hasil->ujian?->jadwal?->isDiampuOleh($user) ?? false;
    }
}
