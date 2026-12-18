<?php

namespace App\Models;

use App\Enums\StatusUjianCbt;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('hasil_ujian_cbt')]
#[Fillable(['id_ujian', 'nim', 'waktu_mulai_kerja', 'waktu_selesai', 'skor', 'status'])]
#[WithoutTimestamps]
class HasilUjianCbt extends Model
{
    protected $primaryKey = 'id_hasil';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu_mulai_kerja' => 'datetime',
            'waktu_selesai' => 'datetime',
            'skor' => 'float',
            'status' => StatusUjianCbt::class,
        ];
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(UjianCbt::class, 'id_ujian', 'id_ujian');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'nim', 'nim');
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(JawabanCbt::class, 'id_hasil', 'id_hasil');
    }
}
