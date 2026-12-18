<?php

namespace App\Http\Controllers\Edlink;

use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TugasController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->mahasiswa) {
            $jadwal = Jadwal::query()
                ->with(['mataKuliah', 'dosen', 'semester', 'tugas' => fn ($query) => $query->orderBy('deadline')])
                ->whereHas('krsDetail.krs', fn ($query) => $query
                    ->where('nim', $user->mahasiswa->nim)
                    ->where('status_acc', 'Disetujui'))
                ->orderByDesc('id_semester')
                ->get();

            $pengumpulan = PengumpulanTugas::query()
                ->where('nim', $user->mahasiswa->nim)
                ->get()
                ->keyBy('id_tugas');

            return view('edlink.tugas.index', [
                'mode' => 'mahasiswa',
                'jadwal' => $jadwal,
                'pengumpulan' => $pengumpulan,
            ]);
        }

        $jadwal = Jadwal::query()
            ->with(['mataKuliah', 'kelas', 'semester'])
            ->withCount('tugas')
            ->when(! $user->hasAnyRole(['super_admin', 'admin_akademik']), fn ($query) => $query->where('nidn', $user->dosen?->nidn))
            ->orderByDesc('id_semester')
            ->get();

        return view('edlink.tugas.index', [
            'mode' => 'dosen',
            'jadwal' => $jadwal,
        ]);
    }

    public function kelola(Jadwal $jadwal): View
    {
        Gate::authorize('create', [Tugas::class, $jadwal]);

        $jadwal->load(['mataKuliah', 'kelas', 'semester']);
        $tugas = $jadwal->tugas()->withCount('pengumpulan')->orderByDesc('deadline')->get();

        return view('edlink.tugas.kelola', [
            'jadwal' => $jadwal,
            'tugas' => $tugas,
        ]);
    }

    public function store(Request $request, Jadwal $jadwal): RedirectResponse
    {
        Gate::authorize('create', [Tugas::class, $jadwal]);

        $data = $this->validated($request);
        $tugas = $jadwal->tugas()->create($data);

        $this->audit->log('tugas_dibuat', $tugas, [
            'id_jdwl' => $jadwal->id_jdwl,
            'judul' => $tugas->judul,
            'deadline' => $tugas->deadline?->toDateTimeString(),
        ], $request->user());

        return back()->with('status', 'Tugas berhasil ditambahkan.');
    }

    public function update(Request $request, Tugas $tugas): RedirectResponse
    {
        Gate::authorize('update', $tugas);

        $tugas->update($this->validated($request));

        $this->audit->log('tugas_diperbarui', $tugas, [
            'judul' => $tugas->judul,
            'deadline' => $tugas->deadline?->toDateTimeString(),
        ], $request->user());

        return back()->with('status', 'Tugas berhasil diperbarui.');
    }

    public function destroy(Request $request, Tugas $tugas): RedirectResponse
    {
        Gate::authorize('delete', $tugas);

        $data = ['id_jdwl' => $tugas->id_jdwl, 'judul' => $tugas->judul];
        $tugas->delete();
        $this->audit->log('tugas_dihapus', null, $data, $request->user());

        return back()->with('status', 'Tugas berhasil dihapus.');
    }

    public function show(Request $request, Tugas $tugas): View
    {
        Gate::authorize('view', $tugas);

        $tugas->load(['jadwal.mataKuliah', 'jadwal.kelas', 'jadwal.dosen', 'pengumpulan.mahasiswa']);
        $user = $request->user();
        $mahasiswa = $user->mahasiswa;
        $pengumpulanSaya = $mahasiswa
            ? $tugas->pengumpulan->firstWhere('nim', $mahasiswa->nim)
            : null;

        return view('edlink.tugas.show', [
            'tugas' => $tugas,
            'pengumpulanSaya' => $pengumpulanSaya,
            'bisaMenilai' => $tugas->jadwal?->isDiampuOleh($user) ?? false,
        ]);
    }

    public function kumpul(Request $request, Tugas $tugas): RedirectResponse
    {
        Gate::authorize('create', [PengumpulanTugas::class, $tugas]);

        if ($tugas->deadline && now()->gt($tugas->deadline)) {
            return back()->withErrors(['file' => 'Batas waktu pengumpulan tugas telah lewat.']);
        }

        $mimes = implode(',', config('siakad.uploads.mimes'));
        $maxKb = (int) config('siakad.uploads.max_kb');

        $request->validate([
            'file' => ['required', 'file', 'mimes:'.$mimes, 'max:'.$maxKb],
        ]);

        $path = $request->file('file')->store('tugas', config('siakad.uploads.disk'));

        if ($path === false) {
            throw ValidationException::withMessages(['file' => 'Berkas gagal diunggah.']);
        }

        $url = Storage::disk(config('siakad.uploads.disk'))->url($path);
        $mahasiswa = $request->user()->mahasiswa;

        $pengumpulan = PengumpulanTugas::updateOrCreate(
            ['id_tugas' => $tugas->id_tugas, 'nim' => $mahasiswa->nim],
            ['file_url' => $url, 'submitted_at' => now()]
        );

        $this->audit->log('tugas_dikumpulkan', $pengumpulan, [
            'id_tugas' => $tugas->id_tugas,
            'nim' => $mahasiswa->nim,
        ], $request->user());

        return back()->with('status', 'Tugas berhasil dikumpulkan.');
    }

    public function nilai(Request $request, PengumpulanTugas $pengumpulan): RedirectResponse
    {
        Gate::authorize('nilai', $pengumpulan);

        $data = $request->validate([
            'nilai_tugas' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $pengumpulan->update(['nilai_tugas' => $data['nilai_tugas']]);

        $this->audit->log('pengumpulan_tugas_dinilai', $pengumpulan, [
            'id_tugas' => $pengumpulan->id_tugas,
            'nim' => $pengumpulan->nim,
            'nilai_tugas' => $pengumpulan->nilai_tugas,
        ], $request->user());

        return back()->with('status', 'Nilai tugas mahasiswa berhasil disimpan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string'],
            'deadline' => ['nullable', 'date'],
        ]);
    }
}
