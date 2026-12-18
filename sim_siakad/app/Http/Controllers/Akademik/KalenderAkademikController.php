<?php

namespace App\Http\Controllers\Akademik;

use App\Enums\JenisKegiatanKalender;
use App\Http\Controllers\Controller;
use App\Models\KalenderAkademik;
use App\Models\Semester;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KalenderAkademikController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(Request $request): View
    {
        $semesterId = $request->integer('semester');

        $kalender = KalenderAkademik::query()
            ->with('semester')
            ->when($semesterId, fn ($query) => $query->where('id_semester', $semesterId))
            ->orderByDesc('tanggal_mulai')
            ->orderBy('id_kalender')
            ->get();

        return view('akademik.kalender.index', [
            'kalender' => $kalender,
            'semester' => Semester::orderByDesc('id_semester')->get(),
            'semesterId' => $semesterId,
        ]);
    }

    public function create(): View
    {
        return view('akademik.kalender.form', [
            'item' => new KalenderAkademik,
            'semester' => Semester::orderByDesc('id_semester')->get(),
            'jenis' => JenisKegiatanKalender::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $item = KalenderAkademik::create($data);
        $this->audit->log('kalender_dibuat', $item, $data, $request->user());

        return redirect()->route('akademik.kalender.index')->with('status', 'Kegiatan kalender akademik berhasil ditambahkan.');
    }

    public function edit(KalenderAkademik $kalender): View
    {
        return view('akademik.kalender.form', [
            'item' => $kalender,
            'semester' => Semester::orderByDesc('id_semester')->get(),
            'jenis' => JenisKegiatanKalender::cases(),
        ]);
    }

    public function update(Request $request, KalenderAkademik $kalender): RedirectResponse
    {
        $data = $this->validated($request);
        $kalender->update($data);
        $this->audit->log('kalender_diperbarui', $kalender, $data, $request->user());

        return redirect()->route('akademik.kalender.index')->with('status', 'Kegiatan kalender akademik berhasil diperbarui.');
    }

    public function destroy(Request $request, KalenderAkademik $kalender): RedirectResponse
    {
        $data = $kalender->only(['nama_kegiatan', 'jenis_kegiatan', 'id_semester']);
        $kalender->delete();
        $this->audit->log('kalender_dihapus', null, $data, $request->user());

        return redirect()->route('akademik.kalender.index')->with('status', 'Kegiatan kalender akademik berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'id_semester' => ['required', 'integer', 'exists:semester,id_semester'],
            'nama_kegiatan' => ['required', 'string', 'max:120'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'jenis_kegiatan' => ['required', Rule::enum(JenisKegiatanKalender::class)],
        ]);
    }
}
