<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesCourseContext;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\QuizAttempt;
use App\Services\CourseSynchronizer;
use App\Services\SiakadClient;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use ResolvesCourseContext;

    public function __construct(
        private SiakadClient $client,
        private CourseSynchronizer $synchronizer,
    ) {}

    public function index(Request $request): View
    {
        $payload = $this->client->courses($this->siakadToken($request));
        $daftar = $payload['data'] ?? [];
        $items = [];

        foreach ((array) $daftar as $item) {
            if (! is_array($item) || ! isset($item['id_jdwl'])) {
                continue;
            }

            $course = $this->synchronizer->sync($item);
            $items[] = [
                'course' => $course,
                'meta' => $item,
            ];
        }

        $courseIds = collect($items)->pluck('course.id')->all();
        $user = $request->user();

        $jumlahTugas = 0;
        $jumlahKuis = 0;
        $tugasBelumDikumpulkan = 0;

        if ($courseIds !== []) {
            $courses = Course::query()
                ->whereIn('id', $courseIds)
                ->withCount(['assignments', 'quizzes'])
                ->get()
                ->keyBy('id');

            foreach ($courseIds as $courseId) {
                $jumlahTugas += (int) ($courses[$courseId]?->assignments_count ?? 0);
                $jumlahKuis += (int) ($courses[$courseId]?->quizzes_count ?? 0);
            }

            $pesertaCourseIds = collect($items)
                ->filter(fn (array $item): bool => (bool) ($item['meta']['is_peserta'] ?? false))
                ->pluck('course.id')
                ->all();

            if ($pesertaCourseIds !== []) {
                $submissionIds = AssignmentSubmission::query()
                    ->where('user_id', $user->id)
                    ->pluck('assignment_id')
                    ->all();

                $tugasBelumDikumpulkan = Course::query()
                    ->whereIn('id', $pesertaCourseIds)
                    ->withCount([
                        'assignments as belum_dikumpulkan_count' => fn ($query) => $query
                            ->whereDoesntHave('submissions', fn ($submission) => $submission->where('user_id', $user->id)),
                    ])
                    ->get()
                    ->sum('belum_dikumpulkan_count');
            }
        }

        $attemptAktif = QuizAttempt::query()
            ->where('user_id', $user->id)
            ->where('status', 'Sedang Dikerjakan')
            ->count();

        return view('dashboard', [
            'items' => $items,
            'semester' => $payload['semester_aktif'] ?? $request->session()->get('semester_aktif'),
            'jumlahTugas' => $jumlahTugas,
            'jumlahKuis' => $jumlahKuis,
            'tugasBelumDikumpulkan' => (int) $tugasBelumDikumpulkan,
            'attemptAktif' => $attemptAktif,
        ]);
    }
}
