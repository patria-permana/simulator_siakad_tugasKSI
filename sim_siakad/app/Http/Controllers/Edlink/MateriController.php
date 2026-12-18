<?php

namespace App\Http\Controllers\Edlink;

use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use App\Models\MateriSesi;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MateriController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->mahasiswa) {
            $jadwal = Jadwal::query()
                ->with(['mataKuliah', 'dosen', 'semester', 'materi' => fn ($query) => $query->orderBy('pertemuan_ke')])
                ->whereHas('krsDetail.krs', fn ($query) => $query
                    ->where('nim', $user->mahasiswa->nim)
                    ->where('status_acc', 'Disetujui'))
                ->orderByDesc('id_semester')
                ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu')")
                ->orderBy('jam_mulai')
                ->get();

            return view('edlink.materi.index', [
                'mode' => 'mahasiswa',
                'jadwal' => $jadwal,
            ]);
        }

        $jadwal = Jadwal::query()
            ->with(['mataKuliah', 'kelas', 'semester'])
            ->withCount('materi')
            ->when(! $user->hasAnyRole(['super_admin', 'admin_akademik']), fn ($query) => $query->where('nidn', $user->dosen?->nidn))
            ->orderByDesc('id_semester')
            ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu')")
            ->orderBy('jam_mulai')
            ->get();

        return view('edlink.materi.index', [
            'mode' => 'dosen',
            'jadwal' => $jadwal,
        ]);
    }

    public function kelola(Jadwal $jadwal): View
    {
        Gate::authorize('create', [MateriSesi::class, $jadwal]);

        $jadwal->load(['mataKuliah', 'kelas', 'semester']);
        $materi = $jadwal->materi()->orderBy('pertemuan_ke')->get();

        return view('edlink.materi.kelola', [
            'jadwal' => $jadwal,
            'materi' => $materi,
            'batasPertemuan' => (int) config('siakad.batas_pertemuan'),
        ]);
    }

    public function store(Request $request, Jadwal $jadwal): RedirectResponse
    {
        Gate::authorize('create', [MateriSesi::class, $jadwal]);

        $data = $this->validated($request);

        if ($request->hasFile('file')) {
            $data['file_url'] = $this->uploadFile($request);
        }

        $materi = $jadwal->materi()->create($data);
        $this->audit->log('materi_dibuat', $materi, [
            'id_jdwl' => $jadwal->id_jdwl,
            'judul' => $materi->judul,
            'pertemuan_ke' => $materi->pertemuan_ke,
        ], $request->user());

        return back()->with('status', 'Materi sesi berhasil ditambahkan.');
    }

    public function update(Request $request, MateriSesi $materi): RedirectResponse
    {
        Gate::authorize('update', $materi);

        $data = $this->validated($request);

        if ($request->hasFile('file')) {
            $data['file_url'] = $this->uploadFile($request);
        }

        $materi->update($data);
        $this->audit->log('materi_diperbarui', $materi, [
            'judul' => $materi->judul,
            'pertemuan_ke' => $materi->pertemuan_ke,
        ], $request->user());

        return back()->with('status', 'Materi sesi berhasil diperbarui.');
    }

    public function destroy(Request $request, MateriSesi $materi): RedirectResponse
    {
        Gate::authorize('delete', $materi);

        $data = ['id_jdwl' => $materi->id_jdwl, 'judul' => $materi->judul];
        $materi->delete();
        $this->audit->log('materi_dihapus', null, $data, $request->user());

        return back()->with('status', 'Materi sesi berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $batas = (int) config('siakad.batas_pertemuan');
        $mimes = implode(',', config('siakad.uploads.mimes'));
        $maxKb = (int) config('siakad.uploads.max_kb');

        return $request->validate([
            'pertemuan_ke' => ['required', 'integer', 'min:1', 'max:'.$batas],
            'judul' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string'],
            'file' => ['nullable', 'file', 'mimes:'.$mimes, 'max:'.$maxKb],
        ]);
    }

    private function uploadFile(Request $request): string
    {
        $path = $request->file('file')->store('materi', config('siakad.uploads.disk'));

        if ($path === false) {
            throw ValidationException::withMessages(['file' => 'Berkas gagal diunggah.']);
        }

        return Storage::disk(config('siakad.uploads.disk'))->url($path);
    }
}
