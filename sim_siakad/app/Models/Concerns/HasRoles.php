<?php

namespace App\Models\Concerns;

use App\Models\Role;
use App\Models\UserRole;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

trait HasRoles
{
    public function userRoles(): HasMany
    {
        return $this->hasMany(UserRole::class, 'id_user', 'id_user');
    }

    public function activeRoles(): HasMany
    {
        return $this->userRoles()->where('is_active', true)->with('role');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles', 'id_user', 'id_role')
            ->withPivot(['id_prodi', 'is_active', 'assigned_by', 'assigned_at'])
            ->wherePivot('is_active', true);
    }

    /**
     * @return array<int, string>
     */
    public function roleNames(): array
    {
        return $this->activeRoles->pluck('role.nama_role')->unique()->values()->all();
    }

    public function hasRole(string $role): bool
    {
        return in_array($role, $this->roleNames(), true);
    }

    /**
     * @param  array<int, string>  $roles
     */
    public function hasAnyRole(array $roles): bool
    {
        return count(array_intersect($roles, $this->roleNames())) > 0;
    }

    /**
     * @param  array<int, string>  $roles
     */
    public function hasAllRoles(array $roles): bool
    {
        return count(array_diff($roles, $this->roleNames())) === 0;
    }

    public function hasRoleInProdi(string $role, ?int $idProdi): bool
    {
        return $this->activeRoles->contains(
            fn (UserRole $userRole): bool => $userRole->role?->nama_role === $role
                && $userRole->id_prodi === $idProdi
        );
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function hasGlobalAccess(): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin_akademik', 'pimpinan']);
    }

    /**
     * Daftar id_prodi yang boleh diakses berdasarkan role berlingkup prodi.
     *
     * @return array<int, int>
     */
    public function accessibleProdiIds(): array
    {
        $prodiRoles = config('siakad.prodi_roles', []);

        return $this->activeRoles
            ->filter(fn (UserRole $userRole): bool => in_array($userRole->role?->nama_role, $prodiRoles, true)
                && $userRole->id_prodi !== null)
            ->pluck('id_prodi')
            ->unique()
            ->values()
            ->all();
    }

    public function canAccessProdi(?int $idProdi): bool
    {
        if ($this->hasGlobalAccess()) {
            return true;
        }

        if ($idProdi === null) {
            return false;
        }

        return in_array($idProdi, $this->accessibleProdiIds(), true);
    }
}
