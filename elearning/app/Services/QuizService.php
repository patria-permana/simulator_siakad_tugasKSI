<?php

namespace App\Services;

use App\Enums\StatusPengerjaanKuis;
use App\Enums\TipeSoal;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class QuizService
{
    public function mulai(Quiz $quiz, User $user): QuizAttempt
    {
        $attempt = QuizAttempt::query()->firstOrCreate(
            ['quiz_id' => $quiz->id, 'user_id' => $user->id],
            [
                'dimulai_at' => now(),
                'status' => StatusPengerjaanKuis::SedangDikerjakan,
            ],
        );

        return $attempt->load('quiz');
    }

    public function batasWaktu(QuizAttempt $attempt): ?Carbon
    {
        $attempt->loadMissing('quiz');

        return $attempt->batasWaktu();
    }

    public function masihMengerjakan(QuizAttempt $attempt): bool
    {
        $attempt->loadMissing('quiz');

        return $attempt->masihMengerjakan();
    }

    /**
     * Simpan jawaban tanpa menyelesaikan pengerjaan.
     *
     * @param  array<int|string, mixed>  $jawabanInput
     */
    public function simpanJawaban(QuizAttempt $attempt, array $jawabanInput): void
    {
        $attempt->loadMissing('quiz.questions.options');

        foreach ($attempt->quiz->questions as $question) {
            $input = $jawabanInput[$question->id] ?? null;

            if (! is_array($input)) {
                continue;
            }

            if ($question->tipe === TipeSoal::PilihanGanda) {
                if (! array_key_exists('option_id', $input) || $input['option_id'] === null || $input['option_id'] === '') {
                    continue;
                }

                $option = $question->options->firstWhere('id', (int) $input['option_id']);

                if (! $option) {
                    throw ValidationException::withMessages([
                        'jawaban' => 'Opsi jawaban tidak valid untuk soal nomor '.$question->urutan.'.',
                    ]);
                }

                QuizAnswer::updateOrCreate(
                    ['attempt_id' => $attempt->id, 'question_id' => $question->id],
                    [
                        'option_id' => $option->id,
                        'jawaban_essay' => null,
                        'is_benar' => $option->is_benar,
                        'skor' => $option->is_benar ? $question->bobot : 0,
                    ],
                );

                continue;
            }

            if (! array_key_exists('jawaban_essay', $input)) {
                continue;
            }

            $essay = trim((string) ($input['jawaban_essay'] ?? ''));

            QuizAnswer::updateOrCreate(
                ['attempt_id' => $attempt->id, 'question_id' => $question->id],
                [
                    'option_id' => null,
                    'jawaban_essay' => $essay === '' ? null : $essay,
                    'is_benar' => null,
                    'skor' => null,
                ],
            );
        }
    }

    public function selesaikan(QuizAttempt $attempt): QuizAttempt
    {
        if ($attempt->status !== StatusPengerjaanKuis::SedangDikerjakan) {
            return $attempt;
        }

        $attempt->loadMissing('quiz.questions');

        foreach ($attempt->quiz->questions->where('tipe', TipeSoal::Essay) as $question) {
            QuizAnswer::query()->firstOrCreate(
                ['attempt_id' => $attempt->id, 'question_id' => $question->id],
                [
                    'option_id' => null,
                    'jawaban_essay' => null,
                    'is_benar' => null,
                    'skor' => null,
                ],
            );
        }

        $attempt->update([
            'selesai_at' => now(),
            'status' => StatusPengerjaanKuis::Selesai,
        ]);

        return $this->hitungUlangSkor($attempt->refresh());
    }

    /**
     * Hitung ulang skor akhir dari seluruh jawaban. Jika masih ada essay yang
     * belum dinilai, status tetap Selesai tanpa skor akhir.
     */
    public function hitungUlangSkor(QuizAttempt $attempt): QuizAttempt
    {
        $attempt->load(['quiz.questions', 'answers']);

        $totalBobot = (float) $attempt->quiz->questions->sum('bobot');

        $adaEssayBelumDinilai = $attempt->quiz->questions
            ->where('tipe', TipeSoal::Essay)
            ->contains(function (QuizQuestion $question) use ($attempt): bool {
                $jawaban = $attempt->answers->firstWhere('question_id', $question->id);

                return $jawaban === null || $jawaban->skor === null;
            });

        if ($adaEssayBelumDinilai) {
            $attempt->update(['skor' => null, 'status' => StatusPengerjaanKuis::Selesai]);

            return $attempt->refresh();
        }

        $totalSkor = (float) $attempt->answers->sum(fn (QuizAnswer $jawaban): float => (float) ($jawaban->skor ?? 0));
        $skorAkhir = $totalBobot > 0 ? round(($totalSkor / $totalBobot) * 100, 2) : 0.0;

        $attempt->update([
            'skor' => $skorAkhir,
            'status' => StatusPengerjaanKuis::Dinilai,
        ]);

        return $attempt->refresh();
    }

    public function nilaiHuruf(float $skor): string
    {
        foreach ((array) config('elearning.nilai.skala', []) as $skala) {
            if ($skor >= (float) $skala['min']) {
                return (string) $skala['huruf'];
            }
        }

        return 'E';
    }
}
