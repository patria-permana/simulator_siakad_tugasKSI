<?php

namespace App\Models;

use App\Enums\JenjangProdi;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('program_studi')]
#[Fillable(['kode_prodi', 'nama_prodi', 'jenjang', 'nidn_kaprodi'])]
#[WithoutTimestamps]
class ProgramStudi extends Model
{
    protected $primaryKey = 'id_prodi';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenjang' => JenjangProdi::class,
        ];
    }

    public function kaprodi(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'nidn_kaprodi', 'nidn');
    }

    public function dosen(): HasMany
    {
        return $this->hasMany(Dosen::class, 'id_prodi', 'id_prodi');
    }

    public function mahasiswa(): HasMany
    {
        return $this->hasMany(Mahasiswa::class, 'id_prodi', 'id_prodi');
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class, 'id_prodi', 'id_prodi');
    }

    public function mataKuliah(): HasMany
    {
        return $this->hasMany(MataKuliah::class, 'id_prodi', 'id_prodi');
    }

    public function cpl(): HasMany
    {
        return $this->hasMany(CplProdi::class, 'id_prodi', 'id_prodi');
    }

    public function userRoles(): HasMany
    {
        return $this->hasMany(UserRole::class, 'id_prodi', 'id_prodi');
    }
}
