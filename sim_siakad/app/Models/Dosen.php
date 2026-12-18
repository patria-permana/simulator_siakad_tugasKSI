<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('dosen')]
#[Fillable(['nidn', 'id_user', 'id_prodi', 'nama', 'gelar_depan', 'gelar_belakang', 'email_kampus', 'no_hp'])]
#[WithoutTimestamps]
class Dosen extends Model
{
    protected $primaryKey = 'nidn';

    protected $keyType = 'string';

    public $incrementing = false;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(ProgramStudi::class, 'id_prodi', 'id_prodi');
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class, 'nidn', 'nidn');
    }

    public function krsPa(): HasMany
    {
        return $this->hasMany(Krs::class, 'nidn_pa', 'nidn');
    }

    protected function namaLengkap(): Attribute
    {
        return Attribute::get(function (): string {
            $depan = $this->gelar_depan ? $this->gelar_depan.' ' : '';
            $belakang = $this->gelar_belakang ? ', '.$this->gelar_belakang : '';

            return $depan.$this->nama.$belakang;
        });
    }
}
