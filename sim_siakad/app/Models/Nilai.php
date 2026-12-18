<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('nilai')]
#[Fillable(['id_krs_detail', 'nilai_tugas', 'nilai_uts', 'nilai_uas', 'nilai_akhir', 'nilai_huruf', 'is_locked', 'updated_by', 'is_released', 'released_at', 'released_by'])]
#[WithoutTimestamps]
class Nilai extends Model
{
    protected $primaryKey = 'id_nilai';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nilai_tugas' => 'float',
            'nilai_uts' => 'float',
            'nilai_uas' => 'float',
            'nilai_akhir' => 'float',
            'is_locked' => 'boolean',
            'is_released' => 'boolean',
            'released_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function krsDetail(): BelongsTo
    {
        return $this->belongsTo(KrsDetail::class, 'id_krs_detail', 'id_krs_detail');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'id_user');
    }

    public function releasedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by', 'id_user');
    }

    public function komponenLengkap(): bool
    {
        return $this->nilai_tugas !== null && $this->nilai_uts !== null && $this->nilai_uas !== null;
    }
}
