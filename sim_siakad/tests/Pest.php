<?php

use App\Enums\Hari;
use App\Enums\JenisJadwal;
use App\Enums\JenisKegiatanKalender;
use App\Enums\JenjangProdi;
use App\Enums\StatusAccKrs;
use App\Enums\StatusAmbil;
use App\Enums\StatusMahasiswa;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\KalenderAkademik;
use App\Models\Kelas;
use App\Models\Krs;
use App\Models\KrsDetail;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\ProgramStudi;
use App\Models\Role;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file, here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function buatRole(string $nama): Role
{
    return Role::firstOrCreate(['nama_role' => $nama], ['deskripsi' => $nama]);
}

function beriRole(User $user, string $namaRole, ?int $idProdi = null): UserRole
{
    $role = buatRole($namaRole);

    $existing = UserRole::query()
        ->where('id_user', $user->id_user)
        ->where('id_role', $role->id_role)
        ->when($idProdi !== null, fn ($q) => $q->where('id_prodi', $idProdi))
        ->when($idProdi === null, fn ($q) => $q->whereNull('id_prodi'))
        ->first();

    return $existing ?? UserRole::create([
        'id_user' => $user->id_user,
        'id_role' => $role->id_role,
        'id_prodi' => $idProdi,
        'is_active' => true,
    ]);
}

function buatUserDenganRole(string $namaRole, ?int $idProdi = null, array $override = []): User
{
    $user = User::factory()->create($override);
    beriRole($user, $namaRole, $idProdi);

    return $user;
}

function buatProdi(array $override = []): ProgramStudi
{
    static $n = 0;
    $n++;

    return ProgramStudi::create(array_merge([
        'kode_prodi' => 'P'.$n,
        'nama_prodi' => 'Prodi '.$n,
        'jenjang' => JenjangProdi::S1,
    ], $override));
}

function buatSemester(bool $aktif = true, array $override = []): Semester
{
    static $n = 0;
    $n++;

    return Semester::create(array_merge([
        'kode_periode' => 'S'.$n,
        'nama_semester' => 'Semester '.$n,
        'is_active' => $aktif,
    ], $override));
}

function buatRuangan(array $override = []): Ruangan
{
    static $n = 0;
    $n++;

    return Ruangan::create(array_merge([
        'kode_ruang' => 'R'.$n,
        'nama_ruang' => 'Ruang '.$n,
        'gedung' => 'Gedung A',
        'kapasitas' => 30,
    ], $override));
}

function buatDosen(?ProgramStudi $prodi = null, ?User $user = null, array $override = []): Dosen
{
    static $n = 0;
    $n++;
    $prodi ??= buatProdi();

    if ($user === null) {
        $user = User::factory()->create();
        beriRole($user, 'dosen');
    }

    return Dosen::create(array_merge([
        'nidn' => 'NIDN'.$n,
        'id_user' => $user->id_user,
        'id_prodi' => $prodi->id_prodi,
        'nama' => 'Dosen '.$n,
    ], $override));
}

function buatKelas(ProgramStudi $prodi, array $override = []): Kelas
{
    static $n = 0;
    $n++;

    return Kelas::create(array_merge([
        'kode_kls' => 'KLS'.$n,
        'id_prodi' => $prodi->id_prodi,
        'nama_kelas' => 'Kelas '.$n,
        'angkatan' => 2024,
    ], $override));
}

function buatMahasiswa(?ProgramStudi $prodi = null, ?User $user = null, array $override = []): Mahasiswa
{
    static $n = 0;
    $n++;
    $prodi ??= buatProdi();

    if ($user === null) {
        $user = User::factory()->create();
        beriRole($user, 'mahasiswa');
    }

    return Mahasiswa::create(array_merge([
        'nim' => 'MHS'.$n,
        'id_user' => $user->id_user,
        'id_prodi' => $prodi->id_prodi,
        'kode_kls' => null,
        'nama' => 'Mahasiswa '.$n,
        'angkatan' => 2024,
        'status_mhs' => StatusMahasiswa::Aktif,
    ], $override));
}

function buatMataKuliah(ProgramStudi $prodi, array $override = []): MataKuliah
{
    static $n = 0;
    $n++;

    return MataKuliah::create(array_merge([
        'kode_mk' => 'MK'.$n,
        'id_prodi' => $prodi->id_prodi,
        'nama_mk' => 'Mata Kuliah '.$n,
        'sks' => 3,
        'semester_kurikulum' => 1,
    ], $override));
}

function buatJadwal(MataKuliah $mk, Dosen $dosen, Kelas $kelas, Semester $semester, Ruangan $ruang, array $override = []): Jadwal
{
    return Jadwal::create(array_merge([
        'kode_mk' => $mk->kode_mk,
        'nidn' => $dosen->nidn,
        'kode_kls' => $kelas->kode_kls,
        'id_semester' => $semester->id_semester,
        'id_ruang' => $ruang->id_ruang,
        'hari' => Hari::Senin,
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '10:00:00',
        'jenis' => JenisJadwal::Teori,
    ], $override));
}

function buatKalender(
    Semester $semester,
    JenisKegiatanKalender $jenis,
    ?Carbon $mulai = null,
    ?Carbon $selesai = null,
): KalenderAkademik {
    return KalenderAkademik::create([
        'id_semester' => $semester->id_semester,
        'nama_kegiatan' => $jenis->label(),
        'tanggal_mulai' => $mulai ?? now()->subDay(),
        'tanggal_selesai' => $selesai ?? now()->addDay(),
        'jenis_kegiatan' => $jenis,
    ]);
}

function buatKrs(Mahasiswa $mahasiswa, Semester $semester, StatusAccKrs $status = StatusAccKrs::Draft, array $override = []): Krs
{
    return Krs::create(array_merge([
        'kode_krs' => 'KRS-'.$semester->id_semester.'-'.$mahasiswa->nim,
        'nim' => $mahasiswa->nim,
        'id_semester' => $semester->id_semester,
        'tanggal_pengisian' => now()->toDateString(),
        'status_acc' => $status,
    ], $override));
}

function tambahDetailKrs(Krs $krs, Jadwal $jadwal, StatusAmbil $statusAmbil = StatusAmbil::Baru): KrsDetail
{
    return KrsDetail::create([
        'kode_krs' => $krs->kode_krs,
        'id_jdwl' => $jadwal->id_jdwl,
        'status_ambil' => $statusAmbil,
    ]);
}
