<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SemesterController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(): View
    {
        $semester = Semester::query()->withCount(['jadwal', 'kalender'])->orderByDesc('id_semester')->get();

        return view('master.semester.index', compact('semester'));
    }

    public function create(): View
    {
        return view('master.semester.form', ['item' => new Semester]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['is_active'] = false;
        $semester = Semester::create($data);
        $this->audit->log('semester_dibuat', $semester, $data, $request->user());

        return redirect()->route('master.semester.index')->with('status', 'Semester berhasil ditambahkan.');
    }

    public function edit(Semester $semester): View
    {
        return view('master.semester.form', ['item' => $semester]);
    }

    public function update(Request $request, Semester $semester): RedirectResponse
    {
        $data = $this->validated($request, $semester);
        $semester->update(['kode_periode' => $data['kode_periode'], 'nama_semester' => $data['nama_semester']]);
        $this->audit->log('semester_diperbarui', $semester, $data, $request->user());

        return redirect()->route('master.semester.index')->with('status', 'Semester berhasil diperbarui.');
    }

    public function activate(Request $request, Semester $semester): RedirectResponse
    {
        DB::transaction(function () use ($semester, $request): void {
            Semester::query()->where('is_active', true)->update(['is_active' => false]);
            $semester->update(['is_active' => true]);
            $this->audit->log('semester_diaktifkan', $semester, ['kode_periode' => $semester->kode_periode], $request->user());
        });

        return redirect()->route('master.semester.index')->with('status', 'Semester '.$semester->nama_semester.' kini aktif.');
    }

    public function destroy(Request $request, Semester $semester): RedirectResponse
    {
        if ($semester->is_active) {
            return back()->withErrors(['semester' => 'Semester aktif tidak dapat dihapus.']);
        }

        if ($semester->jadwal()->exists() || $semester->krs()->exists() || $semester->kalender()->exists() || $semester->tagihan()->exists()) {
            return back()->withErrors(['semester' => 'Semester masih memiliki data terkait sehingga tidak dapat dihapus.']);
        }

        $nama = $semester->nama_semester;
        $semester->delete();
        $this->audit->log('semester_dihapus', null, ['nama_semester' => $nama], $request->user());

        return redirect()->route('master.semester.index')->with('status', 'Semester berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Semester $semester = null): array
    {
        return $request->validate([
            'kode_periode' => ['required', 'string', 'max:10', Rule::unique('semester', 'kode_periode')->ignore($semester?->id_semester, 'id_semester')],
            'nama_semester' => ['required', 'string', 'max:50'],
        ]);
    }
}
