<?php

namespace App\Models;

use App\Enums\StatusMahasiswa;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('mahasiswa')]
#[Fillable(['nim', 'id_user', 'id_prodi', 'kode_kls', 'nama', 'angkatan', 'status_mhs'])]
#[WithoutTimestamps]
class Mahasiswa extends Model
{
    protected $primaryKey = 'nim';

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'angkatan' => 'integer',
            'status_mhs' => StatusMahasiswa::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(ProgramStudi::class, 'id_prodi', 'id_prodi');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kode_kls', 'kode_kls');
    }

    public function krs(): HasMany
    {
        return $this->hasMany(Krs::class, 'nim', 'nim');
    }

    public function khs(): HasMany
    {
        return $this->hasMany(Khs::class, 'nim', 'nim');
    }

    public function presensi(): HasMany
    {
        return $this->hasMany(Presensi::class, 'nim', 'nim');
    }

    public function pengumpulanTugas(): HasMany
    {
        return $this->hasMany(PengumpulanTugas::class, 'nim', 'nim');
    }

    public function hasilUjianCbt(): HasMany
    {
        return $this->hasMany(HasilUjianCbt::class, 'nim', 'nim');
    }

    public function tagihan(): HasMany
    {
        return $this->hasMany(TagihanMahasiswa::class, 'nim', 'nim');
    }

    public function orangTua(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'orang_tua_mahasiswa', 'nim', 'id_user');
    }
}
