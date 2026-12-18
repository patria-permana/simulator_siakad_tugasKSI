<?php

namespace App\Http\Controllers\Master;

use App\Enums\StatusMahasiswa;
use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Models\ProgramStudi;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use App\Services\UserAccountService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class MahasiswaController extends Controller
{
    public function __construct(
        private AuditService $audit,
        private UserAccountService $accounts,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));
        $prodiFilter = $request->integer('prodi');

        $query = Mahasiswa::query()->with(['prodi', 'kelas', 'user']);

        if (! $user->hasAnyRole(['super_admin', 'admin_akademik', 'pimpinan'])) {
            $prodiIds = $user->accessibleProdiIds();
            if ($prodiIds === [] && $user->dosen) {
                $prodiIds = [$user->dosen->id_prodi];
            }
            $query->whereIn('id_prodi', $prodiIds);
        }

        $mahasiswa = $query
            ->when($search !== '', fn ($q) => $q->where(
                fn ($sub) => $sub->where('nim', 'like', "%{$search}%")->orWhere('nama', 'like', "%{$search}%")
            ))
            ->when($prodiFilter, fn ($q) => $q->where('id_prodi', $prodiFilter))
            ->orderBy('nim')
            ->paginate(20)
            ->withQueryString();

        return view('master.mahasiswa.index', [
            'mahasiswa' => $mahasiswa,
            'search' => $search,
            'prodiFilter' => $prodiFilter,
            'prodi' => ProgramStudi::orderBy('nama_prodi')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Mahasiswa::class);

        return view('master.mahasiswa.form', [
            'item' => new Mahasiswa,
            'user' => null,
            'prodi' => $this->prodiOptions($request),
            'kelas' => $this->kelasOptions($request),
            'status' => StatusMahasiswa::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Mahasiswa::class);

        $data = $this->validated($request);
        $actor = $request->user();

        if (! $actor->hasAnyRole(['super_admin', 'admin_akademik'])) {
            abort_unless($actor->canAccessProdi((int) $data['id_prodi']), 403, 'Prodi di luar cakupan Anda.');
        }

        $mahasiswa = DB::transaction(function () use ($data, $actor): Mahasiswa {
            $user = User::create([
                'email' => $data['email'],
                'username' => $data['username'],
                'password_hash' => $data['password'],
                'status_akun' => 'aktif',
            ]);

            $role = Role::query()->where('nama_role', 'mahasiswa')->firstOrFail();
            $this->accounts->aturPeran($actor, $user, $role, null);

            return Mahasiswa::create([
                'nim' => $data['nim'],
                'id_user' => $user->id_user,
                'id_prodi' => $data['id_prodi'],
                'kode_kls' => $data['kode_kls'] ?? null,
                'nama' => $data['nama'],
                'angkatan' => $data['angkatan'],
                'status_mhs' => $data['status_mhs'],
            ]);
        });

        $this->audit->log('mahasiswa_dibuat', $mahasiswa, ['nim' => $mahasiswa->nim, 'nama' => $mahasiswa->nama], $actor);

        return redirect()->route('master.mahasiswa.index')->with('status', 'Mahasiswa berhasil ditambahkan.');
    }

    public function edit(Request $request, Mahasiswa $mahasiswa): View
    {
        Gate::authorize('update', $mahasiswa);

        return view('master.mahasiswa.form', [
            'item' => $mahasiswa,
            'user' => $mahasiswa->user,
            'prodi' => $this->prodiOptions($request),
            'kelas' => $this->kelasOptions($request),
            'status' => StatusMahasiswa::cases(),
        ]);
    }

    public function update(Request $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        Gate::authorize('update', $mahasiswa);

        $user = $mahasiswa->user;
        $data = $request->validate([
            'nim' => ['required', 'string', 'max:20', Rule::unique('mahasiswa', 'nim')->ignore($mahasiswa->nim, 'nim')],
            'id_prodi' => ['required', 'integer', 'exists:program_studi,id_prodi'],
            'kode_kls' => ['nullable', 'string', 'exists:kelas,kode_kls'],
            'nama' => ['required', 'string', 'max:100'],
            'angkatan' => ['required', 'integer', 'min:2000', 'max:2100'],
            'status_mhs' => ['required', Rule::enum(StatusMahasiswa::class)],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user?->id_user, 'id_user')],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user?->id_user, 'id_user')],
        ]);

        $actor = $request->user();
        abort_unless($actor->hasAnyRole(['super_admin', 'admin_akademik']) || $actor->canAccessProdi((int) $mahasiswa->id_prodi), 403);

        $statusBaru = StatusMahasiswa::from($data['status_mhs']);

        if ($statusBaru !== $mahasiswa->status_mhs) {
            Gate::authorize('ubahStatus', $mahasiswa);
            $this->accounts->sinkronStatusMahasiswa($mahasiswa, $statusBaru, $actor);
        }

        DB::transaction(function () use ($mahasiswa, $user, $data): void {
            $mahasiswa->update([
                'nim' => $data['nim'],
                'id_prodi' => $data['id_prodi'],
                'kode_kls' => $data['kode_kls'] ?? null,
                'nama' => $data['nama'],
                'angkatan' => $data['angkatan'],
            ]);

            $user?->update([
                'email' => $data['email'],
                'username' => $data['username'],
            ]);
        });

        $this->audit->log('mahasiswa_diperbarui', $mahasiswa, ['nim' => $mahasiswa->nim, 'nama' => $mahasiswa->nama], $actor);

        return redirect()->route('master.mahasiswa.index')->with('status', 'Mahasiswa berhasil diperbarui.');
    }

    public function destroy(Request $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        Gate::authorize('delete', $mahasiswa);

        $data = ['nim' => $mahasiswa->nim, 'nama' => $mahasiswa->nama];
        $user = $mahasiswa->user;

        DB::transaction(function () use ($mahasiswa, $user): void {
            $mahasiswa->delete();
            $user?->delete();
        });

        $this->audit->log('mahasiswa_dihapus', null, $data, $request->user());

        return redirect()->route('master.mahasiswa.index')->with('status', 'Mahasiswa berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'nim' => ['required', 'string', 'max:20', 'unique:mahasiswa,nim'],
            'id_prodi' => ['required', 'integer', 'exists:program_studi,id_prodi'],
            'kode_kls' => ['nullable', 'string', 'exists:kelas,kode_kls'],
            'nama' => ['required', 'string', 'max:100'],
            'angkatan' => ['required', 'integer', 'min:2000', 'max:2100'],
            'status_mhs' => ['required', Rule::enum(StatusMahasiswa::class)],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'string', Password::min(8)],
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

    /**
     * @return Collection<int, Kelas>
     */
    private function kelasOptions(Request $request)
    {
        $user = $request->user();

        return Kelas::query()
            ->when(! $user->hasAnyRole(['super_admin', 'admin_akademik']), fn ($query) => $query->whereIn('id_prodi', $user->accessibleProdiIds()))
            ->orderBy('kode_kls')
            ->get();
    }
}
