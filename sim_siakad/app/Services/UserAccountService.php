<?php

namespace App\Services;

use App\Enums\StatusAkun;
use App\Enums\StatusMahasiswa;
use App\Models\Mahasiswa;
use App\Models\PasswordReset;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Support\Str;

class UserAccountService
{
    public function __construct(
        private AuditService $audit,
        private UserSessionService $sessions,
    ) {}

    /**
     * Sinkronkan status akun pengguna mengikuti status mahasiswa.
     * Mahasiswa Lulus -> akun lulus (diarahkan ke CareerLink) & semua sesi diputus.
     */
    public function sinkronStatusMahasiswa(Mahasiswa $mahasiswa, StatusMahasiswa $statusBaru, User $actor): void
    {
        $statusLama = $mahasiswa->status_mhs;
        $mahasiswa->update(['status_mhs' => $statusBaru]);

        $user = $mahasiswa->user;
        if (! $user) {
            return;
        }

        $statusAkunBaru = match ($statusBaru) {
            StatusMahasiswa::Lulus => StatusAkun::Lulus,
            StatusMahasiswa::Nonaktif => StatusAkun::Nonaktif,
            StatusMahasiswa::Aktif, StatusMahasiswa::Cuti => $user->status_akun === StatusAkun::Suspended
                ? StatusAkun::Suspended
                : StatusAkun::Aktif,
        };

        if ($user->status_akun !== $statusAkunBaru) {
            $user->update(['status_akun' => $statusAkunBaru]);
        }

        if (in_array($statusAkunBaru, [StatusAkun::Lulus, StatusAkun::Nonaktif], true)) {
            $this->sessions->putusSemua($user);
        }

        $this->audit->log('status_mahasiswa_diubah', $mahasiswa, [
            'nim' => $mahasiswa->nim,
            'status_lama' => $statusLama->value,
            'status_baru' => $statusBaru->value,
            'status_akun' => $statusAkunBaru->value,
        ], $actor);

        if ($statusBaru === StatusMahasiswa::Lulus && $statusLama !== StatusMahasiswa::Lulus) {
            $this->audit->log('mahasiswa_lulus', $user, [
                'nim' => $mahasiswa->nim,
                'diarahkan_ke' => 'CareerLink',
            ], $actor);
        }
    }

    /**
     * Admin mereset password pengguna menjadi password sementara.
     * Mengembalikan password sementara (plain) untuk ditampilkan sekali ke admin.
     */
    public function resetPasswordByAdmin(User $target, User $actor): string
    {
        $sementara = Str::password(10, symbols: false);

        $target->update(['password_hash' => $sementara]);

        PasswordReset::query()
            ->where('id_user', $target->id_user)
            ->whereNull('used_at')
            ->update(['used_at' => now(), 'reset_by_admin_id' => $actor->id_user]);

        $this->sessions->putusSemua($target);

        $this->audit->log('reset_password_admin', $target, [
            'target_username' => $target->username,
            'target_email' => $target->email,
            'semua_sesi_diputus' => true,
        ], $actor);

        return $sementara;
    }

    public function aturPeran(User $actor, User $target, Role $role, ?int $idProdi): UserRole
    {
        $prodiRoles = config('siakad.prodi_roles', []);
        $butuhProdi = in_array($role->nama_role, $prodiRoles, true);

        if ($butuhProdi && $idProdi === null) {
            abort(422, 'Role '.$role->nama_role.' membutuhkan program studi.');
        }

        if (! $butuhProdi) {
            $idProdi = null;
        }

        $userRole = UserRole::updateOrCreate(
            [
                'id_user' => $target->id_user,
                'id_role' => $role->id_role,
                'id_prodi' => $idProdi,
            ],
            [
                'is_active' => true,
                'assigned_by' => $actor->id_user,
            ]
        );

        $this->audit->log('role_ditambahkan', $target, [
            'role' => $role->nama_role,
            'id_prodi' => $idProdi,
        ], $actor);

        return $userRole;
    }

    public function cabutPeran(User $actor, UserRole $userRole): void
    {
        $userRole->loadMissing(['role', 'user']);
        $userRole->update(['is_active' => false]);

        $this->audit->log('role_dicabut', $userRole->user, [
            'role' => $userRole->role?->nama_role,
            'id_prodi' => $userRole->id_prodi,
        ], $actor);
    }
}
