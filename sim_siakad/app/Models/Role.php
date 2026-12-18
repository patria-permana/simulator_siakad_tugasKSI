<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('roles')]
#[Fillable(['nama_role', 'deskripsi'])]
#[WithoutTimestamps]
class Role extends Model
{
    protected $primaryKey = 'id_role';

    public function userRoles(): HasMany
    {
        return $this->hasMany(UserRole::class, 'id_role', 'id_role');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_roles', 'id_role', 'id_user')
            ->withPivot(['id_prodi', 'is_active', 'assigned_by', 'assigned_at']);
    }
}
