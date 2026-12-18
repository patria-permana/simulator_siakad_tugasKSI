<?php

namespace App\Models;

use App\Enums\JenisUjianCbt;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Table('ujian_cbt')]
#[Fillable(['id_jdwl', 'judul_ujian', 'jenis', 'waktu_mulai', 'durasi_menit'])]
#[WithoutTimestamps]
class UjianCbt extends Model
{
    protected $primaryKey = 'id_ujian';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => JenisUjianCbt::class,
            'waktu_mulai' => 'datetime',
            'durasi_menit' => 'integer',
        ];
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(Jadwal::class, 'id_jdwl', 'id_jdwl');
    }

    public function soal(): HasMany
    {
        return $this->hasMany(SoalCbt::class, 'id_ujian', 'id_ujian')->orderBy('urutan')->orderBy('id_soal');
    }

    public function hasil(): HasMany
    {
        return $this->hasMany(HasilUjianCbt::class, 'id_ujian', 'id_ujian');
    }

    public function waktuBerakhir(): Carbon
    {
        return $this->waktu_mulai->copy()->addMinutes($this->durasi_menit);
    }
}
