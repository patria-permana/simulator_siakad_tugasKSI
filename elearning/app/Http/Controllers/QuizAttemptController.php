<?php

namespace App\Http\Controllers;

use App\Enums\StatusPengerjaanKuis;
use App\Enums\TipeSoal;
use App\Http\Controllers\Concerns\ResolvesCourseContext;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Services\QuizService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuizAttemptController extends Controller
{
    use ResolvesCourseContext;

    public function __construct(private QuizService $quizService) {}

    public function start(Request $request, Quiz $quiz): RedirectResponse
    {
        $quiz->loadMissing('course');
        $context = $this->courseContext($request, $quiz->course->siakad_jadwal_id);
        abort_unless($context['is_peserta'], 403, 'Hanya peserta mata kuliah yang dapat mengerjakan kuis.');

        if (! $quiz->questions()->exists()) {
            return back()->withErrors(['quiz' => 'Kuis belum memiliki soal.']);
        }

        if (! $quiz->sudahDimulai()) {
            return back()->withErrors(['quiz' => 'Kuis belum dimulai.']);
        }

        if ($quiz->sudahBerakhir()) {
            return back()->withErrors(['quiz' => 'Kuis sudah berakhir.']);
        }

        $attempt = $this->quizService->mulai($quiz, $request->user());

        if ($attempt->status !== StatusPengerjaanKuis::SedangDikerjakan) {
            return redirect()->route('quiz-attempts.show', $attempt)
                ->with('status', 'Anda sudah menyelesaikan kuis ini.');
        }

        return redirect()->route('quiz-attempts.show', $attempt);
    }

    public function show(Request $request, QuizAttempt $attempt): View
    {
        $attempt->load(['quiz.course', 'quiz.questions.options', 'answers']);
        $context = $this->courseContext($request, $attempt->quiz->course->siakad_jadwal_id);
        $pemilik = (int) $attempt->user_id === (int) $request->user()->id;
        abort_unless(
            $pemilik || $context['can_manage'],
            403,
            'Anda tidak memiliki akses ke pengerjaan kuis ini.'
        );

        if ($pemilik && $attempt->status === StatusPengerjaanKuis::SedangDikerjakan
            && ! $this->quizService->masihMengerjakan($attempt)) {
            $attempt = $this->quizService->selesaikan($attempt);
            $attempt->load(['quiz.course', 'quiz.questions.options', 'answers', 'user']);
        }

        $jawaban = $attempt->answers->keyBy('question_id');

        if ($pemilik && $attempt->status === StatusPengerjaanKuis::SedangDikerjakan) {
            return view('quiz-attempts.take', [
                'attempt' => $attempt,
                'quiz' => $attempt->quiz,
                'jawaban' => $jawaban,
                'batasWaktu' => $this->quizService->batasWaktu($attempt),
            ]);
        }

        $attempt->loadMissing('user');

        return view('quiz-attempts.result', [
            'attempt' => $attempt,
            'quiz' => $attempt->quiz,
            'jawaban' => $jawaban,
            'pemilik' => $pemilik,
            'bisaMenilai' => $context['can_manage'],
            'nilaiHuruf' => $attempt->skor !== null
                ? $this->quizService->nilaiHuruf((float) $attempt->skor)
                : null,
        ]);
    }

    public function submit(Request $request, QuizAttempt $attempt): RedirectResponse
    {
        $attempt->loadMissing('quiz.course');
        $context = $this->courseContext($request, $attempt->quiz->course->siakad_jadwal_id);
        $pemilik = (int) $attempt->user_id === (int) $request->user()->id;
        abort_unless(
            $pemilik && $context['is_peserta'],
            403,
            'Hanya peserta yang dapat mengumpulkan kuis ini.'
        );

        if ($attempt->status !== StatusPengerjaanKuis::SedangDikerjakan) {
            return redirect()->route('quiz-attempts.show', $attempt);
        }

        $data = $request->validate([
            'jawaban' => ['nullable', 'array'],
        ]);

        $this->quizService->simpanJawaban($attempt, $data['jawaban'] ?? []);
        $this->quizService->selesaikan($attempt->refresh());

        return redirect()->route('quiz-attempts.show', $attempt)
            ->with('status', 'Kuis selesai. Jawaban Anda telah tersimpan.');
    }

    public function gradeEssay(Request $request, QuizAttempt $attempt, QuizAnswer $answer): RedirectResponse
    {
        abort_unless((int) $answer->attempt_id === (int) $attempt->id, 404);

        $attempt->loadMissing('quiz.course');
        $answer->loadMissing('question');
        abort_unless(
            $answer->question->tipe === TipeSoal::Essay,
            404,
            'Hanya jawaban essay yang dapat dinilai manual.'
        );

        $context = $this->courseContext($request, $attempt->quiz->course->siakad_jadwal_id);
        abort_unless($context['can_manage'], 403, 'Hanya dosen pengampu yang dapat menilai kuis.');

        if ($attempt->status === StatusPengerjaanKuis::SedangDikerjakan) {
            return back()->withErrors(['skor' => 'Kuis masih dikerjakan oleh mahasiswa.']);
        }

        $data = $request->validate([
            'skor' => ['required', 'numeric', 'min:0', 'max:'.$answer->question->bobot],
        ]);

        $skor = round((float) $data['skor'], 2);

        $answer->update([
            'skor' => $skor,
            'is_benar' => $skor >= ((float) $answer->question->bobot / 2),
        ]);

        $this->quizService->hitungUlangSkor($attempt->refresh());

        return back()->with('status', 'Skor jawaban essay berhasil disimpan.');
    }

    public function gradeManual(Request $request, QuizAttempt $attempt): RedirectResponse
    {
        $attempt->loadMissing('quiz.course');
        $context = $this->courseContext($request, $attempt->quiz->course->siakad_jadwal_id);
        abort_unless($context['can_manage'], 403, 'Hanya dosen pengampu yang dapat menilai kuis.');

        if ($attempt->status === StatusPengerjaanKuis::SedangDikerjakan) {
            return back()->withErrors(['skor' => 'Kuis masih dikerjakan oleh mahasiswa.']);
        }

        $data = $request->validate([
            'skor' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $attempt->update([
            'skor' => round((float) $data['skor'], 2),
            'status' => StatusPengerjaanKuis::Dinilai,
            'selesai_at' => $attempt->selesai_at ?? now(),
        ]);

        return back()->with('status', 'Skor akhir kuis berhasil disimpan.');
    }
}
