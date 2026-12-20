<?php

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

test('halaman login menampilkan tautan ke SIAKAD', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Masuk melalui SIAKAD')
        ->assertSee('Buka Halaman Login SIAKAD');
});

test('tamu diarahkan ke halaman login', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('courses.index'))->assertRedirect(route('login'));
});

test('sso dengan token valid membuat pengguna lokal dan membuka sesi', function () {
    Http::fake([
        '*/api/auth/me' => Http::response([
            'data' => [
                'id_user' => 501,
                'username' => 'mhs1',
                'email' => 'mhs1@siakad.test',
                'nama' => 'Mahasiswa Satu',
                'status_akun' => 'aktif',
                'roles' => ['mahasiswa'],
                'prodi_ids' => [],
                'mahasiswa' => [
                    'nim' => 'MHS1',
                    'nama' => 'Mahasiswa Satu',
                    'angkatan' => 2024,
                    'status_mhs' => 'Aktif',
                    'prodi' => ['id_prodi' => 1, 'kode_prodi' => 'TI', 'nama_prodi' => 'Teknologi Informasi'],
                    'kelas' => null,
                ],
                'dosen' => null,
            ],
            'semester_aktif' => [
                'id_semester' => 20251,
                'kode_periode' => '20251',
                'nama_semester' => 'Ganjil 2025/2026',
            ],
        ]),
    ]);

    $this->get(route('sso.consume', ['token' => 'token-valid']))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('siakad_token', 'token-valid');

    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', [
        'siakad_user_id' => 501,
        'username' => 'mhs1',
        'nama' => 'Mahasiswa Satu',
        'nim' => 'MHS1',
        'status_akun' => 'aktif',
    ]);

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/api/auth/me')
        && $request->hasHeader('Authorization', 'Bearer token-valid'));
});

test('sso menolak token yang tidak valid', function () {
    Http::fake([
        '*/api/auth/me' => Http::response(['message' => 'Token sesi SIAKAD tidak valid.'], 401),
    ]);

    $this->get(route('sso.consume', ['token' => 'token-salah']))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('siakad');

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
});

test('sso menolak permintaan tanpa token', function () {
    $this->get(route('sso.consume'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('siakad');

    $this->assertGuest();
});

test('sso menangani layanan SIAKAD yang tidak dapat dihubungi', function () {
    Http::fake(function (): never {
        throw new ConnectionException('Connection refused');
    });

    $this->get(route('sso.consume', ['token' => 'token-valid']))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('siakad');

    $this->assertGuest();
});

test('pengguna tanpa token siakad di sesi dikeluarkan dari halaman terlindungi', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('siakad');

    $this->assertGuest();
});

test('sesi siakad yang dicabut mengeluarkan pengguna dari elerning', function () {
    $user = User::factory()->create();

    Http::fake([
        '*/api/auth/me' => Http::response(['message' => 'Sesi SIAKAD telah berakhir.'], 401),
    ]);

    $this->loginSebagai($user);

    $this->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('siakad');

    $this->assertGuest();
});

test('dashboard menampilkan mata kuliah dari SIAKAD', function () {
    $user = User::factory()->create(['nama' => 'Mahasiswa Dashboard']);
    $course = buatCourse(['nama_mk' => 'Basis Data Lanjut']);
    fakeSiakad($user, [
        payloadCourse($course, ['can_manage' => false, 'is_peserta' => true]),
    ]);

    $this->loginSebagai($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Selamat datang, Mahasiswa Dashboard')
        ->assertSee('Basis Data Lanjut')
        ->assertSee('Semester aktif:')
        ->assertSee('Ganjil 2025/2026');

    $this->assertDatabaseHas('courses', [
        'siakad_jadwal_id' => $course->siakad_jadwal_id,
        'nama_mk' => 'Basis Data Lanjut',
    ]);
});

test('logout memanggil SIAKAD dan menutup sesi lokal', function () {
    $user = User::factory()->create();
    fakeSiakad($user);
    $this->loginSebagai($user, 'token-logout');

    $this->post(route('logout'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status');

    $this->assertGuest();

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/api/auth/logout')
        && $request->method() === 'POST'
        && $request->hasHeader('Authorization', 'Bearer token-logout'));
});

test('layanan SIAKAD yang error menampilkan halaman 503', function () {
    $user = User::factory()->create();
    Http::fake([
        '*/api/auth/me' => Http::response(['message' => 'Internal Server Error'], 500),
    ]);

    $this->loginSebagai($user)
        ->get(route('dashboard'))
        ->assertStatus(503)
        ->assertSee('Layanan SIAKAD Tidak Dapat Diakses');
});
