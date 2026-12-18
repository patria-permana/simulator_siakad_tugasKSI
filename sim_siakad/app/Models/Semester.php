<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('semester')]
#[Fillable(['kode_periode', 'nama_semester', 'is_active'])]
#[WithoutTimestamps]
class Semester extends Model
{
    protected $primaryKey = 'id_semester';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<Semester>  $query
     */
    public function scopeAktif(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public static function aktif(): ?self
    {
        return static::query()->where('is_active', true)->orderByDesc('id_semester')->first();
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class, 'id_semester', 'id_semester');
    }

    public function kalender(): HasMany
    {
        return $this->hasMany(KalenderAkademik::class, 'id_semester', 'id_semester');
    }

    public function krs(): HasMany
    {
        return $this->hasMany(Krs::class, 'id_semester', 'id_semester');
    }

    public function khs(): HasMany
    {
        return $this->hasMany(Khs::class, 'id_semester', 'id_semester');
    }

    public function tagihan(): HasMany
    {
        return $this->hasMany(TagihanMahasiswa::class, 'id_semester', 'id_semester');
    }
}
