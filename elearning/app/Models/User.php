<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Table('users')]
#[Fillable([
    'siakad_user_id',
    'username',
    'email',
    'nama',
    'roles',
    'nim',
    'nidn',
    'prodi_nama',
    'status_akun',
    'last_synced_at',
])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $rememberTokenName = '';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'roles' => 'array',
            'siakad_user_id' => 'integer',
            'last_synced_at' => 'datetime',
        ];
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class, 'user_id');
    }

    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class, 'user_id');
    }

    public function isMahasiswa(): bool
    {
        return $this->nim !== null;
    }

    public function isDosen(): bool
    {
        return $this->nidn !== null;
    }

    /**
     * @return array<int, string>
     */
    public function roleNames(): array
    {
        return array_values($this->roles ?? []);
    }

    public function hasRole(string $role): bool
    {
        return in_array($role, $this->roleNames(), true);
    }

    /**
     * @param  array<int, string>  $roles
     */
    public function hasAnyRole(array $roles): bool
    {
        return count(array_intersect($roles, $this->roleNames())) > 0;
    }

    public function namaTampilan(): string
    {
        return $this->nama !== '' ? $this->nama : $this->username;
    }

    public function labelPeran(): string
    {
        $peran = array_map(
            fn (string $role): string => match ($role) {
                'super_admin' => 'Super Admin',
                'admin_akademik' => 'Admin Akademik',
                'admin_prodi' => 'Admin Prodi',
                'kaprodi' => 'Kaprodi',
                'ketua_jurusan' => 'Ketua Jurusan',
                'dosen' => 'Dosen',
                'mahasiswa' => 'Mahasiswa',
                'pimpinan' => 'Pimpinan',
                'orang_tua' => 'Orang Tua',
                default => $role,
            },
            $this->roleNames(),
        );

        return $peran === [] ? 'Pengguna' : implode(', ', $peran);
    }
}
