<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('opsi_soal')]
#[Fillable(['id_soal', 'label', 'teks', 'is_benar'])]
#[WithoutTimestamps]
class OpsiSoal extends Model
{
    protected $primaryKey = 'id_opsi';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_benar' => 'boolean',
        ];
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(SoalCbt::class, 'id_soal', 'id_soal');
    }
}
