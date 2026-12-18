<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('materi_sesi')]
#[Fillable(['id_jdwl', 'pertemuan_ke', 'judul', 'deskripsi', 'file_url'])]
class MateriSesi extends Model
{
    protected $primaryKey = 'id_materi';

    public const UPDATED_AT = null;

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(Jadwal::class, 'id_jdwl', 'id_jdwl');
    }
}
