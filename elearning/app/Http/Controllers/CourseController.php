<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesCourseContext;
use App\Models\AssignmentSubmission;
use App\Models\QuizAttempt;
use App\Services\CourseSynchronizer;
use App\Services\SiakadClient;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourseController extends Controller
{
    use ResolvesCourseContext;

    public function __construct(
        private SiakadClient $client,
        private CourseSynchronizer $synchronizer,
    ) {}

    public function index(Request $request): View
    {
        $payload = $this->client->courses($this->siakadToken($request));
        $items = [];

        foreach ((array) ($payload['data'] ?? []) as $item) {
            if (! is_array($item) || ! isset($item['id_jdwl'])) {
                continue;
            }

            $items[] = [
                'course' => $this->synchronizer->sync($item),
                'meta' => $item,
            ];
        }

        return view('courses.index', [
            'items' => $items,
            'semester' => $payload['semester_aktif'] ?? $request->session()->get('semester_aktif'),
        ]);
    }

    public function show(Request $request, int $jadwal): View
    {
        $context = $this->courseContext($request, $jadwal);
        $course = $context['course'];
        $user = $request->user();

        $assignments = $course->assignments()
            ->withCount('submissions')
            ->orderByRaw('due_at IS NULL')
            ->orderBy('due_at')
            ->orderBy('id')
            ->get();

        $quizzes = $course->quizzes()
            ->withCount(['questions', 'attempts'])
            ->orderByRaw('mulai_at IS NULL')
            ->orderBy('mulai_at')
            ->orderBy('id')
            ->get();

        $submissionsSaya = AssignmentSubmission::query()
            ->where('user_id', $user->id)
            ->whereIn('assignment_id', $assignments->pluck('id'))
            ->get()
            ->keyBy('assignment_id');

        $attemptsSaya = QuizAttempt::query()
            ->where('user_id', $user->id)
            ->whereIn('quiz_id', $quizzes->pluck('id'))
            ->get()
            ->keyBy('quiz_id');

        return view('courses.show', [
            'course' => $course,
            'detail' => $context['detail'],
            'peserta' => $context['detail']['peserta'] ?? [],
            'bisaMengelola' => $context['can_manage'],
            'adalahPeserta' => $context['is_peserta'],
            'assignments' => $assignments,
            'quizzes' => $quizzes,
            'submissionsSaya' => $submissionsSaya,
            'attemptsSaya' => $attemptsSaya,
        ]);
    }
}
