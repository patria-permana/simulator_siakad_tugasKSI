<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('ruangan')]
#[Fillable(['kode_ruang', 'nama_ruang', 'gedung', 'kapasitas'])]
#[WithoutTimestamps]
class Ruangan extends Model
{
    protected $primaryKey = 'id_ruang';

    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class, 'id_ruang', 'id_ruang');
    }
}
