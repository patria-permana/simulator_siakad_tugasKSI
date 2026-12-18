<?php

namespace App\Models;

use App\Enums\StatusAmbil;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Table('krs_detail')]
#[Fillable(['kode_krs', 'id_jdwl', 'status_ambil'])]
class KrsDetail extends Model
{
    protected $primaryKey = 'id_krs_detail';

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_ambil' => StatusAmbil::class,
        ];
    }

    public function krs(): BelongsTo
    {
        return $this->belongsTo(Krs::class, 'kode_krs', 'kode_krs');
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(Jadwal::class, 'id_jdwl', 'id_jdwl');
    }

    public function nilai(): HasOne
    {
        return $this->hasOne(Nilai::class, 'id_krs_detail', 'id_krs_detail');
    }
}
