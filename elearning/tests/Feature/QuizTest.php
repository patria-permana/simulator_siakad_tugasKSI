<?php

use App\Enums\StatusPengerjaanKuis;
use App\Enums\TipeSoal;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Support\Facades\Http;

function payloadKuis(Course $course, bool $pengelola, bool $peserta): array
{
    return payloadCourse($course, [
        'can_manage' => $pengelola,
        'is_peserta' => $peserta,
    ]);
}

function buatKuisLengkap(Course $course, array $override = []): array
{
    $quiz = $course->quizzes()->create(array_merge([
        'judul' => 'Kuis Pemrograman',
        'deskripsi' => 'Kerjakan dengan teliti.',
        'durasi_menit' => 30,
    ], $override));

    $pg = $quiz->questions()->create([
        'pertanyaan' => 'Apa output dari 1 + 1?',
        'tipe' => TipeSoal::PilihanGanda,
        'bobot' => 5,
        'urutan' => 1,
    ]);
    $benar = $pg->options()->create(['label' => 'A', 'teks' => '2', 'is_benar' => true]);
    $salah = $pg->options()->create(['label' => 'B', 'teks' => '3', 'is_benar' => false]);

    $pgSalah = $quiz->questions()->create([
        'pertanyaan' => 'Apa tipe data untuk teks?',
        'tipe' => TipeSoal::PilihanGanda,
        'bobot' => 5,
        'urutan' => 2,
    ]);
    $pgSalah->options()->create(['label' => 'A', 'teks' => 'Integer', 'is_benar' => false]);
    $pgSalahBenar = $pgSalah->options()->create(['label' => 'B', 'teks' => 'String', 'is_benar' => true]);

    $essay = $quiz->questions()->create([
        'pertanyaan' => 'Jelaskan konsep rekursi.',
        'tipe' => TipeSoal::Essay,
        'bobot' => 10,
        'urutan' => 3,
    ]);

    return [
        'quiz' => $quiz,
        'pg' => $pg,
        'benar' => $benar,
        'salah' => $salah,
        'pgSalah' => $pgSalah,
        'pgSalahBenar' => $pgSalahBenar,
        'essay' => $essay,
    ];
}

test('dosen dapat membuat kuis, soal pilihan ganda, dan soal essay', function () {
    $dosen = User::factory()->dosen()->create();
    $course = buatCourse();
    fakeSiakad($dosen, [], Http::response(['data' => payloadKuis($course, true, false)]));

    $this->loginSebagai($dosen)
        ->post(route('quizzes.store', $course->siakad_jadwal_id), [
            'judul' => 'Kuis Pertama',
            'deskripsi' => 'Kuis dasar',
            'durasi_menit' => 45,
        ])
        ->assertSessionHasNoErrors();

    $quiz = Quiz::query()->firstOrFail();
    expect($quiz->judul)->toBe('Kuis Pertama');
    expect($quiz->durasi_menit)->toBe(45);
    expect($quiz->created_by)->toBe($dosen->id);

    $this->loginSebagai($dosen)
        ->post(route('quiz-questions.store', $quiz), [
            'pertanyaan' => 'Ibu kota Indonesia?',
            'tipe' => TipeSoal::PilihanGanda->value,
            'bobot' => 5,
            'opsi' => [
                ['teks' => 'Bandung'],
                ['teks' => 'Jakarta'],
            ],
            'benar_index' => 1,
        ])
        ->assertSessionHasNoErrors();

    $pg = $quiz->questions()->with('options')->firstOrFail();
    expect($pg->tipe)->toBe(TipeSoal::PilihanGanda);
    expect($pg->options)->toHaveCount(2);
    expect($pg->options->firstWhere('label', 'A')->is_benar)->toBeFalse();
    expect($pg->options->firstWhere('label', 'B')->is_benar)->toBeTrue();

    $this->loginSebagai($dosen)
        ->post(route('quiz-questions.store', $quiz), [
            'pertanyaan' => 'Jelaskan fotosintesis.',
            'tipe' => TipeSoal::Essay->value,
            'bobot' => 15,
            'urutan' => 2,
        ])
        ->assertSessionHasNoErrors();

    $essay = $quiz->questions()->where('tipe', TipeSoal::Essay)->firstOrFail();
    expect($essay->bobot)->toBe(15.0);
    expect($essay->options()->count())->toBe(0);
    expect($quiz->questions()->count())->toBe(2);
});

test('soal pilihan ganda wajib memiliki tepat satu jawaban benar', function () {
    $dosen = User::factory()->dosen()->create();
    $course = buatCourse();
    $quiz = $course->quizzes()->create(['judul' => 'Kuis Validasi', 'durasi_menit' => 20]);
    fakeSiakad($dosen, [], Http::response(['data' => payloadKuis($course, true, false)]));

    $this->loginSebagai($dosen)
        ->from(route('quizzes.show', $quiz))
        ->post(route('quiz-questions.store', $quiz), [
            'pertanyaan' => 'Tanpa jawaban benar',
            'tipe' => TipeSoal::PilihanGanda->value,
            'bobot' => 5,
            'opsi' => [
                ['teks' => 'A'],
                ['teks' => 'B'],
            ],
        ])
        ->assertSessionHasErrors('opsi');

    $this->loginSebagai($dosen)
        ->from(route('quizzes.show', $quiz))
        ->post(route('quiz-questions.store', $quiz), [
            'pertanyaan' => 'Dua jawaban benar',
            'tipe' => TipeSoal::PilihanGanda->value,
            'bobot' => 5,
            'opsi' => [
                ['teks' => 'A', 'is_benar' => 1],
                ['teks' => 'B', 'is_benar' => 1],
            ],
        ])
        ->assertSessionHasErrors('opsi');

    expect(QuizQuestion::count())->toBe(0);
});

test('mahasiswa tidak dapat membuat kuis atau menambah soal', function () {
    $mahasiswa = User::factory()->create(['nim' => 'MHS1']);
    $course = buatCourse();
    $quiz = $course->quizzes()->create(['judul' => 'Kuis Dosen', 'durasi_menit' => 20]);
    fakeSiakad($mahasiswa, [], Http::response(['data' => payloadKuis($course, false, true)]));

    $this->loginSebagai($mahasiswa)
        ->post(route('quizzes.store', $course->siakad_jadwal_id), [
            'judul' => 'Kuis Liar',
            'durasi_menit' => 10,
        ])
        ->assertForbidden();

    $this->loginSebagai($mahasiswa)
        ->post(route('quiz-questions.store', $quiz), [
            'pertanyaan' => 'Soal liar',
            'tipe' => TipeSoal::Essay->value,
            'bobot' => 5,
        ])
        ->assertForbidden();

    expect(Quiz::count())->toBe(1);
    expect(QuizQuestion::count())->toBe(0);
});

test('mahasiswa mengerjakan kuis: pilihan ganda dinilai otomatis dan essay menunggu penilaian', function () {
    $mahasiswa = User::factory()->create(['nim' => 'MHS1']);
    $course = buatCourse();
    $data = buatKuisLengkap($course);
    $quiz = $data['quiz'];
    fakeSiakad($mahasiswa, [], Http::response(['data' => payloadKuis($course, false, true)]));

    $this->loginSebagai($mahasiswa)
        ->post(route('quiz-attempts.start', $quiz))
        ->assertRedirect();

    $attempt = QuizAttempt::query()->firstOrFail();
    expect($attempt->status)->toBe(StatusPengerjaanKuis::SedangDikerjakan);

    $this->loginSebagai($mahasiswa)
        ->get(route('quiz-attempts.show', $attempt))
        ->assertOk()
        ->assertSee('Kuis Pemrograman')
        ->assertSee('Apa output dari 1 + 1?')
        ->assertSee('Sisa Waktu');

    $this->loginSebagai($mahasiswa)
        ->post(route('quiz-attempts.submit', $attempt), [
            'jawaban' => [
                $data['pg']->id => ['option_id' => $data['benar']->id],
                $data['pgSalah']->id => ['option_id' => $data['pgSalah']->options()->where('is_benar', false)->first()->id],
                $data['essay']->id => ['jawaban_essay' => 'Fungsi yang memanggil dirinya sendiri.'],
            ],
        ])
        ->assertRedirect(route('quiz-attempts.show', $attempt));

    $attempt->refresh();
    expect($attempt->status)->toBe(StatusPengerjaanKuis::Selesai);
    expect($attempt->skor)->toBeNull();

    $jawabanPg = QuizAnswer::where('attempt_id', $attempt->id)->where('question_id', $data['pg']->id)->firstOrFail();
    expect($jawabanPg->is_benar)->toBeTrue();
    expect($jawabanPg->skor)->toBe(5.0);

    $jawabanPgSalah = QuizAnswer::where('attempt_id', $attempt->id)->where('question_id', $data['pgSalah']->id)->firstOrFail();
    expect($jawabanPgSalah->is_benar)->toBeFalse();
    expect($jawabanPgSalah->skor)->toBe(0.0);

    $jawabanEssay = QuizAnswer::where('attempt_id', $attempt->id)->where('question_id', $data['essay']->id)->firstOrFail();
    expect($jawabanEssay->jawaban_essay)->toBe('Fungsi yang memanggil dirinya sendiri.');
    expect($jawabanEssay->skor)->toBeNull();

    $this->loginSebagai($mahasiswa)
        ->get(route('quiz-attempts.show', $attempt))
        ->assertOk()
        ->assertSee('Skor akhir belum tersedia')
        ->assertSee('Fungsi yang memanggil dirinya sendiri.');
});

test('dosen menilai essay dan skor akhir kuis dihitung ulang dengan nilai huruf', function () {
    $dosen = User::factory()->dosen()->create();
    $mahasiswa = User::factory()->create(['nim' => 'MHS1']);
    $course = buatCourse();
    $quiz = $course->quizzes()->create(['judul' => 'Kuis Essay', 'durasi_menit' => 30]);
    $pg = $quiz->questions()->create([
        'pertanyaan' => 'Soal PG',
        'tipe' => TipeSoal::PilihanGanda,
        'bobot' => 5,
        'urutan' => 1,
    ]);
    $essay = $quiz->questions()->create([
        'pertanyaan' => 'Soal Essay',
        'tipe' => TipeSoal::Essay,
        'bobot' => 15,
        'urutan' => 2,
    ]);
    $attempt = $quiz->attempts()->create([
        'user_id' => $mahasiswa->id,
        'dimulai_at' => now()->subHour(),
        'selesai_at' => now(),
        'status' => StatusPengerjaanKuis::Selesai,
    ]);
    $attempt->answers()->create([
        'question_id' => $pg->id,
        'is_benar' => true,
        'skor' => 5,
    ]);
    $jawabanEssay = $attempt->answers()->create([
        'question_id' => $essay->id,
        'jawaban_essay' => 'Jawaban essay mahasiswa.',
        'skor' => null,
    ]);
    fakeSiakad($dosen, [], Http::response(['data' => payloadKuis($course, true, false)]));

    $this->loginSebagai($dosen)
        ->post(route('quiz-attempts.grade-answer', [$attempt, $jawabanEssay]), [
            'skor' => 20,
        ])
        ->assertSessionHasErrors('skor');

    $this->loginSebagai($dosen)
        ->post(route('quiz-attempts.grade-answer', [$attempt, $jawabanEssay]), [
            'skor' => 12,
        ])
        ->assertSessionHasNoErrors();

    expect($jawabanEssay->fresh()->skor)->toBe(12.0);
    $attempt->refresh();
    expect($attempt->status)->toBe(StatusPengerjaanKuis::Dinilai);
    expect($attempt->skor)->toBe(85.0);

    $this->loginSebagai($dosen)
        ->get(route('quiz-attempts.show', $attempt))
        ->assertOk()
        ->assertSee('Nilai A')
        ->assertSee('85.00')
        ->assertSee('Penilaian Manual Skor Akhir');
});

test('dosen dapat memberi skor akhir manual', function () {
    $dosen = User::factory()->dosen()->create();
    $mahasiswa = User::factory()->create(['nim' => 'MHS1']);
    $course = buatCourse();
    $quiz = $course->quizzes()->create(['judul' => 'Kuis Manual', 'durasi_menit' => 30]);
    $question = $quiz->questions()->create([
        'pertanyaan' => 'Soal Essay',
        'tipe' => TipeSoal::Essay,
        'bobot' => 10,
    ]);
    $attempt = $quiz->attempts()->create([
        'user_id' => $mahasiswa->id,
        'dimulai_at' => now()->subHour(),
        'selesai_at' => now(),
        'status' => StatusPengerjaanKuis::Selesai,
    ]);
    $attempt->answers()->create([
        'question_id' => $question->id,
        'jawaban_essay' => 'Jawaban.',
        'skor' => null,
    ]);
    fakeSiakad($dosen, [], Http::response(['data' => payloadKuis($course, true, false)]));

    $this->loginSebagai($dosen)
        ->post(route('quiz-attempts.manual-grade', $attempt), ['skor' => 90])
        ->assertSessionHasNoErrors();

    $attempt->refresh();
    expect($attempt->status)->toBe(StatusPengerjaanKuis::Dinilai);
    expect($attempt->skor)->toBe(90.0);
});

test('kuis hanya dapat dimulai dalam rentang waktu yang ditentukan', function () {
    $mahasiswa = User::factory()->create(['nim' => 'MHS1']);
    $course = buatCourse();
    $quizBelum = $course->quizzes()->create([
        'judul' => 'Kuis Mendatang',
        'mulai_at' => now()->addHour(),
        'durasi_menit' => 30,
    ]);
    $quizBelum->questions()->create([
        'pertanyaan' => 'Soal',
        'tipe' => TipeSoal::Essay,
        'bobot' => 5,
    ]);
    $quizLewat = $course->quizzes()->create([
        'judul' => 'Kuis Lewat',
        'berakhir_at' => now()->subMinute(),
        'durasi_menit' => 30,
    ]);
    $quizLewat->questions()->create([
        'pertanyaan' => 'Soal',
        'tipe' => TipeSoal::Essay,
        'bobot' => 5,
    ]);
    fakeSiakad($mahasiswa, [], Http::response(['data' => payloadKuis($course, false, true)]));

    $this->loginSebagai($mahasiswa)
        ->from(route('quizzes.show', $quizBelum))
        ->post(route('quiz-attempts.start', $quizBelum))
        ->assertSessionHasErrors('quiz');

    $this->loginSebagai($mahasiswa)
        ->from(route('quizzes.show', $quizLewat))
        ->post(route('quiz-attempts.start', $quizLewat))
        ->assertSessionHasErrors('quiz');

    expect(QuizAttempt::count())->toBe(0);
});

test('pengerjaan kuis yang melewati batas waktu diselesaikan otomatis saat dibuka', function () {
    $mahasiswa = User::factory()->create(['nim' => 'MHS1']);
    $course = buatCourse();
    $quiz = $course->quizzes()->create(['judul' => 'Kuis Expired', 'durasi_menit' => 30]);
    $quiz->questions()->create([
        'pertanyaan' => 'Soal PG',
        'tipe' => TipeSoal::PilihanGanda,
        'bobot' => 5,
    ]);
    $attempt = $quiz->attempts()->create([
        'user_id' => $mahasiswa->id,
        'dimulai_at' => now()->subHours(2),
        'status' => StatusPengerjaanKuis::SedangDikerjakan,
    ]);
    fakeSiakad($mahasiswa, [], Http::response(['data' => payloadKuis($course, false, true)]));

    $this->loginSebagai($mahasiswa)
        ->get(route('quiz-attempts.show', $attempt))
        ->assertOk()
        ->assertSee('Kuis Expired');

    $attempt->refresh();
    expect($attempt->status)->toBe(StatusPengerjaanKuis::Dinilai);
    expect($attempt->skor)->toBe(0.0);
    expect($attempt->selesai_at)->not->toBeNull();
});

test('mahasiswa lain tidak dapat membuka atau mengumpulkan pengerjaan kuis milik orang lain', function () {
    $pemilik = User::factory()->create(['nim' => 'MHS1']);
    $mahasiswaLain = User::factory()->create(['nim' => 'MHS2']);
    $course = buatCourse();
    $quiz = $course->quizzes()->create(['judul' => 'Kuis Privat', 'durasi_menit' => 30]);
    $attempt = $quiz->attempts()->create([
        'user_id' => $pemilik->id,
        'dimulai_at' => now(),
        'status' => StatusPengerjaanKuis::SedangDikerjakan,
    ]);
    fakeSiakad($mahasiswaLain, [], Http::response(['data' => payloadKuis($course, false, true)]));

    $this->loginSebagai($mahasiswaLain)
        ->get(route('quiz-attempts.show', $attempt))
        ->assertForbidden();

    $this->loginSebagai($mahasiswaLain)
        ->post(route('quiz-attempts.submit', $attempt), ['jawaban' => []])
        ->assertForbidden();
});

test('soal yang sudah memiliki jawaban tidak dapat dihapus', function () {
    $dosen = User::factory()->dosen()->create();
    $mahasiswa = User::factory()->create(['nim' => 'MHS1']);
    $course = buatCourse();
    $quiz = $course->quizzes()->create(['judul' => 'Kuis Hapus Soal', 'durasi_menit' => 30]);
    $question = $quiz->questions()->create([
        'pertanyaan' => 'Soal Terjawab',
        'tipe' => TipeSoal::Essay,
        'bobot' => 5,
    ]);
    $attempt = $quiz->attempts()->create([
        'user_id' => $mahasiswa->id,
        'dimulai_at' => now()->subHour(),
        'selesai_at' => now(),
        'status' => StatusPengerjaanKuis::Selesai,
    ]);
    $attempt->answers()->create([
        'question_id' => $question->id,
        'jawaban_essay' => 'Jawaban.',
    ]);
    fakeSiakad($dosen, [], Http::response(['data' => payloadKuis($course, true, false)]));

    $this->loginSebagai($dosen)
        ->from(route('quizzes.show', $quiz))
        ->delete(route('quiz-questions.destroy', $question))
        ->assertSessionHasErrors('soal');

    expect(QuizQuestion::count())->toBe(1);
});

test('kuis yang sudah memiliki pengerjaan tidak dapat dihapus, kuis kosong dapat dihapus', function () {
    $dosen = User::factory()->dosen()->create();
    $mahasiswa = User::factory()->create(['nim' => 'MHS1']);
    $course = buatCourse();
    $quizTerpakai = $course->quizzes()->create(['judul' => 'Kuis Terpakai', 'durasi_menit' => 30]);
    $quizTerpakai->attempts()->create([
        'user_id' => $mahasiswa->id,
        'dimulai_at' => now(),
        'status' => StatusPengerjaanKuis::SedangDikerjakan,
    ]);
    $quizKosong = $course->quizzes()->create(['judul' => 'Kuis Kosong', 'durasi_menit' => 30]);
    fakeSiakad($dosen, [], Http::response(['data' => payloadKuis($course, true, false)]));

    $this->loginSebagai($dosen)
        ->from(route('quizzes.show', $quizTerpakai))
        ->delete(route('quizzes.destroy', $quizTerpakai))
        ->assertSessionHasErrors('quiz');

    expect(Quiz::whereKey($quizTerpakai->id)->exists())->toBeTrue();

    $this->loginSebagai($dosen)
        ->delete(route('quizzes.destroy', $quizKosong))
        ->assertRedirect(route('courses.show', $course->siakad_jadwal_id));

    expect(Quiz::whereKey($quizKosong->id)->exists())->toBeFalse();
});

test('pengguna bukan peserta tidak dapat memulai kuis', function () {
    $user = User::factory()->create();
    $course = buatCourse();
    $quiz = $course->quizzes()->create(['judul' => 'Kuis Terbuka', 'durasi_menit' => 30]);
    $quiz->questions()->create([
        'pertanyaan' => 'Soal',
        'tipe' => TipeSoal::Essay,
        'bobot' => 5,
    ]);
    fakeSiakad($user, [], Http::response(['data' => payloadKuis($course, false, false)]));

    $this->loginSebagai($user)
        ->post(route('quiz-attempts.start', $quiz))
        ->assertForbidden();

    expect(QuizAttempt::count())->toBe(0);
});
