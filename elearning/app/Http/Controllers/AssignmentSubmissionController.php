<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesCourseContext;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AssignmentSubmissionController extends Controller
{
    use ResolvesCourseContext;

    public function store(Request $request, Assignment $assignment): RedirectResponse
    {
        $assignment->loadMissing('course');
        $context = $this->courseContext($request, $assignment->course->siakad_jadwal_id);
        abort_unless($context['is_peserta'], 403, 'Hanya peserta mata kuliah yang dapat mengumpulkan tugas.');

        if ($assignment->sudahLewat()) {
            return back()->withErrors(['file' => 'Batas waktu pengumpulan tugas telah lewat.']);
        }

        $mimes = implode(',', (array) config('elearning.uploads.mimes'));
        $maxKb = (int) config('elearning.uploads.max_kb');

        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:'.$mimes, 'max:'.$maxKb],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $disk = Storage::disk((string) config('elearning.uploads.disk'));
        $file = $request->file('file');
        $path = $file->store('submissions', (string) config('elearning.uploads.disk'));

        if ($path === false) {
            throw ValidationException::withMessages(['file' => 'Berkas gagal diunggah.']);
        }

        $existing = AssignmentSubmission::query()
            ->where('assignment_id', $assignment->id)
            ->where('user_id', $request->user()->id)
            ->first();

        if ($existing && $existing->file_path !== '') {
            $disk->delete($existing->file_path);
        }

        AssignmentSubmission::query()->updateOrCreate(
            [
                'assignment_id' => $assignment->id,
                'user_id' => $request->user()->id,
            ],
            [
                'file_path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'catatan' => $data['catatan'] ?? null,
                'submitted_at' => now(),
                'score' => null,
                'feedback' => null,
                'graded_by' => null,
                'graded_at' => null,
            ],
        );

        return back()->with('status', 'Tugas berhasil dikumpulkan.');
    }

    public function download(Request $request, AssignmentSubmission $submission): BinaryFileResponse
    {
        $submission->loadMissing('assignment.course');
        $context = $this->courseContext($request, $submission->assignment->course->siakad_jadwal_id);

        $pemilik = (int) $submission->user_id === (int) $request->user()->id;
        abort_unless(
            $context['can_manage'] || ($pemilik && $context['is_peserta']),
            403,
            'Anda tidak memiliki akses ke berkas pengumpulan ini.'
        );

        $disk = Storage::disk((string) config('elearning.uploads.disk'));
        abort_unless($disk->exists($submission->file_path), 404, 'Berkas pengumpulan tidak ditemukan.');

        return $disk->download($submission->file_path, $submission->file_name);
    }

    public function grade(Request $request, AssignmentSubmission $submission): RedirectResponse
    {
        $submission->loadMissing('assignment.course');
        $context = $this->courseContext($request, $submission->assignment->course->siakad_jadwal_id);
        abort_unless($context['can_manage'], 403, 'Hanya dosen pengampu yang dapat menilai tugas.');

        $data = $request->validate([
            'score' => ['required', 'numeric', 'min:0', 'max:'.$submission->assignment->max_score],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $submission->update([
            'score' => round((float) $data['score'], 2),
            'feedback' => $data['feedback'] ?? null,
            'graded_by' => $request->user()->id,
            'graded_at' => now(),
        ]);

        return back()->with('status', 'Nilai tugas mahasiswa berhasil disimpan.');
    }
}
