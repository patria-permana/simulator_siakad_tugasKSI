<?php

namespace App\Http\Controllers;

use App\Enums\StatusPengerjaanKuis;
use App\Http\Controllers\Concerns\ResolvesCourseContext;
use App\Models\Quiz;
use App\Services\QuizService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuizController extends Controller
{
    use ResolvesCourseContext;

    public function __construct(private QuizService $quizService) {}

    public function store(Request $request, int $jadwal): RedirectResponse
    {
        $context = $this->courseContext($request, $jadwal);
        abort_unless($context['can_manage'], 403, 'Hanya dosen pengampu yang dapat membuat kuis.');

        $data = $this->validated($request);
        $quiz = $context['course']->quizzes()->create($data + [
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('quizzes.show', $quiz)
            ->with('status', 'Kuis berhasil dibuat. Tambahkan soal kuis.');
    }

    public function show(Request $request, Quiz $quiz): View
    {
        $quiz->load(['course', 'questions.options', 'questions.answers']);
        $context = $this->courseContext($request, $quiz->course->siakad_jadwal_id);
        abort_unless(
            $context['can_manage'] || $context['is_peserta'],
            403,
            'Anda tidak memiliki akses ke kuis ini.'
        );

        $user = $request->user();
        $attemptSaya = null;
        $attempts = collect();

        if ($context['is_peserta']) {
            $attemptSaya = $quiz->attempts()->where('user_id', $user->id)->first();

            if ($attemptSaya && $attemptSaya->status === StatusPengerjaanKuis::SedangDikerjakan
                && ! $this->quizService->masihMengerjakan($attemptSaya)) {
                $attemptSaya = $this->quizService->selesaikan($attemptSaya);
            }
        }

        if ($context['can_manage']) {
            $attempts = $quiz->attempts()->with('user')->orderBy('dimulai_at')->get();
        }

        return view('quizzes.show', [
            'quiz' => $quiz,
            'course' => $quiz->course,
            'bisaMengelola' => $context['can_manage'],
            'adalahPeserta' => $context['is_peserta'],
            'attemptSaya' => $attemptSaya,
            'attempts' => $attempts,
        ]);
    }

    public function update(Request $request, Quiz $quiz): RedirectResponse
    {
        $quiz->loadMissing('course');
        $context = $this->courseContext($request, $quiz->course->siakad_jadwal_id);
        abort_unless($context['can_manage'], 403, 'Hanya dosen pengampu yang dapat mengubah kuis.');

        $quiz->update($this->validated($request));

        return back()->with('status', 'Kuis berhasil diperbarui.');
    }

    public function destroy(Request $request, Quiz $quiz): RedirectResponse
    {
        $quiz->loadMissing('course');
        $context = $this->courseContext($request, $quiz->course->siakad_jadwal_id);
        abort_unless($context['can_manage'], 403, 'Hanya dosen pengampu yang dapat menghapus kuis.');

        if ($quiz->attempts()->exists()) {
            return back()->withErrors([
                'quiz' => 'Kuis sudah memiliki pengerjaan mahasiswa sehingga tidak dapat dihapus.',
            ]);
        }

        $jadwalId = $quiz->course->siakad_jadwal_id;
        $quiz->delete();

        return redirect()->route('courses.show', $jadwalId)
            ->with('status', 'Kuis berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string'],
            'mulai_at' => ['nullable', 'date'],
            'berakhir_at' => ['nullable', 'date', 'after_or_equal:mulai_at'],
            'durasi_menit' => ['required', 'integer', 'min:1', 'max:600'],
        ]);
    }
}
