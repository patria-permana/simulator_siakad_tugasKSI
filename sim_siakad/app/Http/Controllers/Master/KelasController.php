<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\ProgramStudi;
use App\Services\AuditService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KelasController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $prodiIds = $user->hasAnyRole(['super_admin', 'admin_akademik']) ? null : $user->accessibleProdiIds();

        $kelas = Kelas::query()
            ->with('prodi')
            ->withCount(['mahasiswa', 'jadwal'])
            ->when($prodiIds !== null, fn ($query) => $query->whereIn('id_prodi', $prodiIds))
            ->orderBy('kode_kls')
            ->get();

        return view('master.kelas.index', compact('kelas'));
    }

    public function create(Request $request): View
    {
        return view('master.kelas.form', [
            'item' => new Kelas,
            'prodi' => $this->prodiOptions($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $this->pastikanProdiBoleh($request, (int) $data['id_prodi']);

        $kelas = Kelas::create($data);
        $this->audit->log('kelas_dibuat', $kelas, $data, $request->user());

        return redirect()->route('master.kelas.index')->with('status', 'Kelas berhasil ditambahkan.');
    }

    public function edit(Request $request, Kelas $kelas): View
    {
        $this->pastikanProdiBoleh($request, (int) $kelas->id_prodi);

        return view('master.kelas.form', [
            'item' => $kelas,
            'prodi' => $this->prodiOptions($request),
        ]);
    }

    public function update(Request $request, Kelas $kelas): RedirectResponse
    {
        $this->pastikanProdiBoleh($request, (int) $kelas->id_prodi);
        $data = $this->validated($request, $kelas);
        $this->pastikanProdiBoleh($request, (int) $data['id_prodi']);

        $kelas->update($data);
        $this->audit->log('kelas_diperbarui', $kelas, $data, $request->user());

        return redirect()->route('master.kelas.index')->with('status', 'Kelas berhasil diperbarui.');
    }

    public function destroy(Request $request, Kelas $kelas): RedirectResponse
    {
        $this->pastikanProdiBoleh($request, (int) $kelas->id_prodi);

        if ($kelas->mahasiswa()->exists() || $kelas->jadwal()->exists()) {
            return back()->withErrors(['kelas' => 'Kelas masih memiliki mahasiswa atau jadwal sehingga tidak dapat dihapus.']);
        }

        $kode = $kelas->kode_kls;
        $kelas->delete();
        $this->audit->log('kelas_dihapus', null, ['kode_kls' => $kode], $request->user());

        return redirect()->route('master.kelas.index')->with('status', 'Kelas berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Kelas $kelas = null): array
    {
        return $request->validate([
            'kode_kls' => ['required', 'string', 'max:20', Rule::unique('kelas', 'kode_kls')->ignore($kelas?->kode_kls, 'kode_kls')],
            'id_prodi' => ['required', 'integer', 'exists:program_studi,id_prodi'],
            'nama_kelas' => ['required', 'string', 'max:50'],
            'angkatan' => ['required', 'integer', 'min:2000', 'max:2100'],
        ]);
    }

    private function pastikanProdiBoleh(Request $request, int $idProdi): void
    {
        $user = $request->user();

        if ($user->hasAnyRole(['super_admin', 'admin_akademik'])) {
            return;
        }

        abort_unless($user->hasRole('admin_prodi') && $user->canAccessProdi($idProdi), 403, 'Prodi di luar cakupan Anda.');
    }

    /**
     * @return Collection<int, ProgramStudi>
     */
    private function prodiOptions(Request $request)
    {
        $user = $request->user();

        return ProgramStudi::query()
            ->when(! $user->hasAnyRole(['super_admin', 'admin_akademik']), fn ($query) => $query->whereIn('id_prodi', $user->accessibleProdiIds()))
            ->orderBy('nama_prodi')
            ->get();
    }
}
