<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('khs')]
#[Fillable(['nim', 'id_semester', 'kode_krs', 'total_sks', 'ips', 'ipk'])]
#[WithoutTimestamps]
class Khs extends Model
{
    protected $primaryKey = 'id_khs';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_sks' => 'integer',
            'ips' => 'float',
            'ipk' => 'float',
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

    public function krs(): BelongsTo
    {
        return $this->belongsTo(Krs::class, 'kode_krs', 'kode_krs');
    }
}
