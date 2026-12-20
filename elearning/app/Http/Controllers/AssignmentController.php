<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesCourseContext;
use App\Models\Assignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AssignmentController extends Controller
{
    use ResolvesCourseContext;

    public function store(Request $request, int $jadwal): RedirectResponse
    {
        $context = $this->courseContext($request, $jadwal);
        abort_unless($context['can_manage'], 403, 'Hanya dosen pengampu yang dapat membuat tugas.');

        $data = $this->validated($request);
        $attributes = [
            'created_by' => $request->user()->id,
            'judul' => $data['judul'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'due_at' => $data['due_at'] ?? null,
            'max_score' => $data['max_score'],
        ];

        if ($request->hasFile('attachment')) {
            $attributes += $this->unggahLampiran($request);
        }

        $assignment = $context['course']->assignments()->create($attributes);

        return redirect()->route('assignments.show', $assignment)
            ->with('status', 'Tugas berhasil ditambahkan.');
    }

    public function show(Request $request, Assignment $assignment): View
    {
        $assignment->load(['course', 'creator']);
        $context = $this->courseContext($request, $assignment->course->siakad_jadwal_id);
        abort_unless(
            $context['can_manage'] || $context['is_peserta'],
            403,
            'Anda tidak memiliki akses ke tugas ini.'
        );

        $submissionSaya = null;
        $submissions = collect();

        if ($context['is_peserta']) {
            $submissionSaya = $assignment->submissions()
                ->where('user_id', $request->user()->id)
                ->first();
        }

        if ($context['can_manage']) {
            $submissions = $assignment->submissions()
                ->with('user')
                ->orderBy('submitted_at')
                ->get();
        }

        return view('assignments.show', [
            'assignment' => $assignment,
            'course' => $assignment->course,
            'bisaMengelola' => $context['can_manage'],
            'adalahPeserta' => $context['is_peserta'],
            'submissionSaya' => $submissionSaya,
            'submissions' => $submissions,
        ]);
    }

    public function update(Request $request, Assignment $assignment): RedirectResponse
    {
        $assignment->loadMissing('course');
        $context = $this->courseContext($request, $assignment->course->siakad_jadwal_id);
        abort_unless($context['can_manage'], 403, 'Hanya dosen pengampu yang dapat mengubah tugas.');

        $data = $this->validated($request);
        $attributes = [
            'judul' => $data['judul'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'due_at' => $data['due_at'] ?? null,
            'max_score' => $data['max_score'],
        ];

        if ($request->boolean('hapus_lampiran') && ! $request->hasFile('attachment')) {
            $this->hapusBerkas($assignment->attachment_path);
            $attributes['attachment_path'] = null;
            $attributes['attachment_name'] = null;
        }

        if ($request->hasFile('attachment')) {
            $this->hapusBerkas($assignment->attachment_path);
            $attributes += $this->unggahLampiran($request);
        }

        $assignment->update($attributes);

        return back()->with('status', 'Tugas berhasil diperbarui.');
    }

    public function destroy(Request $request, Assignment $assignment): RedirectResponse
    {
        $assignment->loadMissing('course');
        $context = $this->courseContext($request, $assignment->course->siakad_jadwal_id);
        abort_unless($context['can_manage'], 403, 'Hanya dosen pengampu yang dapat menghapus tugas.');

        $course = $assignment->course;

        foreach ($assignment->submissions()->pluck('file_path') as $filePath) {
            $this->hapusBerkas($filePath);
        }

        $this->hapusBerkas($assignment->attachment_path);
        $assignment->delete();

        return redirect()->route('courses.show', $course->siakad_jadwal_id)
            ->with('status', 'Tugas berhasil dihapus.');
    }

    public function downloadAttachment(Request $request, Assignment $assignment): BinaryFileResponse
    {
        $assignment->loadMissing('course');
        $context = $this->courseContext($request, $assignment->course->siakad_jadwal_id);
        abort_unless(
            $context['can_manage'] || $context['is_peserta'],
            403,
            'Anda tidak memiliki akses ke lampiran tugas ini.'
        );

        $disk = Storage::disk((string) config('elearning.uploads.disk'));
        abort_unless(
            $assignment->attachment_path && $disk->exists($assignment->attachment_path),
            404,
            'Lampiran tugas tidak ditemukan.'
        );

        return $disk->download(
            $assignment->attachment_path,
            $assignment->attachment_name ?: basename($assignment->attachment_path),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $mimes = implode(',', (array) config('elearning.uploads.mimes'));
        $maxKb = (int) config('elearning.uploads.max_kb');

        return $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string'],
            'due_at' => ['nullable', 'date'],
            'max_score' => ['required', 'numeric', 'min:1', 'max:100'],
            'attachment' => ['nullable', 'file', 'mimes:'.$mimes, 'max:'.$maxKb],
            'hapus_lampiran' => ['nullable', 'boolean'],
        ]);
    }

    /**
     * @return array{attachment_path: string, attachment_name: string}
     */
    private function unggahLampiran(Request $request): array
    {
        $file = $request->file('attachment');
        $path = $file->store('assignments', (string) config('elearning.uploads.disk'));

        if ($path === false) {
            throw ValidationException::withMessages([
                'attachment' => 'Lampiran gagal diunggah.',
            ]);
        }

        return [
            'attachment_path' => $path,
            'attachment_name' => $file->getClientOriginalName(),
        ];
    }

    private function hapusBerkas(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk((string) config('elearning.uploads.disk'))->delete($path);
        }
    }
}
