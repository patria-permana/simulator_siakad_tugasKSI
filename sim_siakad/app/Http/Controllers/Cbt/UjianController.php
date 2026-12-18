<?php

namespace App\Http\Controllers\Cbt;

use App\Enums\JenisUjianCbt;
use App\Http\Controllers\Controller;
use App\Models\HasilUjianCbt;
use App\Models\Jadwal;
use App\Models\UjianCbt;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UjianController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->mahasiswa) {
            $ujian = UjianCbt::query()
                ->with(['jadwal.mataKuliah', 'jadwal.dosen'])
                ->withCount('soal')
                ->whereHas('jadwal.krsDetail.krs', fn ($query) => $query
                    ->where('nim', $user->mahasiswa->nim)
                    ->where('status_acc', 'Disetujui'))
                ->orderBy('waktu_mulai')
                ->get();

            $hasil = HasilUjianCbt::query()
                ->where('nim', $user->mahasiswa->nim)
                ->get()
                ->keyBy('id_ujian');

            return view('cbt.index', [
                'mode' => 'mahasiswa',
                'ujian' => $ujian,
                'hasil' => $hasil,
            ]);
        }

        $jadwal = Jadwal::query()
            ->with(['mataKuliah', 'kelas', 'semester'])
            ->withCount('ujianCbt')
            ->when(! $user->hasAnyRole(['super_admin', 'admin_akademik']), fn ($query) => $query->where('nidn', $user->dosen?->nidn))
            ->orderByDesc('id_semester')
            ->get();

        return view('cbt.index', [
            'mode' => 'dosen',
            'jadwal' => $jadwal,
        ]);
    }

    public function kelola(Jadwal $jadwal): View
    {
        Gate::authorize('create', [UjianCbt::class, $jadwal]);

        $jadwal->load(['mataKuliah', 'kelas', 'semester']);
        $ujian = $jadwal->ujianCbt()
            ->withCount(['soal', 'hasil'])
            ->orderByDesc('waktu_mulai')
            ->get();

        return view('cbt.kelola', [
            'jadwal' => $jadwal,
            'ujian' => $ujian,
            'jenis' => JenisUjianCbt::cases(),
        ]);
    }

    public function store(Request $request, Jadwal $jadwal): RedirectResponse
    {
        Gate::authorize('create', [UjianCbt::class, $jadwal]);

        $data = $request->validate([
            'judul_ujian' => ['required', 'string', 'max:150'],
            'jenis' => ['required', Rule::enum(JenisUjianCbt::class)],
            'waktu_mulai' => ['required', 'date'],
            'durasi_menit' => ['required', 'integer', 'min:1', 'max:600'],
        ]);

        $ujian = $jadwal->ujianCbt()->create($data);
        $this->audit->log('cbt_ujian_dibuat', $ujian, [
            'id_jdwl' => $jadwal->id_jdwl,
            'judul_ujian' => $ujian->judul_ujian,
        ], $request->user());

        return redirect()->route('cbt.show', $ujian)->with('status', 'Ujian CBT berhasil dibuat. Tambahkan soal ujian.');
    }

    public function show(Request $request, UjianCbt $ujian): View
    {
        Gate::authorize('view', $ujian);

        $user = $request->user();
        $ujian->load(['jadwal.mataKuliah', 'jadwal.kelas', 'jadwal.dosen', 'soal.opsi']);
        $mahasiswa = $user->mahasiswa;
        $hasilSaya = $mahasiswa
            ? HasilUjianCbt::query()
                ->with('jawaban')
                ->where('id_ujian', $ujian->id_ujian)
                ->where('nim', $mahasiswa->nim)
                ->first()
            : null;

        if ($mahasiswa && ! $ujian->jadwal?->isDiampuOleh($user)) {
            return view('cbt.show-mahasiswa', [
                'ujian' => $ujian,
                'hasil' => $hasilSaya,
            ]);
        }

        $ujian->load(['hasil.mahasiswa', 'hasil.jawaban.soal']);

        return view('cbt.show-dosen', [
            'ujian' => $ujian,
            'hasil' => $ujian->hasil->sortBy(fn (HasilUjianCbt $item): string => $item->nim)->values(),
        ]);
    }

    public function edit(UjianCbt $ujian): View
    {
        Gate::authorize('update', $ujian);

        return view('cbt.form', [
            'item' => $ujian,
            'jenis' => JenisUjianCbt::cases(),
        ]);
    }

    public function update(Request $request, UjianCbt $ujian): RedirectResponse
    {
        Gate::authorize('update', $ujian);

        $data = $request->validate([
            'judul_ujian' => ['required', 'string', 'max:150'],
            'jenis' => ['required', Rule::enum(JenisUjianCbt::class)],
            'waktu_mulai' => ['required', 'date'],
            'durasi_menit' => ['required', 'integer', 'min:1', 'max:600'],
        ]);

        $ujian->update($data);
        $this->audit->log('cbt_ujian_diperbarui', $ujian, ['judul_ujian' => $ujian->judul_ujian], $request->user());

        return redirect()->route('cbt.show', $ujian)->with('status', 'Ujian CBT berhasil diperbarui.');
    }

    public function destroy(Request $request, UjianCbt $ujian): RedirectResponse
    {
        Gate::authorize('delete', $ujian);

        if ($ujian->hasil()->exists()) {
            return back()->withErrors(['ujian' => 'Ujian sudah memiliki hasil pengerjaan sehingga tidak dapat dihapus.']);
        }

        $idJadwal = $ujian->id_jdwl;
        $judul = $ujian->judul_ujian;
        $ujian->delete();

        $this->audit->log('cbt_ujian_dihapus', null, ['id_jdwl' => $idJadwal, 'judul_ujian' => $judul], $request->user());

        return redirect()->route('cbt.kelola', $idJadwal)->with('status', 'Ujian CBT berhasil dihapus.');
    }
}
