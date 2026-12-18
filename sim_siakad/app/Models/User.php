<?php

namespace App\Models;

use App\Enums\StatusAkun;
use App\Models\Concerns\HasRoles;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Table('users')]
#[Fillable(['email', 'username', 'password_hash', 'status_akun', 'last_otp_verified_at', 'last_login_at'])]
#[Hidden(['password_hash'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected $primaryKey = 'id_user';

    protected $authPasswordName = 'password_hash';

    protected $rememberTokenName = '';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password_hash' => 'hashed',
            'status_akun' => StatusAkun::class,
            'last_otp_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function mahasiswa(): HasOne
    {
        return $this->hasOne(Mahasiswa::class, 'id_user', 'id_user');
    }

    public function dosen(): HasOne
    {
        return $this->hasOne(Dosen::class, 'id_user', 'id_user');
    }

    public function otpVerifications(): HasMany
    {
        return $this->hasMany(OtpVerification::class, 'id_user', 'id_user');
    }

    public function userSessions(): HasMany
    {
        return $this->hasMany(UserSession::class, 'id_user', 'id_user');
    }

    public function passwordResets(): HasMany
    {
        return $this->hasMany(PasswordReset::class, 'id_user', 'id_user');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'id_user', 'id_user');
    }

    public function anak(): BelongsToMany
    {
        return $this->belongsToMany(Mahasiswa::class, 'orang_tua_mahasiswa', 'id_user', 'nim')
            ->withPivot('id_relasi');
    }

    public function pengumumanDibuat(): HasMany
    {
        return $this->hasMany(Pengumuman::class, 'id_user_pembuat', 'id_user');
    }

    public function isMahasiswa(): bool
    {
        return $this->mahasiswa()->exists();
    }

    public function isPegawai(): bool
    {
        return ! $this->isMahasiswa();
    }

    public function isAktif(): bool
    {
        return $this->status_akun === StatusAkun::Aktif;
    }

    public function namaTampilan(): string
    {
        if ($this->relationLoaded('mahasiswa') && $this->mahasiswa) {
            return $this->mahasiswa->nama;
        }

        if ($this->relationLoaded('dosen') && $this->dosen) {
            return $this->dosen->nama_lengkap;
        }

        return $this->username;
    }
}
