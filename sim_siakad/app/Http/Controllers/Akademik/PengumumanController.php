<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\Pengumuman;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengumumanController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $roleNames = $user->roleNames();

        $pengumuman = Pengumuman::query()
            ->with('pembuat')
            ->when(! $user->hasAnyRole(['super_admin', 'admin_akademik']), fn ($query) => $query
                ->where(fn ($sub) => $sub->where('target_role', 'Semua')->orWhereIn('target_role', $roleNames)))
            ->orderByDesc('id_pengumuman')
            ->paginate(15);

        return view('pengumuman.index', [
            'pengumuman' => $pengumuman,
            'bisaKelola' => $user->hasAnyRole(['super_admin', 'admin_akademik']),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('manage', Pengumuman::class);

        return view('pengumuman.form', [
            'item' => new Pengumuman,
            'targets' => $this->targets(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage', Pengumuman::class);

        $data = $this->validated($request);
        $data['id_user_pembuat'] = $request->user()->id_user;

        $pengumuman = Pengumuman::create($data);
        $this->audit->log('pengumuman_dibuat', $pengumuman, ['judul' => $pengumuman->judul], $request->user());

        return redirect()->route('pengumuman.index')->with('status', 'Pengumuman berhasil dibuat.');
    }

    public function edit(Pengumuman $pengumuman): View
    {
        Gate::authorize('update', $pengumuman);

        return view('pengumuman.form', [
            'item' => $pengumuman,
            'targets' => $this->targets(),
        ]);
    }

    public function update(Request $request, Pengumuman $pengumuman): RedirectResponse
    {
        Gate::authorize('update', $pengumuman);

        $pengumuman->update($this->validated($request));
        $this->audit->log('pengumuman_diperbarui', $pengumuman, ['judul' => $pengumuman->judul], $request->user());

        return redirect()->route('pengumuman.index')->with('status', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Request $request, Pengumuman $pengumuman): RedirectResponse
    {
        Gate::authorize('delete', $pengumuman);

        $judul = $pengumuman->judul;
        $pengumuman->delete();
        $this->audit->log('pengumuman_dihapus', null, ['judul' => $judul], $request->user());

        return redirect()->route('pengumuman.index')->with('status', 'Pengumuman berhasil dihapus.');
    }

    /**
     * @return array<int, string>
     */
    private function targets(): array
    {
        return ['Semua', 'mahasiswa', 'dosen', 'orang_tua', 'admin_prodi', 'kaprodi', 'ketua_jurusan', 'admin_akademik', 'pimpinan'];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string'],
            'target_role' => ['required', Rule::in($this->targets())],
        ]);
    }
}
