<?php

namespace App\Models;

use App\Enums\TipeSoalCbt;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('soal_cbt')]
#[Fillable(['id_ujian', 'pertanyaan', 'tipe', 'bobot', 'urutan'])]
#[WithoutTimestamps]
class SoalCbt extends Model
{
    protected $primaryKey = 'id_soal';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipe' => TipeSoalCbt::class,
            'bobot' => 'float',
            'urutan' => 'integer',
        ];
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(UjianCbt::class, 'id_ujian', 'id_ujian');
    }

    public function opsi(): HasMany
    {
        return $this->hasMany(OpsiSoal::class, 'id_soal', 'id_soal')->orderBy('label');
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(JawabanCbt::class, 'id_soal', 'id_soal');
    }
}
