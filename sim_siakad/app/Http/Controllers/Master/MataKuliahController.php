<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\MataKuliah;
use App\Models\ProgramStudi;
use App\Services\AuditService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MataKuliahController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $prodiIds = $user->hasAnyRole(['super_admin', 'admin_akademik']) ? null : $user->accessibleProdiIds();

        $mataKuliah = MataKuliah::query()
            ->with('prodi')
            ->withCount('jadwal')
            ->when($prodiIds !== null, fn ($query) => $query->whereIn('id_prodi', $prodiIds))
            ->orderBy('kode_mk')
            ->get();

        return view('master.mata-kuliah.index', compact('mataKuliah'));
    }

    public function create(Request $request): View
    {
        return view('master.mata-kuliah.form', [
            'item' => new MataKuliah,
            'prodi' => $this->prodiOptions($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $this->pastikanProdiBoleh($request, (int) $data['id_prodi']);

        $mk = MataKuliah::create($data);
        $this->audit->log('mata_kuliah_dibuat', $mk, $data, $request->user());

        return redirect()->route('master.mata-kuliah.index')->with('status', 'Mata kuliah berhasil ditambahkan.');
    }

    public function edit(Request $request, MataKuliah $mataKuliah): View
    {
        $this->pastikanProdiBoleh($request, (int) $mataKuliah->id_prodi);

        return view('master.mata-kuliah.form', [
            'item' => $mataKuliah,
            'prodi' => $this->prodiOptions($request),
        ]);
    }

    public function update(Request $request, MataKuliah $mataKuliah): RedirectResponse
    {
        $this->pastikanProdiBoleh($request, (int) $mataKuliah->id_prodi);
        $data = $this->validated($request, $mataKuliah);
        $this->pastikanProdiBoleh($request, (int) $data['id_prodi']);

        $mataKuliah->update($data);
        $this->audit->log('mata_kuliah_diperbarui', $mataKuliah, $data, $request->user());

        return redirect()->route('master.mata-kuliah.index')->with('status', 'Mata kuliah berhasil diperbarui.');
    }

    public function destroy(Request $request, MataKuliah $mataKuliah): RedirectResponse
    {
        $this->pastikanProdiBoleh($request, (int) $mataKuliah->id_prodi);

        if ($mataKuliah->jadwal()->exists()) {
            return back()->withErrors(['mata_kuliah' => 'Mata kuliah masih memiliki jadwal sehingga tidak dapat dihapus.']);
        }

        $kode = $mataKuliah->kode_mk;
        $mataKuliah->delete();
        $this->audit->log('mata_kuliah_dihapus', null, ['kode_mk' => $kode], $request->user());

        return redirect()->route('master.mata-kuliah.index')->with('status', 'Mata kuliah berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?MataKuliah $mk = null): array
    {
        return $request->validate([
            'kode_mk' => ['required', 'string', 'max:20', Rule::unique('mata_kuliah', 'kode_mk')->ignore($mk?->kode_mk, 'kode_mk')],
            'id_prodi' => ['required', 'integer', 'exists:program_studi,id_prodi'],
            'nama_mk' => ['required', 'string', 'max:120'],
            'sks' => ['required', 'integer', 'min:1', 'max:12'],
            'semester_kurikulum' => ['required', 'integer', 'min:1', 'max:14'],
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
