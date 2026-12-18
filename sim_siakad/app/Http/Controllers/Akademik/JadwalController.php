<?php

namespace App\Http\Controllers\Akademik;

use App\Enums\Hari;
use App\Enums\JenisJadwal;
use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Services\JadwalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JadwalController extends Controller
{
    public function __construct(private JadwalService $jadwalService) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $semesterId = $request->integer('semester') ?: Semester::aktif()?->id_semester;

        $query = Jadwal::query()->with(['mataKuliah.prodi', 'dosen', 'kelas', 'semester', 'ruangan']);

        if ($user->hasAnyRole(['super_admin', 'admin_akademik', 'pimpinan'])) {
            // akses penuh
        } elseif ($user->hasAnyRole(['admin_prodi', 'kaprodi', 'ketua_jurusan'])) {
            $prodiIds = $user->accessibleProdiIds();
            $query->whereHas('mataKuliah', fn ($q) => $q->whereIn('id_prodi', $prodiIds));
        } elseif ($user->dosen && $user->hasRole('dosen')) {
            $query->where('nidn', $user->dosen->nidn);
        } elseif ($user->mahasiswa) {
            $query->whereHas('mataKuliah', fn ($q) => $q->where('id_prodi', $user->mahasiswa->id_prodi));
        }

        $jadwal = $query
            ->when($semesterId, fn ($q) => $q->where('id_semester', $semesterId))
            ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu')")
            ->orderBy('jam_mulai')
            ->get();

        return view('akademik.jadwal.index', [
            'jadwal' => $jadwal,
            'semester' => Semester::orderByDesc('id_semester')->get(),
            'semesterId' => $semesterId,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Jadwal::class);

        return view('akademik.jadwal.form', $this->formData($request));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Jadwal::class);

        $data = $this->validated($request);
        $this->pastikanProdiBoleh($request, $data['kode_mk']);

        $this->jadwalService->simpan($request->user(), $data);

        return redirect()->route('akademik.jadwal.index')->with('status', 'Jadwal berhasil ditambahkan.');
    }

    public function edit(Request $request, Jadwal $jadwal): View
    {
        Gate::authorize('update', $jadwal);

        return view('akademik.jadwal.form', array_merge($this->formData($request), ['item' => $jadwal]));
    }

    public function update(Request $request, Jadwal $jadwal): RedirectResponse
    {
        Gate::authorize('update', $jadwal);

        $data = $this->validated($request);
        $this->pastikanProdiBoleh($request, $data['kode_mk']);

        $this->jadwalService->simpan($request->user(), $data, $jadwal);

        return redirect()->route('akademik.jadwal.index')->with('status', 'Jadwal berhasil diperbarui.');
    }

    public function destroy(Request $request, Jadwal $jadwal): RedirectResponse
    {
        Gate::authorize('delete', $jadwal);

        if ($jadwal->krsDetail()->exists()) {
            return back()->withErrors(['jadwal' => 'Jadwal sudah diambil mahasiswa pada KRS sehingga tidak dapat dihapus.']);
        }

        $this->jadwalService->hapus($request->user(), $jadwal);

        return redirect()->route('akademik.jadwal.index')->with('status', 'Jadwal berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'kode_mk' => ['required', 'string', 'exists:mata_kuliah,kode_mk'],
            'nidn' => ['required', 'string', 'exists:dosen,nidn'],
            'kode_kls' => ['required', 'string', 'exists:kelas,kode_kls'],
            'id_semester' => ['required', 'integer', 'exists:semester,id_semester'],
            'id_ruang' => ['required', 'integer', 'exists:ruangan,id_ruang'],
            'hari' => ['required', Rule::enum(Hari::class)],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'jenis' => ['required', Rule::enum(JenisJadwal::class)],
            'materi_ringkas' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function pastikanProdiBoleh(Request $request, string $kodeMk): void
    {
        $user = $request->user();

        if ($user->hasAnyRole(['super_admin', 'admin_akademik'])) {
            return;
        }

        $mk = MataKuliah::find($kodeMk);
        abort_unless($mk && $user->canAccessProdi((int) $mk->id_prodi), 403, 'Mata kuliah di luar cakupan prodi Anda.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Request $request): array
    {
        $user = $request->user();
        $prodiIds = $user->hasAnyRole(['super_admin', 'admin_akademik']) ? null : $user->accessibleProdiIds();

        return [
            'item' => new Jadwal,
            'mataKuliah' => MataKuliah::query()->with('prodi')
                ->when($prodiIds !== null, fn ($q) => $q->whereIn('id_prodi', $prodiIds))
                ->orderBy('kode_mk')->get(),
            'dosen' => Dosen::query()->orderBy('nama')->get(),
            'kelas' => Kelas::query()
                ->when($prodiIds !== null, fn ($q) => $q->whereIn('id_prodi', $prodiIds))
                ->orderBy('kode_kls')->get(),
            'semester' => Semester::orderByDesc('id_semester')->get(),
            'ruangan' => Ruangan::orderBy('kode_ruang')->get(),
            'hari' => Hari::cases(),
            'jenis' => JenisJadwal::cases(),
        ];
    }
}
