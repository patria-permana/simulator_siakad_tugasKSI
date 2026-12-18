<?php

namespace App\Http\Controllers\Akademik;

use App\Enums\JenisKegiatanKalender;
use App\Enums\StatusAccKrs;
use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use App\Models\KalenderAkademik;
use App\Models\KrsDetail;
use App\Models\Nilai;
use App\Models\Semester;
use App\Services\NilaiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NilaiController extends Controller
{
    public function __construct(private NilaiService $nilaiService) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $semesterId = $request->integer('semester') ?: Semester::aktif()?->id_semester;

        if ($user->hasAnyRole(['super_admin', 'admin_akademik'])) {
            $jadwal = Jadwal::query()
                ->with(['mataKuliah', 'kelas', 'dosen', 'semester'])
                ->withCount([
                    'krsDetail as jumlah_detail' => fn ($query) => $query->whereHas('krs', fn ($krs) => $krs->where('status_acc', StatusAccKrs::Disetujui)),
                ])
                ->when($semesterId, fn ($query) => $query->where('id_semester', $semesterId))
                ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu')")
                ->orderBy('jam_mulai')
                ->get();

            $jumlahNilai = Nilai::query()
                ->whereIn('id_krs_detail', KrsDetail::query()->select('id_krs_detail')->whereIn('id_jdwl', $jadwal->pluck('id_jdwl')))
                ->get();

            return view('nilai.admin-index', [
                'jadwal' => $jadwal,
                'nilaiPerJadwal' => $jumlahNilai,
                'semester' => Semester::orderByDesc('id_semester')->get(),
                'semesterId' => $semesterId,
            ]);
        }

        $jadwal = Jadwal::query()
            ->with(['mataKuliah', 'kelas', 'ruangan', 'semester'])
            ->withCount([
                'krsDetail as jumlah_detail' => fn ($query) => $query->whereHas('krs', fn ($krs) => $krs->where('status_acc', StatusAccKrs::Disetujui)),
            ])
            ->where('nidn', $user->dosen?->nidn)
            ->when($semesterId, fn ($query) => $query->where('id_semester', $semesterId))
            ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu')")
            ->orderBy('jam_mulai')
            ->get();

        $jadwal->each(function (Jadwal $item): void {
            $item->setAttribute('jendela_nilai', KalenderAkademik::jendelaAktif($item->id_semester, JenisKegiatanKalender::InputNilai));
        });

        return view('nilai.dosen-index', [
            'jadwal' => $jadwal,
            'semester' => Semester::orderByDesc('id_semester')->get(),
            'semesterId' => $semesterId,
        ]);
    }

    public function input(Request $request, Jadwal $jadwal): View
    {
        Gate::authorize('inputJadwal', [Nilai::class, $jadwal]);

        $jadwal->load(['mataKuliah', 'kelas', 'ruangan', 'semester']);

        $details = KrsDetail::query()
            ->where('id_jdwl', $jadwal->id_jdwl)
            ->whereHas('krs', fn ($query) => $query->where('status_acc', StatusAccKrs::Disetujui))
            ->with(['krs.mahasiswa', 'nilai'])
            ->get()
            ->sortBy(fn (KrsDetail $detail) => $detail->krs->mahasiswa->nim)
            ->values();

        $jendela = KalenderAkademik::jendelaAktif($jadwal->id_semester, JenisKegiatanKalender::InputNilai);

        return view('nilai.input', [
            'jadwal' => $jadwal,
            'details' => $details,
            'jendela' => $jendela,
            'bobot' => config('siakad.nilai.bobot'),
            'skala' => config('siakad.nilai.skala'),
        ]);
    }

    public function simpan(Request $request, Jadwal $jadwal): RedirectResponse
    {
        Gate::authorize('inputJadwal', [Nilai::class, $jadwal]);

        $data = $request->validate([
            'nilai' => ['required', 'array'],
            'nilai.*' => ['array'],
            'nilai.*.nilai_tugas' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'nilai.*.nilai_uts' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'nilai.*.nilai_uas' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $details = KrsDetail::query()
            ->where('id_jdwl', $jadwal->id_jdwl)
            ->whereHas('krs', fn ($query) => $query->where('status_acc', StatusAccKrs::Disetujui))
            ->get()
            ->keyBy('id_krs_detail');

        try {
            DB::transaction(function () use ($data, $details, $request): void {
                foreach ($data['nilai'] as $idDetail => $nilai) {
                    $detail = $details->get((int) $idDetail);

                    if (! $detail) {
                        continue;
                    }

                    Gate::authorize('input', [Nilai::class, $detail]);

                    $this->nilaiService->simpan($request->user(), $detail, [
                        'nilai_tugas' => $nilai['nilai_tugas'] ?? null,
                        'nilai_uts' => $nilai['nilai_uts'] ?? null,
                        'nilai_uas' => $nilai['nilai_uas'] ?? null,
                    ]);
                }
            });
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return back()->with('status', 'Nilai berhasil disimpan.');
    }

    public function adminKelola(Jadwal $jadwal): View
    {
        Gate::authorize('kelola', Nilai::class);

        $jadwal->load(['mataKuliah', 'kelas', 'dosen', 'semester']);

        $details = KrsDetail::query()
            ->where('id_jdwl', $jadwal->id_jdwl)
            ->whereHas('krs', fn ($query) => $query->where('status_acc', StatusAccKrs::Disetujui))
            ->with(['krs.mahasiswa', 'nilai'])
            ->get()
            ->sortBy(fn (KrsDetail $detail) => $detail->krs->mahasiswa->nim)
            ->values();

        return view('nilai.kelola', [
            'jadwal' => $jadwal,
            'details' => $details,
            'jendela' => KalenderAkademik::jendelaAktif($jadwal->id_semester, JenisKegiatanKalender::InputNilai),
        ]);
    }

    public function lock(Request $request, Nilai $nilai): RedirectResponse
    {
        Gate::authorize('kelola', Nilai::class);

        $this->nilaiService->kunci($nilai, $request->user());

        return back()->with('status', 'Nilai berhasil dikunci.');
    }

    public function unlock(Request $request, Nilai $nilai): RedirectResponse
    {
        Gate::authorize('kelola', Nilai::class);

        $this->nilaiService->bukaKunci($nilai, $request->user());

        return back()->with('status', 'Kunci nilai dibuka.');
    }

    public function release(Request $request, Nilai $nilai): RedirectResponse
    {
        Gate::authorize('release', $nilai);

        try {
            $this->nilaiService->release($nilai, $request->user());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('status', 'Nilai berhasil dirilis ke mahasiswa.');
    }

    public function releaseAll(Request $request, Jadwal $jadwal): RedirectResponse
    {
        Gate::authorize('kelola', Nilai::class);

        $jumlah = $this->nilaiService->releaseJadwal($jadwal, $request->user());

        return back()->with('status', $jumlah > 0
            ? "{$jumlah} nilai berhasil dirilis ke mahasiswa."
            : 'Tidak ada nilai yang dapat dirilis.');
    }
}
