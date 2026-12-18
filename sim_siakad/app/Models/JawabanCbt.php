<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('jawaban_cbt')]
#[Fillable(['id_hasil', 'id_soal', 'id_opsi', 'jawaban_essay', 'is_benar', 'skor'])]
#[WithoutTimestamps]
class JawabanCbt extends Model
{
    protected $primaryKey = 'id_jawaban';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_benar' => 'boolean',
            'skor' => 'float',
        ];
    }

    public function hasil(): BelongsTo
    {
        return $this->belongsTo(HasilUjianCbt::class, 'id_hasil', 'id_hasil');
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(SoalCbt::class, 'id_soal', 'id_soal');
    }

    public function opsi(): BelongsTo
    {
        return $this->belongsTo(OpsiSoal::class, 'id_opsi', 'id_opsi');
    }
}
