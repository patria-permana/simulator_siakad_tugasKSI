<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Models\UserSession;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->load(['activeRoles.role', 'mahasiswa.prodi', 'mahasiswa.kelas', 'dosen.prodi']);

        $mahasiswa = $user->mahasiswa;
        $dosen = $user->dosen;
        $semester = Semester::aktif();

        return response()->json([
            'data' => [
                'id_user' => $user->id_user,
                'username' => $user->username,
                'email' => $user->email,
                'nama' => $mahasiswa?->nama ?? $dosen?->nama_lengkap ?? $user->username,
                'status_akun' => $user->status_akun->value,
                'roles' => $user->roleNames(),
                'prodi_ids' => $user->accessibleProdiIds(),
                'mahasiswa' => $mahasiswa ? [
                    'nim' => $mahasiswa->nim,
                    'nama' => $mahasiswa->nama,
                    'angkatan' => (int) $mahasiswa->angkatan,
                    'status_mhs' => $mahasiswa->status_mhs?->value,
                    'prodi' => $mahasiswa->prodi ? [
                        'id_prodi' => $mahasiswa->prodi->id_prodi,
                        'kode_prodi' => $mahasiswa->prodi->kode_prodi,
                        'nama_prodi' => $mahasiswa->prodi->nama_prodi,
                    ] : null,
                    'kelas' => $mahasiswa->kelas ? [
                        'kode_kls' => $mahasiswa->kelas->kode_kls,
                        'nama_kelas' => $mahasiswa->kelas->nama_kelas,
                    ] : null,
                ] : null,
                'dosen' => $dosen ? [
                    'nidn' => $dosen->nidn,
                    'nama' => $dosen->nama,
                    'nama_lengkap' => $dosen->nama_lengkap,
                    'email_kampus' => $dosen->email_kampus,
                    'prodi' => $dosen->prodi ? [
                        'id_prodi' => $dosen->prodi->id_prodi,
                        'kode_prodi' => $dosen->prodi->kode_prodi,
                        'nama_prodi' => $dosen->prodi->nama_prodi,
                    ] : null,
                ] : null,
            ],
            'semester_aktif' => $semester ? [
                'id_semester' => $semester->id_semester,
                'kode_periode' => $semester->kode_periode,
                'nama_semester' => $semester->nama_semester,
            ] : null,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $session = $request->attributes->get('siakad_session');
        $user = $request->user();

        if ($session instanceof UserSession) {
            $session->update(['is_active' => false]);
        }

        if ($user) {
            $this->audit->log('logout_elearning', $user, [], $user);
        }

        return response()->json([
            'message' => 'Sesi SIAKAD telah diakhiri.',
        ]);
    }
}
