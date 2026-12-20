<?php

use App\Enums\StatusAccKrs;
use App\Enums\StatusAkun;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Support\Str;

/**
 * Buat token sesi SIAKAD aktif untuk pengujian API.
 *
 * @param  array<string, mixed>  $override
 */
function tokenApi(User $user, array $override = []): string
{
    $token = Str::random(100);

    UserSession::create(array_merge([
        'id_user' => $user->id_user,
        'session_token' => $token,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Pest API',
        'last_activity_at' => now(),
        'expires_at' => now()->addHours(8),
        'is_active' => true,
    ], $override));

    return $token;
}

test('api menolak permintaan tanpa token', function () {
    $this->getJson('/api/auth/me')->assertUnauthorized();
    $this->getJson('/api/courses')->assertUnauthorized();
});

test('api menolak token sesi yang tidak dikenal', function () {
    $this->withToken('token-tidak-ada')->getJson('/api/auth/me')->assertUnauthorized();
});

test('api menolak sesi tidak aktif, kedaluwarsa, idle, dan akun nonaktif', function () {
    $mahasiswa = buatMahasiswa();
    $tokenNonaktif = tokenApi($mahasiswa->user, ['is_active' => false]);

    $this->withToken($tokenNonaktif)->getJson('/api/auth/me')->assertUnauthorized();

    $tokenKedaluwarsa = tokenApi($mahasiswa->user, ['expires_at' => now()->subMinute()]);
    $this->withToken($tokenKedaluwarsa)->getJson('/api/auth/me')->assertUnauthorized();

    $sesiKedaluwarsa = UserSession::where('session_token', $tokenKedaluwarsa)->firstOrFail();
    expect($sesiKedaluwarsa->is_active)->toBeFalse();

    $tokenIdle = tokenApi($mahasiswa->user, ['last_activity_at' => now()->subSeconds(180)]);
    $this->withToken($tokenIdle)->getJson('/api/auth/me')->assertUnauthorized();

    $sesiIdle = UserSession::where('session_token', $tokenIdle)->firstOrFail();
    expect($sesiIdle->is_active)->toBeFalse();

    $userNonaktif = buatUserDenganRole('mahasiswa', null, ['status_akun' => StatusAkun::Nonaktif]);
    $tokenNonaktifUser = tokenApi($userNonaktif);
    $this->withToken($tokenNonaktifUser)->getJson('/api/auth/me')->assertUnauthorized();
});

test('api auth me mengembalikan profil pengguna dan memperbarui aktivitas sesi', function () {
    $prodi = buatProdi(['kode_prodi' => 'TI', 'nama_prodi' => 'Teknologi Informasi']);
    $semester = buatSemester(true, ['kode_periode' => '20251', 'nama_semester' => 'Ganjil 2025/2026']);
    $user = buatUserDenganRole('mahasiswa', null, ['username' => 'mhsprofil', 'email' => 'mhsprofil@siakad.test']);
    $mahasiswa = buatMahasiswa($prodi, $user, ['nim' => 'MHSAPI1', 'nama' => 'Mahasiswa API']);

    $token = tokenApi($user, ['last_activity_at' => now()->subSeconds(60)]);
    $sesi = UserSession::where('session_token', $token)->firstOrFail();

    $response = $this->withToken($token)->getJson('/api/auth/me');

    $response->assertOk()
        ->assertJsonPath('data.id_user', $user->id_user)
        ->assertJsonPath('data.username', 'mhsprofil')
        ->assertJsonPath('data.nama', 'Mahasiswa API')
        ->assertJsonPath('data.roles.0', 'mahasiswa')
        ->assertJsonPath('data.mahasiswa.nim', 'MHSAPI1')
        ->assertJsonPath('data.mahasiswa.prodi.nama_prodi', 'Teknologi Informasi')
        ->assertJsonPath('semester_aktif.id_semester', $semester->id_semester);

    $sesi->refresh();
    expect($sesi->is_active)->toBeTrue();
    expect($sesi->last_activity_at->gte(now()->subSeconds(2)))->toBeTrue();
});

test('api courses mahasiswa hanya mengembalikan jadwal dari krs yang disetujui', function () {
    $prodi = buatProdi();
    $dosen = buatDosen($prodi);
    $kelas = buatKelas($prodi);
    $semesterAktif = buatSemester(true);
    $semesterLain = buatSemester(false);
    $ruang = buatRuangan();
    $mkA = buatMataKuliah($prodi, ['nama_mk' => 'Mata Kuliah Disetujui']);
    $mkB = buatMataKuliah($prodi, ['nama_mk' => 'Mata Kuliah Draft']);
    $mkC = buatMataKuliah($prodi, ['nama_mk' => 'Mata Kuliah Lain']);
    $jadwalA = buatJadwal($mkA, $dosen, $kelas, $semesterAktif, $ruang);
    $jadwalB = buatJadwal($mkB, $dosen, $kelas, $semesterLain, $ruang);
    $jadwalC = buatJadwal($mkC, $dosen, $kelas, $semesterAktif, $ruang);

    $user = buatUserDenganRole('mahasiswa');
    $mahasiswa = buatMahasiswa($prodi, $user);
    $krsDisetujui = buatKrs($mahasiswa, $semesterAktif, StatusAccKrs::Disetujui);
    tambahDetailKrs($krsDisetujui, $jadwalA);
    $krsDraft = buatKrs($mahasiswa, $semesterLain, StatusAccKrs::Draft, ['kode_krs' => 'KRS-DRAFT']);
    tambahDetailKrs($krsDraft, $jadwalB);

    $token = tokenApi($user);

    $this->withToken($token)
        ->getJson('/api/courses')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id_jdwl', $jadwalA->id_jdwl)
        ->assertJsonPath('data.0.is_peserta', true)
        ->assertJsonPath('data.0.can_manage', false)
        ->assertJsonPath('data.0.jumlah_peserta', 1);

    $this->withToken($token)
        ->getJson('/api/courses/'.$jadwalA->id_jdwl)
        ->assertOk()
        ->assertJsonPath('data.id_jdwl', $jadwalA->id_jdwl)
        ->assertJsonPath('data.peserta.0.nim', $mahasiswa->nim);

    $this->withToken($token)
        ->getJson('/api/courses/'.$jadwalB->id_jdwl)
        ->assertForbidden();

    $this->withToken($token)
        ->getJson('/api/courses/'.$jadwalC->id_jdwl)
        ->assertForbidden();
});

test('api courses dosen hanya mengembalikan jadwal yang diampu', function () {
    $prodi = buatProdi();
    $semester = buatSemester(true);
    $kelas = buatKelas($prodi);
    $ruang = buatRuangan();
    $mk = buatMataKuliah($prodi);

    $userDosen1 = buatUserDenganRole('dosen');
    $dosen1 = buatDosen($prodi, $userDosen1);
    $userDosen2 = buatUserDenganRole('dosen');
    $dosen2 = buatDosen($prodi, $userDosen2);

    $jadwal1 = buatJadwal($mk, $dosen1, $kelas, $semester, $ruang);
    $jadwal2 = buatJadwal($mk, $dosen2, $kelas, $semester, $ruang);

    $token = tokenApi($userDosen1);

    $this->withToken($token)
        ->getJson('/api/courses')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id_jdwl', $jadwal1->id_jdwl)
        ->assertJsonPath('data.0.can_manage', true);

    $this->withToken($token)
        ->getJson('/api/courses/'.$jadwal1->id_jdwl)
        ->assertOk()
        ->assertJsonPath('data.can_manage', true);

    $this->withToken($token)
        ->getJson('/api/courses/'.$jadwal2->id_jdwl)
        ->assertForbidden();
});

test('api courses admin akademik melihat semua jadwal dan admin prodi terbatas pada prodinya', function () {
    $prodiA = buatProdi();
    $prodiB = buatProdi();
    $semester = buatSemester(true);
    $dosen = buatDosen($prodiA);
    $kelas = buatKelas($prodiA);
    $ruang = buatRuangan();
    $mkA = buatMataKuliah($prodiA);
    $mkB = buatMataKuliah($prodiB);
    $jadwalA = buatJadwal($mkA, $dosen, $kelas, $semester, $ruang);
    $jadwalB = buatJadwal($mkB, $dosen, $kelas, $semester, $ruang);

    $adminAkademik = buatUserDenganRole('admin_akademik');
    $tokenAdmin = tokenApi($adminAkademik);
    $this->withToken($tokenAdmin)
        ->getJson('/api/courses')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $adminProdiA = buatUserDenganRole('admin_prodi', $prodiA->id_prodi);
    $tokenProdi = tokenApi($adminProdiA);
    $response = $this->withToken($tokenProdi)->getJson('/api/courses')->assertOk();
    $ids = collect($response->json('data'))->pluck('id_jdwl')->all();

    expect($ids)->toContain($jadwalA->id_jdwl);
    expect($ids)->not->toContain($jadwalB->id_jdwl);

    $this->withToken($tokenProdi)
        ->getJson('/api/courses/'.$jadwalB->id_jdwl)
        ->assertForbidden();
});

test('api logout menonaktifkan token sesi', function () {
    $mahasiswa = buatMahasiswa();
    $token = tokenApi($mahasiswa->user);

    $this->withToken($token)
        ->postJson('/api/auth/logout')
        ->assertOk();

    $sesi = UserSession::where('session_token', $token)->firstOrFail();
    expect($sesi->is_active)->toBeFalse();

    $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
});

test('peluncuran elearning mengarahkan ke url elerning dengan token sesi', function () {
    config(['siakad.elearning_url' => 'http://elearning.test']);
    $mahasiswa = buatMahasiswa();

    $this->loginSebagai($mahasiswa->user)
        ->get(route('elearning.launch'))
        ->assertRedirect();

    $sesi = UserSession::where('id_user', $mahasiswa->user->id_user)->latest('id_session')->firstOrFail();
    $this->get(route('elearning.launch'))
        ->assertRedirect('http://elearning.test/sso?token='.$sesi->session_token);
});

test('peluncuran elearning membutuhkan autentikasi', function () {
    $this->get(route('elearning.launch'))->assertRedirect(route('login'));
});
