<?php

namespace App\Http\Controllers\Akademik;

use App\Enums\StatusBayar;
use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\Semester;
use App\Models\TagihanMahasiswa;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TagihanMahasiswaController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->mahasiswa) {
            $tagihan = TagihanMahasiswa::query()
                ->with('semester')
                ->where('nim', $user->mahasiswa->nim)
                ->orderByDesc('id_semester')
                ->orderBy('id_tagihan')
                ->get();

            return view('tagihan.index', [
                'mode' => 'mahasiswa',
                'tagihan' => $tagihan,
                'totalBelumBayar' => (float) $tagihan->where('status_bayar', StatusBayar::BelumBayar)->sum('nominal'),
            ]);
        }

        $query = TagihanMahasiswa::query()->with(['mahasiswa.prodi', 'semester'])->orderByDesc('id_tagihan');

        if (! $user->hasAnyRole(['super_admin', 'admin_akademik'])) {
            $query->whereHas('mahasiswa', fn ($q) => $q->whereIn('id_prodi', $user->accessibleProdiIds()));
        }

        $tagihan = $query->paginate(25)->withQueryString();

        return view('tagihan.index', [
            'mode' => 'admin',
            'tagihan' => $tagihan,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('manage', TagihanMahasiswa::class);

        return view('tagihan.form', [
            'item' => new TagihanMahasiswa,
            'mahasiswa' => Mahasiswa::with('prodi')->orderBy('nim')->get(),
            'semester' => Semester::orderByDesc('id_semester')->get(),
            'statusBayar' => StatusBayar::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage', TagihanMahasiswa::class);

        $data = $this->validated($request);
        $this->pastikanProdiBoleh($request, $data['nim']);

        $tagihan = TagihanMahasiswa::create($data);
        $this->audit->log('tagihan_dibuat', $tagihan, $data, $request->user());

        return redirect()->route('akademik.tagihan.index')->with('status', 'Tagihan berhasil ditambahkan.');
    }

    public function edit(TagihanMahasiswa $tagihan): View
    {
        Gate::authorize('manage', $tagihan);

        return view('tagihan.form', [
            'item' => $tagihan,
            'mahasiswa' => Mahasiswa::with('prodi')->orderBy('nim')->get(),
            'semester' => Semester::orderByDesc('id_semester')->get(),
            'statusBayar' => StatusBayar::cases(),
        ]);
    }

    public function update(Request $request, TagihanMahasiswa $tagihan): RedirectResponse
    {
        Gate::authorize('manage', $tagihan);

        $data = $this->validated($request);
        $this->pastikanProdiBoleh($request, $data['nim']);

        if (StatusBayar::from($data['status_bayar']) === StatusBayar::Lunas && empty($data['tanggal_bayar'])) {
            $data['tanggal_bayar'] = now();
        }

        if (StatusBayar::from($data['status_bayar']) === StatusBayar::BelumBayar) {
            $data['tanggal_bayar'] = null;
        }

        $tagihan->update($data);
        $this->audit->log('tagihan_diperbarui', $tagihan, $data, $request->user());

        return redirect()->route('akademik.tagihan.index')->with('status', 'Tagihan berhasil diperbarui.');
    }

    public function bayar(Request $request, TagihanMahasiswa $tagihan): RedirectResponse
    {
        Gate::authorize('manage', $tagihan);

        $tagihan->update([
            'status_bayar' => StatusBayar::Lunas,
            'tanggal_bayar' => now(),
        ]);

        $this->audit->log('tagihan_dibayar', $tagihan, ['nominal' => $tagihan->nominal], $request->user());

        return back()->with('status', 'Tagihan ditandai Lunas.');
    }

    public function destroy(Request $request, TagihanMahasiswa $tagihan): RedirectResponse
    {
        Gate::authorize('manage', $tagihan);

        $data = $tagihan->only(['nim', 'jenis_tagihan', 'nominal']);
        $tagihan->delete();
        $this->audit->log('tagihan_dihapus', null, $data, $request->user());

        return redirect()->route('akademik.tagihan.index')->with('status', 'Tagihan berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'nim' => ['required', 'string', 'exists:mahasiswa,nim'],
            'id_semester' => ['required', 'integer', 'exists:semester,id_semester'],
            'jenis_tagihan' => ['required', 'string', 'max:100'],
            'nominal' => ['required', 'numeric', 'min:0'],
            'status_bayar' => ['required', Rule::enum(StatusBayar::class)],
            'tanggal_bayar' => ['nullable', 'date'],
        ]);
    }

    private function pastikanProdiBoleh(Request $request, string $nim): void
    {
        $user = $request->user();

        if ($user->hasAnyRole(['super_admin', 'admin_akademik'])) {
            return;
        }

        $mahasiswa = Mahasiswa::find($nim);
        abort_unless($mahasiswa && $user->canAccessProdi((int) $mahasiswa->id_prodi), 403, 'Mahasiswa di luar cakupan prodi Anda.');
    }
}
