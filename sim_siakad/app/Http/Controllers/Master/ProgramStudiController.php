<?php

namespace App\Http\Controllers\Master;

use App\Enums\JenjangProdi;
use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\ProgramStudi;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProgramStudiController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(): View
    {
        $prodi = ProgramStudi::query()
            ->with('kaprodi')
            ->withCount(['mahasiswa', 'dosen', 'mataKuliah', 'kelas'])
            ->orderBy('nama_prodi')
            ->get();

        return view('master.prodi.index', compact('prodi'));
    }

    public function create(): View
    {
        return view('master.prodi.form', [
            'item' => new ProgramStudi,
            'dosen' => Dosen::orderBy('nama')->get(),
            'jenjang' => JenjangProdi::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $prodi = ProgramStudi::create($data);
        $this->audit->log('prodi_dibuat', $prodi, $data, $request->user());

        return redirect()->route('master.prodi.index')->with('status', 'Program studi berhasil ditambahkan.');
    }

    public function edit(ProgramStudi $prodi): View
    {
        return view('master.prodi.form', [
            'item' => $prodi,
            'dosen' => Dosen::orderBy('nama')->get(),
            'jenjang' => JenjangProdi::cases(),
        ]);
    }

    public function update(Request $request, ProgramStudi $prodi): RedirectResponse
    {
        $data = $this->validated($request, $prodi);
        $prodi->update($data);
        $this->audit->log('prodi_diperbarui', $prodi, $data, $request->user());

        return redirect()->route('master.prodi.index')->with('status', 'Program studi berhasil diperbarui.');
    }

    public function destroy(Request $request, ProgramStudi $prodi): RedirectResponse
    {
        if ($prodi->mahasiswa()->exists() || $prodi->dosen()->exists() || $prodi->mataKuliah()->exists() || $prodi->kelas()->exists()) {
            return back()->withErrors(['prodi' => 'Program studi masih memiliki data terkait sehingga tidak dapat dihapus.']);
        }

        $nama = $prodi->nama_prodi;
        $prodi->delete();
        $this->audit->log('prodi_dihapus', null, ['nama_prodi' => $nama], $request->user());

        return redirect()->route('master.prodi.index')->with('status', 'Program studi berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?ProgramStudi $prodi = null): array
    {
        return $request->validate([
            'kode_prodi' => ['required', 'string', 'max:15', Rule::unique('program_studi', 'kode_prodi')->ignore($prodi?->id_prodi, 'id_prodi')],
            'nama_prodi' => ['required', 'string', 'max:100'],
            'jenjang' => ['required', Rule::enum(JenjangProdi::class)],
            'nidn_kaprodi' => ['nullable', 'string', 'exists:dosen,nidn'],
        ]);
    }
}
