<?php

namespace App\Http\Controllers\Akademik;

use App\Enums\JenisKegiatanKalender;
use App\Enums\StatusAccKrs;
use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use App\Models\KalenderAkademik;
use App\Models\Krs;
use App\Models\KrsDetail;
use App\Models\Semester;
use App\Services\KrsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class KrsController extends Controller
{
    public function __construct(private KrsService $krsService) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $statusFilter = (string) $request->query('status', '');

        if ($user->mahasiswa) {
            $semesterAktif = Semester::aktif();
            $krsList = Krs::query()
                ->with(['semester', 'pa', 'detail.jadwal.mataKuliah'])
                ->where('nim', $user->mahasiswa->nim)
                ->orderByDesc('id_semester')
                ->get();

            $jadwalTersedia = collect();
            if ($semesterAktif && KalenderAkademik::sedangBerlangsung($semesterAktif->id_semester, JenisKegiatanKalender::Krs)) {
                $jadwalTersedia = Jadwal::query()
                    ->with(['mataKuliah', 'dosen', 'ruangan'])
                    ->where('id_semester', $semesterAktif->id_semester)
                    ->whereHas('mataKuliah', fn ($q) => $q->where('id_prodi', $user->mahasiswa->id_prodi))
                    ->orderBy('hari')->orderBy('jam_mulai')->get();
            }

            return view('akademik.krs.index', [
                'mode' => 'mahasiswa',
                'krsList' => $krsList,
                'semesterAktif' => $semesterAktif,
                'jadwalTersedia' => $jadwalTersedia,
                'krsSemesterAktif' => $semesterAktif
                    ? $krsList->firstWhere('id_semester', $semesterAktif->id_semester)
                    : null,
                'statusFilter' => $statusFilter,
            ]);
        }

        $query = Krs::query()->with(['mahasiswa.prodi', 'semester', 'pa', 'detail']);

        if ($user->hasAnyRole(['super_admin', 'admin_akademik', 'pimpinan'])) {
            // semua
        } elseif ($user->hasAnyRole(['admin_prodi', 'kaprodi', 'ketua_jurusan'])) {
            $query->whereHas('mahasiswa', fn ($q) => $q->whereIn('id_prodi', $user->accessibleProdiIds()));
        } elseif ($user->dosen) {
            $query->where('nidn_pa', $user->dosen->nidn);
        } else {
            $query->whereRaw('1 = 0');
        }

        $krsList = $query
            ->when($statusFilter !== '', fn ($q) => $q->where('status_acc', $statusFilter))
            ->orderByDesc('id_semester')
            ->orderBy('nim')
            ->paginate(20)
            ->withQueryString();

        return view('akademik.krs.index', [
            'mode' => 'approval',
            'krsList' => $krsList,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Krs::class);

        $semester = Semester::aktif();

        if (! $semester) {
            return back()->withErrors(['krs' => 'Belum ada semester aktif.']);
        }

        $krs = $this->krsService->buat($request->user(), $request->user()->mahasiswa, $semester);

        return redirect()->route('akademik.krs.show', $krs)->with('status', 'KRS berhasil dibuat. Silakan tambahkan mata kuliah.');
    }

    public function show(Request $request, Krs $krs): View
    {
        Gate::authorize('view', $krs);

        $krs->load([
            'mahasiswa.prodi',
            'semester',
            'pa',
            'detail.jadwal.mataKuliah',
            'detail.jadwal.dosen',
            'detail.jadwal.ruangan',
            'detail.nilai',
            'khs',
        ]);

        $user = $request->user();
        $isOwner = $user->mahasiswa !== null && $user->mahasiswa->nim === $krs->nim;

        $jadwalTersedia = collect();
        if ($isOwner && $krs->status_acc === StatusAccKrs::Draft) {
            $sudahDiambil = $krs->detail->pluck('id_jdwl')->all();
            $jadwalTersedia = Jadwal::query()
                ->with(['mataKuliah', 'dosen', 'ruangan'])
                ->where('id_semester', $krs->id_semester)
                ->whereHas('mataKuliah', fn ($q) => $q->where('id_prodi', $krs->mahasiswa->id_prodi))
                ->whereNotIn('id_jdwl', $sudahDiambil)
                ->orderBy('hari')
                ->orderBy('jam_mulai')
                ->get();
        }

        return view('akademik.krs.show', compact('krs', 'isOwner', 'jadwalTersedia'));
    }

    public function storeDetail(Request $request, Krs $krs): RedirectResponse
    {
        Gate::authorize('tambahDetail', $krs);

        $data = $request->validate([
            'id_jdwl' => ['required', 'integer', 'exists:jadwal,id_jdwl'],
        ]);

        $jadwal = Jadwal::findOrFail($data['id_jdwl']);
        $this->krsService->tambahDetail($request->user(), $krs, $jadwal);

        return back()->with('status', 'Mata kuliah berhasil ditambahkan ke KRS.');
    }

    public function destroyDetail(Request $request, Krs $krs, KrsDetail $detail): RedirectResponse
    {
        abort_unless($detail->kode_krs === $krs->kode_krs, 404);

        Gate::authorize('tambahDetail', $krs);

        $this->krsService->hapusDetail($request->user(), $detail);

        return back()->with('status', 'Mata kuliah berhasil dihapus dari KRS.');
    }

    public function submit(Request $request, Krs $krs): RedirectResponse
    {
        Gate::authorize('ajukan', $krs);

        $this->krsService->ajukan($request->user(), $krs);

        return back()->with('status', 'KRS berhasil diajukan untuk persetujuan.');
    }

    public function revise(Request $request, Krs $krs): RedirectResponse
    {
        Gate::authorize('revisi', $krs);

        $this->krsService->revisi($request->user(), $krs);

        return back()->with('status', 'KRS dikembalikan ke Draft untuk direvisi.');
    }

    public function approve(Request $request, Krs $krs): RedirectResponse
    {
        Gate::authorize('setujui', $krs);

        $this->krsService->setujui($request->user(), $krs);

        return back()->with('status', 'KRS berhasil disetujui.');
    }

    public function reject(Request $request, Krs $krs): RedirectResponse
    {
        Gate::authorize('tolak', $krs);

        $this->krsService->tolak($request->user(), $krs);

        return back()->with('status', 'KRS berhasil ditolak.');
    }
}
