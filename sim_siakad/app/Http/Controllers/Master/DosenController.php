<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\ProgramStudi;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Services\AuditService;
use App\Services\UserAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class DosenController extends Controller
{
    public function __construct(
        private AuditService $audit,
        private UserAccountService $accounts,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $prodiIds = $user->hasAnyRole(['super_admin', 'admin_akademik', 'pimpinan']) ? null : $user->accessibleProdiIds();

        $dosen = Dosen::query()
            ->with(['prodi', 'user'])
            ->when($prodiIds !== null, fn ($query) => $query->whereIn('id_prodi', $prodiIds))
            ->orderBy('nama')
            ->get();

        return view('master.dosen.index', compact('dosen'));
    }

    public function create(): View
    {
        Gate::authorize('create', Dosen::class);

        return view('master.dosen.form', [
            'item' => new Dosen,
            'user' => null,
            'prodi' => ProgramStudi::orderBy('nama_prodi')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Dosen::class);

        $data = $this->validated($request);
        $actor = $request->user();

        $dosen = DB::transaction(function () use ($data, $actor): Dosen {
            $user = User::create([
                'email' => $data['email'],
                'username' => $data['username'],
                'password_hash' => $data['password'],
                'status_akun' => 'aktif',
            ]);

            $role = Role::query()->where('nama_role', 'dosen')->firstOrFail();
            $this->accounts->aturPeran($actor, $user, $role, null);

            return Dosen::create([
                'nidn' => $data['nidn'],
                'id_user' => $user->id_user,
                'id_prodi' => $data['id_prodi'],
                'nama' => $data['nama'],
                'gelar_depan' => $data['gelar_depan'] ?? null,
                'gelar_belakang' => $data['gelar_belakang'] ?? null,
                'email_kampus' => $data['email_kampus'] ?? null,
                'no_hp' => $data['no_hp'] ?? null,
            ]);
        });

        $this->audit->log('dosen_dibuat', $dosen, ['nidn' => $dosen->nidn, 'nama' => $dosen->nama], $actor);

        return redirect()->route('master.dosen.index')->with('status', 'Dosen berhasil ditambahkan.');
    }

    public function edit(Request $request, Dosen $dosen): View
    {
        Gate::authorize('update', $dosen);

        $user = $request->user();
        $prodi = $user->hasAnyRole(['super_admin', 'admin_akademik'])
            ? ProgramStudi::orderBy('nama_prodi')->get()
            : ProgramStudi::whereIn('id_prodi', $user->accessibleProdiIds())->orderBy('nama_prodi')->get();

        return view('master.dosen.form', [
            'item' => $dosen,
            'user' => $dosen->user,
            'prodi' => $prodi,
        ]);
    }

    public function update(Request $request, Dosen $dosen): RedirectResponse
    {
        Gate::authorize('update', $dosen);

        $user = $dosen->user;
        $data = $request->validate([
            'nidn' => ['required', 'string', 'max:20', Rule::unique('dosen', 'nidn')->ignore($dosen->nidn, 'nidn')],
            'id_prodi' => ['required', 'integer', 'exists:program_studi,id_prodi'],
            'nama' => ['required', 'string', 'max:100'],
            'gelar_depan' => ['nullable', 'string', 'max:30'],
            'gelar_belakang' => ['nullable', 'string', 'max:50'],
            'email_kampus' => ['nullable', 'email', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user?->id_user, 'id_user')],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user?->id_user, 'id_user')],
        ]);

        $actor = $request->user();
        abort_unless($actor->hasAnyRole(['super_admin', 'admin_akademik']) || $actor->canAccessProdi((int) $data['id_prodi']), 403);

        DB::transaction(function () use ($dosen, $user, $data): void {
            $dosen->update([
                'nidn' => $data['nidn'],
                'id_prodi' => $data['id_prodi'],
                'nama' => $data['nama'],
                'gelar_depan' => $data['gelar_depan'] ?? null,
                'gelar_belakang' => $data['gelar_belakang'] ?? null,
                'email_kampus' => $data['email_kampus'] ?? null,
                'no_hp' => $data['no_hp'] ?? null,
            ]);

            $user?->update([
                'email' => $data['email'],
                'username' => $data['username'],
            ]);
        });

        $this->audit->log('dosen_diperbarui', $dosen, ['nidn' => $dosen->nidn, 'nama' => $dosen->nama], $actor);

        return redirect()->route('master.dosen.index')->with('status', 'Dosen berhasil diperbarui.');
    }

    public function destroy(Request $request, Dosen $dosen): RedirectResponse
    {
        Gate::authorize('delete', $dosen);

        if ($dosen->jadwal()->exists()) {
            return back()->withErrors(['dosen' => 'Dosen masih memiliki jadwal sehingga tidak dapat dihapus.']);
        }

        $data = ['nidn' => $dosen->nidn, 'nama' => $dosen->nama];
        $idUser = $dosen->id_user;
        $dosen->delete();

        $roleDosen = Role::query()->where('nama_role', 'dosen')->first();
        if ($roleDosen) {
            UserRole::query()
                ->where('id_user', $idUser)
                ->where('id_role', $roleDosen->id_role)
                ->where('is_active', true)
                ->update(['is_active' => false]);
        }

        $this->audit->log('dosen_dihapus', null, $data, $request->user());

        return redirect()->route('master.dosen.index')->with('status', 'Dosen berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'nidn' => ['required', 'string', 'max:20', 'unique:dosen,nidn'],
            'id_prodi' => ['required', 'integer', 'exists:program_studi,id_prodi'],
            'nama' => ['required', 'string', 'max:100'],
            'gelar_depan' => ['nullable', 'string', 'max:30'],
            'gelar_belakang' => ['nullable', 'string', 'max:50'],
            'email_kampus' => ['nullable', 'email', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'string', Password::min(8)],
        ]);
    }
}
