<?php

namespace App\Models;

use App\Enums\StatusAccKrs;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Table('krs')]
#[Fillable(['kode_krs', 'nim', 'id_semester', 'tanggal_pengisian', 'status_acc', 'nidn_pa'])]
#[WithoutTimestamps]
class Krs extends Model
{
    protected $primaryKey = 'kode_krs';

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_pengisian' => 'date',
            'status_acc' => StatusAccKrs::class,
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'nim', 'nim');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'id_semester', 'id_semester');
    }

    public function pa(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'nidn_pa', 'nidn');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(KrsDetail::class, 'kode_krs', 'kode_krs');
    }

    public function khs(): HasOne
    {
        return $this->hasOne(Khs::class, 'kode_krs', 'kode_krs');
    }

    public function totalSks(): int
    {
        $this->loadMissing('detail.jadwal.mataKuliah');

        return (int) $this->detail->sum(fn (KrsDetail $detail): int => (int) ($detail->jadwal?->mataKuliah?->sks ?? 0));
    }
}
