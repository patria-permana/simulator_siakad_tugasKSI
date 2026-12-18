<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Ruangan;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RuanganController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(): View
    {
        $ruangan = Ruangan::query()->withCount('jadwal')->orderBy('kode_ruang')->get();

        return view('master.ruangan.index', compact('ruangan'));
    }

    public function create(): View
    {
        return view('master.ruangan.form', ['item' => new Ruangan]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $ruangan = Ruangan::create($data);
        $this->audit->log('ruangan_dibuat', $ruangan, $data, $request->user());

        return redirect()->route('master.ruangan.index')->with('status', 'Ruangan berhasil ditambahkan.');
    }

    public function edit(Ruangan $ruangan): View
    {
        return view('master.ruangan.form', ['item' => $ruangan]);
    }

    public function update(Request $request, Ruangan $ruangan): RedirectResponse
    {
        $data = $this->validated($request, $ruangan);
        $ruangan->update($data);
        $this->audit->log('ruangan_diperbarui', $ruangan, $data, $request->user());

        return redirect()->route('master.ruangan.index')->with('status', 'Ruangan berhasil diperbarui.');
    }

    public function destroy(Request $request, Ruangan $ruangan): RedirectResponse
    {
        if ($ruangan->jadwal()->exists()) {
            return back()->withErrors(['ruangan' => 'Ruangan masih dipakai pada jadwal sehingga tidak dapat dihapus.']);
        }

        $kode = $ruangan->kode_ruang;
        $ruangan->delete();
        $this->audit->log('ruangan_dihapus', null, ['kode_ruang' => $kode], $request->user());

        return redirect()->route('master.ruangan.index')->with('status', 'Ruangan berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Ruangan $ruangan = null): array
    {
        return $request->validate([
            'kode_ruang' => ['required', 'string', 'max:20', Rule::unique('ruangan', 'kode_ruang')->ignore($ruangan?->id_ruang, 'id_ruang')],
            'nama_ruang' => ['required', 'string', 'max:100'],
            'gedung' => ['nullable', 'string', 'max:50'],
            'kapasitas' => ['required', 'integer', 'min:1', 'max:500'],
        ]);
    }
}
