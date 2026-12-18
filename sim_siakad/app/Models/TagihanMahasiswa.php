<?php

namespace App\Models;

use App\Enums\StatusBayar;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('tagihan_mahasiswa')]
#[Fillable(['nim', 'id_semester', 'jenis_tagihan', 'nominal', 'status_bayar', 'tanggal_bayar'])]
#[WithoutTimestamps]
class TagihanMahasiswa extends Model
{
    protected $primaryKey = 'id_tagihan';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nominal' => 'float',
            'status_bayar' => StatusBayar::class,
            'tanggal_bayar' => 'datetime',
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
}
