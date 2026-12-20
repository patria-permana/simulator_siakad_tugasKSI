<?php

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/**
 * Bangun payload respons /api/auth/me SIAKAD untuk pengguna tes.
 *
 * @param  array<string, mixed>  $override
 * @return array<string, mixed>
 */
function profilSiakad(User $user, array $override = []): array
{
    $prodi = [
        'id_prodi' => 1,
        'kode_prodi' => 'TI',
        'nama_prodi' => 'Teknologi Informasi',
    ];

    return array_merge([
        'id_user' => $user->siakad_user_id,
        'username' => $user->username,
        'email' => $user->email,
        'nama' => $user->nama,
        'status_akun' => $user->status_akun,
        'roles' => $user->roleNames(),
        'prodi_ids' => [],
        'mahasiswa' => $user->nim ? [
            'nim' => $user->nim,
            'nama' => $user->nama,
            'angkatan' => 2024,
            'status_mhs' => 'Aktif',
            'prodi' => $prodi,
            'kelas' => null,
        ] : null,
        'dosen' => $user->nidn ? [
            'nidn' => $user->nidn,
            'nama' => $user->nama,
            'nama_lengkap' => $user->nama,
            'email_kampus' => $user->email,
            'prodi' => $prodi,
        ] : null,
    ], $override);
}

/**
 * Fake seluruh endpoint SIAKAD yang dipakai E-Learning untuk satu pengguna.
 *
 * @param  array<int, array<string, mixed>>  $courses
 * @param  array<string, mixed>  $extra
 */
function fakeSiakad(User $user, array $courses = [], mixed $detail = null, array $extra = []): void
{
    $semester = [
        'id_semester' => 20251,
        'kode_periode' => '20251',
        'nama_semester' => 'Ganjil 2025/2026',
    ];

    $stubs = [
        '*/api/auth/me' => Http::response([
            'data' => profilSiakad($user),
            'semester_aktif' => $semester,
        ]),
        '*/api/courses' => Http::response([
            'data' => $courses,
            'semester_aktif' => $semester,
        ]),
        '*/api/auth/logout' => Http::response(['message' => 'Sesi SIAKAD telah diakhiri.']),
    ];

    if ($detail !== null) {
        $stubs['*/api/courses/*'] = $detail;
    }

    Http::fake(array_merge($stubs, $extra));
}

function buatCourse(array $override = []): Course
{
    static $n = 0;
    $n++;

    return Course::create(array_merge([
        'siakad_jadwal_id' => 100 + $n,
        'kode_mk' => 'MK'.$n,
        'nama_mk' => 'Mata Kuliah '.$n,
        'sks' => 3,
        'nama_kelas' => 'Kelas A',
        'nama_dosen' => 'Dr. Dosen Pengampu',
        'nama_prodi' => 'Teknologi Informasi',
        'nama_semester' => 'Ganjil 2025/2026',
        'hari' => 'Senin',
        'jam_mulai' => '08:00',
        'jam_selesai' => '10:00',
        'ruangan' => 'Ruang 1',
        'deskripsi' => 'Deskripsi mata kuliah.',
    ], $override));
}

/**
 * Bangun payload jadwal API SIAKAD dari model Course lokal.
 *
 * @param  array<string, mixed>  $override
 * @return array<string, mixed>
 */
function payloadCourse(Course $course, array $override = []): array
{
    return array_merge([
        'id_jdwl' => $course->siakad_jadwal_id,
        'kode_mk' => $course->kode_mk,
        'nama_mk' => $course->nama_mk,
        'sks' => $course->sks,
        'semester_kurikulum' => 1,
        'prodi' => [
            'id_prodi' => 1,
            'kode_prodi' => 'TI',
            'nama_prodi' => $course->nama_prodi,
        ],
        'kelas' => [
            'kode_kls' => 'A',
            'nama_kelas' => $course->nama_kelas,
        ],
        'dosen' => [
            'nidn' => '0012345678',
            'nama' => $course->nama_dosen,
            'nama_lengkap' => $course->nama_dosen,
        ],
        'semester' => [
            'id_semester' => 20251,
            'kode_periode' => '20251',
            'nama_semester' => $course->nama_semester,
            'is_active' => true,
        ],
        'hari' => $course->hari,
        'jam_mulai' => $course->jam_mulai,
        'jam_selesai' => $course->jam_selesai,
        'jenis' => 'Teori',
        'ruangan' => [
            'kode_ruang' => 'R1',
            'nama_ruang' => $course->ruangan,
        ],
        'deskripsi' => $course->deskripsi,
        'jumlah_peserta' => 1,
        'can_manage' => true,
        'is_peserta' => false,
        'peserta' => [
            [
                'nim' => 'MHS1',
                'nama' => 'Mahasiswa Satu',
                'angkatan' => 2024,
                'status_mhs' => 'Aktif',
                'prodi' => [
                    'id_prodi' => 1,
                    'kode_prodi' => 'TI',
                    'nama_prodi' => 'Teknologi Informasi',
                ],
            ],
        ],
    ], $override);
}
