<?php

namespace App\Http\Controllers\Akademik;

use App\Enums\KategoriCpl;
use App\Http\Controllers\Controller;
use App\Models\CplProdi;
use App\Models\ProgramStudi;
use App\Services\AuditService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CplController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $prodiIds = $user->hasAnyRole(['super_admin', 'admin_akademik']) ? null : $user->accessibleProdiIds();

        $cpl = CplProdi::query()
            ->with('prodi')
            ->when($prodiIds !== null, fn ($query) => $query->whereIn('id_prodi', $prodiIds))
            ->orderBy('id_prodi')
            ->orderBy('kode_cpl')
            ->get();

        $bisaKelola = $user->hasAnyRole(['super_admin', 'admin_akademik', 'kaprodi', 'admin_prodi']);

        return view('cpl.index', compact('cpl', 'bisaKelola'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', [CplProdi::class, $request->integer('prodi') ?: null]);

        return view('cpl.form', [
            'item' => new CplProdi,
            'prodi' => $this->prodiOptions($request),
            'kategori' => KategoriCpl::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        Gate::authorize('create', [CplProdi::class, (int) $data['id_prodi']]);

        $cpl = CplProdi::create($data);
        $this->audit->log('cpl_dibuat', $cpl, $data, $request->user());

        return redirect()->route('akademik.cpl.index')->with('status', 'CPL berhasil ditambahkan.');
    }

    public function edit(Request $request, CplProdi $cpl): View
    {
        Gate::authorize('update', $cpl);

        return view('cpl.form', [
            'item' => $cpl,
            'prodi' => $this->prodiOptions($request),
            'kategori' => KategoriCpl::cases(),
        ]);
    }

    public function update(Request $request, CplProdi $cpl): RedirectResponse
    {
        Gate::authorize('update', $cpl);

        $data = $this->validated($request, $cpl);
        Gate::authorize('update', $cpl);

        $cpl->update($data);
        $this->audit->log('cpl_diperbarui', $cpl, $data, $request->user());

        return redirect()->route('akademik.cpl.index')->with('status', 'CPL berhasil diperbarui.');
    }

    public function destroy(Request $request, CplProdi $cpl): RedirectResponse
    {
        Gate::authorize('delete', $cpl);

        $data = $cpl->only(['kode_cpl', 'id_prodi']);
        $cpl->delete();
        $this->audit->log('cpl_dihapus', null, $data, $request->user());

        return redirect()->route('akademik.cpl.index')->with('status', 'CPL berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?CplProdi $cpl = null): array
    {
        $idProdi = $request->integer('id_prodi');

        return $request->validate([
            'id_prodi' => ['required', 'integer', 'exists:program_studi,id_prodi'],
            'kode_cpl' => [
                'required', 'string', 'max:20',
                Rule::unique('cpl_prodi', 'kode_cpl')
                    ->where(fn ($query) => $query->where('id_prodi', $idProdi))
                    ->ignore($cpl?->id_cpl, 'id_cpl'),
            ],
            'deskripsi' => ['required', 'string'],
            'kategori' => ['required', Rule::enum(KategoriCpl::class)],
        ]);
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
