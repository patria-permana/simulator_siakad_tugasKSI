<?php

namespace App\Http\Controllers\Akademik;

use App\Enums\StatusKehadiran;
use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use App\Models\Presensi;
use App\Models\Semester;
use App\Services\PresensiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PresensiController extends Controller
{
    public function __construct(private PresensiService $presensiService) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->mahasiswa) {
            $presensi = Presensi::query()
                ->with(['jadwal.mataKuliah', 'jadwal.dosen'])
                ->where('nim', $user->mahasiswa->nim)
                ->orderBy('id_jdwl')
                ->orderBy('pertemuan_ke')
                ->get()
                ->groupBy('id_jdwl');

            return view('presensi.mahasiswa-index', compact('presensi'));
        }

        $semesterId = $request->integer('semester') ?: Semester::aktif()?->id_semester;

        $jadwal = Jadwal::query()
            ->with(['mataKuliah', 'kelas', 'ruangan', 'semester'])
            ->withCount(['krsDetail as jumlah_mahasiswa' => fn ($query) => $query->whereHas('krs', fn ($krs) => $krs->where('status_acc', 'Disetujui'))])
            ->when(! $user->hasAnyRole(['super_admin', 'admin_akademik']), fn ($query) => $query->where('nidn', $user->dosen?->nidn))
            ->when($semesterId, fn ($query) => $query->where('id_semester', $semesterId))
            ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu')")
            ->orderBy('jam_mulai')
            ->get();

        return view('presensi.dosen-index', [
            'jadwal' => $jadwal,
            'semester' => Semester::orderByDesc('id_semester')->get(),
            'semesterId' => $semesterId,
        ]);
    }

    public function kelola(Request $request, Jadwal $jadwal): View
    {
        Gate::authorize('kelola', [Presensi::class, $jadwal]);

        $jadwal->load(['mataKuliah', 'kelas', 'ruangan', 'semester']);
        $mahasiswa = $jadwal->mahasiswaTerdaftar();
        $pertemuan = max(1, min((int) config('siakad.batas_pertemuan'), $request->integer('pertemuan', 1)));

        $presensi = Presensi::query()
            ->where('id_jdwl', $jadwal->id_jdwl)
            ->get()
            ->groupBy('pertemuan_ke');

        $presensiIni = ($presensi[$pertemuan] ?? collect())->keyBy('nim');

        return view('presensi.kelola', [
            'jadwal' => $jadwal,
            'mahasiswa' => $mahasiswa,
            'pertemuan' => $pertemuan,
            'presensi' => $presensi,
            'presensiIni' => $presensiIni,
            'statusKehadiran' => StatusKehadiran::cases(),
            'batasPertemuan' => (int) config('siakad.batas_pertemuan'),
        ]);
    }

    public function store(Request $request, Jadwal $jadwal): RedirectResponse
    {
        Gate::authorize('kelola', [Presensi::class, $jadwal]);

        $batas = (int) config('siakad.batas_pertemuan');

        $data = $request->validate([
            'pertemuan_ke' => ['required', 'integer', 'min:1', 'max:'.$batas],
            'tanggal' => ['required', 'date'],
            'statuses' => ['required', 'array', 'min:1'],
            'statuses.*' => ['required', Rule::enum(StatusKehadiran::class)],
        ]);

        $enrolled = $jadwal->mahasiswaTerdaftar()->pluck('nim')->all();
        $statuses = array_intersect_key($data['statuses'], array_flip($enrolled));

        if ($statuses === []) {
            return back()->withErrors(['statuses' => 'Belum ada mahasiswa terdaftar pada mata kuliah ini.']);
        }

        $jumlah = $this->presensiService->simpanBatch(
            $request->user(),
            $jadwal,
            (int) $data['pertemuan_ke'],
            $data['tanggal'],
            $statuses,
        );

        return redirect()
            ->route('presensi.kelola', ['jadwal' => $jadwal, 'pertemuan' => $data['pertemuan_ke']])
            ->with('status', "Presensi {$jumlah} mahasiswa berhasil disimpan.");
    }
}
