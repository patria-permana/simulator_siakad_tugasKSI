<?php

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

function payloadAkses(Course $course, bool $pengelola, bool $peserta): array
{
    return payloadCourse($course, [
        'can_manage' => $pengelola,
        'is_peserta' => $peserta,
    ]);
}

test('dosen pengampu dapat membuat tugas dengan lampiran', function () {
    Storage::fake('local');

    $dosen = User::factory()->dosen()->create();
    $course = buatCourse();
    fakeSiakad($dosen, [], Http::response(['data' => payloadAkses($course, true, false)]));

    $response = $this->loginSebagai($dosen)->post(route('assignments.store', $course->siakad_jadwal_id), [
        'judul' => 'Tugas ERD',
        'deskripsi' => 'Buat diagram ERD sistem.',
        'due_at' => now()->addDay()->format('Y-m-d H:i:s'),
        'max_score' => 100,
        'attachment' => UploadedFile::fake()->create('soal.pdf', 50, 'application/pdf'),
    ]);

    $assignment = Assignment::query()->firstOrFail();

    $response->assertRedirect(route('assignments.show', $assignment));
    expect($assignment->judul)->toBe('Tugas ERD');
    expect($assignment->attachment_path)->not->toBeNull();
    expect($assignment->attachment_name)->toBe('soal.pdf');
    expect(Storage::disk('local')->exists($assignment->attachment_path))->toBeTrue();
});

test('mahasiswa tidak dapat membuat tugas', function () {
    $mahasiswa = User::factory()->create(['nim' => 'MHS1']);
    $course = buatCourse();
    fakeSiakad($mahasiswa, [], Http::response(['data' => payloadAkses($course, false, true)]));

    $this->loginSebagai($mahasiswa)
        ->post(route('assignments.store', $course->siakad_jadwal_id), [
            'judul' => 'Tugas Liar',
            'max_score' => 100,
        ])
        ->assertForbidden();

    expect(Assignment::count())->toBe(0);
});

test('mahasiswa peserta dapat mengumpulkan dan mengumpul ulang tugas sebelum batas waktu', function () {
    Storage::fake('local');

    $mahasiswa = User::factory()->create(['nim' => 'MHS1']);
    $course = buatCourse();
    $assignment = $course->assignments()->create([
        'judul' => 'Tugas Makalah',
        'due_at' => now()->addDay(),
        'max_score' => 100,
    ]);
    fakeSiakad($mahasiswa, [], Http::response(['data' => payloadAkses($course, false, true)]));

    $this->loginSebagai($mahasiswa)
        ->post(route('assignments.submit', $assignment), [
            'file' => UploadedFile::fake()->create('makalah.pdf', 100, 'application/pdf'),
            'catatan' => 'Versi pertama',
        ])
        ->assertSessionHasNoErrors();

    $submission = AssignmentSubmission::query()->firstOrFail();
    $filePertama = $submission->file_path;
    expect($submission->file_name)->toBe('makalah.pdf');
    expect(Storage::disk('local')->exists($filePertama))->toBeTrue();

    $submission->update([
        'score' => 80,
        'feedback' => 'Sudah dinilai',
        'graded_at' => now(),
    ]);

    $this->loginSebagai($mahasiswa)
        ->post(route('assignments.submit', $assignment), [
            'file' => UploadedFile::fake()->create('makalah-revisi.pdf', 120, 'application/pdf'),
            'catatan' => 'Versi revisi',
        ])
        ->assertSessionHasNoErrors();

    $submission->refresh();
    expect(AssignmentSubmission::count())->toBe(1);
    expect($submission->file_name)->toBe('makalah-revisi.pdf');
    expect($submission->score)->toBeNull();
    expect($submission->feedback)->toBeNull();
    expect($submission->catatan)->toBe('Versi revisi');
    expect(Storage::disk('local')->exists($filePertama))->toBeFalse();
    expect(Storage::disk('local')->exists($submission->file_path))->toBeTrue();
});

test('pengumpulan tugas setelah batas waktu ditolak', function () {
    Storage::fake('local');

    $mahasiswa = User::factory()->create(['nim' => 'MHS1']);
    $course = buatCourse();
    $assignment = $course->assignments()->create([
        'judul' => 'Tugas Terlambat',
        'due_at' => now()->subHour(),
        'max_score' => 100,
    ]);
    fakeSiakad($mahasiswa, [], Http::response(['data' => payloadAkses($course, false, true)]));

    $this->loginSebagai($mahasiswa)
        ->from(route('assignments.show', $assignment))
        ->post(route('assignments.submit', $assignment), [
            'file' => UploadedFile::fake()->create('terlambat.pdf', 50, 'application/pdf'),
        ])
        ->assertRedirect(route('assignments.show', $assignment))
        ->assertSessionHasErrors('file');

    expect(AssignmentSubmission::count())->toBe(0);
});

test('pengguna bukan peserta atau pengelola tidak dapat membuka tugas', function () {
    $user = User::factory()->create();
    $course = buatCourse();
    $assignment = $course->assignments()->create([
        'judul' => 'Tugas Rahasia',
        'max_score' => 100,
    ]);
    fakeSiakad($user, [], Http::response(['message' => 'Anda tidak memiliki akses ke mata kuliah ini.'], 403));

    $this->loginSebagai($user)
        ->get(route('assignments.show', $assignment))
        ->assertForbidden();
});

test('dosen dapat menilai pengumpulan tugas dalam rentang skor', function () {
    $dosen = User::factory()->dosen()->create();
    $mahasiswa = User::factory()->create(['nim' => 'MHS1']);
    $course = buatCourse();
    $assignment = $course->assignments()->create([
        'judul' => 'Tugas Dinilai',
        'max_score' => 50,
    ]);
    $submission = $assignment->submissions()->create([
        'user_id' => $mahasiswa->id,
        'file_path' => 'submissions/tugas.pdf',
        'file_name' => 'tugas.pdf',
        'submitted_at' => now(),
    ]);
    fakeSiakad($dosen, [], Http::response(['data' => payloadAkses($course, true, false)]));

    $this->loginSebagai($dosen)
        ->post(route('submissions.grade', $submission), [
            'score' => 60,
            'feedback' => 'Terlalu tinggi',
        ])
        ->assertSessionHasErrors('score');

    expect($submission->fresh()->score)->toBeNull();

    $this->loginSebagai($dosen)
        ->post(route('submissions.grade', $submission), [
            'score' => 42.5,
            'feedback' => 'Analisis sudah baik.',
        ])
        ->assertSessionHasNoErrors();

    $submission->refresh();
    expect($submission->score)->toBe(42.5);
    expect($submission->feedback)->toBe('Analisis sudah baik.');
    expect($submission->graded_by)->toBe($dosen->id);
    expect($submission->graded_at)->not->toBeNull();
});

test('mahasiswa melihat nilai dan umpan balik tugas yang sudah dinilai', function () {
    $mahasiswa = User::factory()->create(['nim' => 'MHS1']);
    $course = buatCourse();
    $assignment = $course->assignments()->create([
        'judul' => 'Tugas Tampil',
        'max_score' => 100,
    ]);
    $assignment->submissions()->create([
        'user_id' => $mahasiswa->id,
        'file_path' => 'submissions/tugas.pdf',
        'file_name' => 'tugas.pdf',
        'submitted_at' => now(),
        'score' => 85,
        'feedback' => 'Kerja bagus.',
        'graded_at' => now(),
    ]);
    fakeSiakad($mahasiswa, [], Http::response(['data' => payloadAkses($course, false, true)]));

    $this->loginSebagai($mahasiswa)
        ->get(route('assignments.show', $assignment))
        ->assertOk()
        ->assertSee('Tugas Tampil')
        ->assertSee('85.00')
        ->assertSee('Kerja bagus.')
        ->assertSee('Kumpul Ulang');
});

test('dosen dapat memperbarui dan menghapus tugas beserta berkasnya', function () {
    Storage::fake('local');

    $dosen = User::factory()->dosen()->create();
    $mahasiswa = User::factory()->create(['nim' => 'MHS1']);
    $course = buatCourse();
    $assignment = $course->assignments()->create([
        'judul' => 'Tugas Lama',
        'max_score' => 100,
        'attachment_path' => 'assignments/lama.pdf',
        'attachment_name' => 'lama.pdf',
    ]);
    Storage::disk('local')->put('assignments/lama.pdf', 'lampiran');
    $submission = $assignment->submissions()->create([
        'user_id' => $mahasiswa->id,
        'file_path' => 'submissions/tugas.pdf',
        'file_name' => 'tugas.pdf',
        'submitted_at' => now(),
    ]);
    Storage::disk('local')->put('submissions/tugas.pdf', 'pengumpulan');
    fakeSiakad($dosen, [], Http::response(['data' => payloadAkses($course, true, false)]));

    $this->loginSebagai($dosen)
        ->put(route('assignments.update', $assignment), [
            'judul' => 'Tugas Baru',
            'deskripsi' => 'Deskripsi baru',
            'due_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'max_score' => 80,
            'hapus_lampiran' => 1,
        ])
        ->assertSessionHasNoErrors();

    $assignment->refresh();
    expect($assignment->judul)->toBe('Tugas Baru');
    expect($assignment->max_score)->toBe(80.0);
    expect($assignment->attachment_path)->toBeNull();
    expect(Storage::disk('local')->exists('assignments/lama.pdf'))->toBeFalse();

    $this->loginSebagai($dosen)
        ->delete(route('assignments.destroy', $assignment))
        ->assertRedirect(route('courses.show', $course->siakad_jadwal_id));

    expect(Assignment::count())->toBe(0);
    expect(AssignmentSubmission::count())->toBe(0);
    expect(Storage::disk('local')->exists('submissions/tugas.pdf'))->toBeFalse();
});

test('pengguna yang tidak berhak tidak dapat mengunduh berkas pengumpulan', function () {
    Storage::fake('local');

    $mahasiswaLain = User::factory()->create(['nim' => 'MHS2']);
    $pemilik = User::factory()->create(['nim' => 'MHS1']);
    $course = buatCourse();
    $assignment = $course->assignments()->create([
        'judul' => 'Tugas Berkas',
        'max_score' => 100,
    ]);
    $submission = $assignment->submissions()->create([
        'user_id' => $pemilik->id,
        'file_path' => 'submissions/tugas.pdf',
        'file_name' => 'tugas.pdf',
        'submitted_at' => now(),
    ]);
    Storage::disk('local')->put('submissions/tugas.pdf', 'isi berkas');
    fakeSiakad($mahasiswaLain, [], Http::response(['data' => payloadAkses($course, false, true)]));

    $this->loginSebagai($mahasiswaLain)
        ->get(route('submissions.download', $submission))
        ->assertForbidden();
});
