<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('pengumuman')]
#[Fillable(['judul', 'isi', 'target_role', 'id_user_pembuat'])]
class Pengumuman extends Model
{
    protected $primaryKey = 'id_pengumuman';

    public const UPDATED_AT = null;

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user_pembuat', 'id_user');
    }
}
