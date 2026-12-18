<?php

namespace App\Models;

use App\Enums\KategoriCpl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('cpl_prodi')]
#[Fillable(['id_prodi', 'kode_cpl', 'deskripsi', 'kategori'])]
#[WithoutTimestamps]
class CplProdi extends Model
{
    protected $primaryKey = 'id_cpl';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kategori' => KategoriCpl::class,
        ];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(ProgramStudi::class, 'id_prodi', 'id_prodi');
    }
}
