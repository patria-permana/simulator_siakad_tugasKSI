<?php

use App\Models\Assignment;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Support\Facades\Http;

test('halaman mata kuliah menampilkan daftar jadwal dari SIAKAD', function () {
    $user = User::factory()->dosen()->create();
    $course = buatCourse(['nama_mk' => 'Pemrograman Web']);
    fakeSiakad($user, [
        payloadCourse($course, ['can_manage' => true, 'is_peserta' => false]),
    ]);

    $this->loginSebagai($user)
        ->get(route('courses.index'))
        ->assertOk()
        ->assertSee('Pemrograman Web')
        ->assertSee($course->kode_mk)
        ->assertSee('Pengelola');

    $this->assertDatabaseHas('courses', [
        'siakad_jadwal_id' => $course->siakad_jadwal_id,
        'nama_dosen' => $course->nama_dosen,
        'nama_kelas' => $course->nama_kelas,
    ]);
});

test('detail mata kuliah menampilkan peserta, tugas, dan kuis', function () {
    $user = User::factory()->create(['nim' => 'MHS1']);
    $course = buatCourse(['nama_mk' => 'Struktur Data']);

    Assignment::create([
        'course_id' => $course->id,
        'judul' => 'Tugas Sorting',
        'max_score' => 100,
    ]);

    Quiz::create([
        'course_id' => $course->id,
        'judul' => 'Kuis Kompleksitas',
        'durasi_menit' => 20,
    ]);

    fakeSiakad($user, [], Http::response([
        'data' => payloadCourse($course, ['can_manage' => false, 'is_peserta' => true]),
    ]));

    $this->loginSebagai($user)
        ->get(route('courses.show', $course->siakad_jadwal_id))
        ->assertOk()
        ->assertSee('Struktur Data')
        ->assertSee('Tugas Sorting')
        ->assertSee('Kuis Kompleksitas')
        ->assertSee('Mahasiswa Satu')
        ->assertSee('MHS1')
        ->assertSee('Peserta');
});

test('detail mata kuliah yang tidak dapat diakses mengembalikan 403', function () {
    $user = User::factory()->dosen()->create();
    $course = buatCourse();
    fakeSiakad($user, [], Http::response(['message' => 'Anda tidak memiliki akses ke mata kuliah ini.'], 403));

    $this->loginSebagai($user)
        ->get(route('courses.show', $course->siakad_jadwal_id))
        ->assertForbidden();
});

test('detail mata kuliah yang tidak ada di SIAKAD mengembalikan 404', function () {
    $user = User::factory()->dosen()->create();
    fakeSiakad($user, [], Http::response(['message' => 'Not Found'], 404));

    $this->loginSebagai($user)
        ->get(route('courses.show', 99999))
        ->assertNotFound()
        ->assertSee('tidak ditemukan di SIAKAD');
});
