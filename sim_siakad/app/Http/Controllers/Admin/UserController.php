<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\ProgramStudi;
use App\Models\Role;
use App\Models\User;
use App\Models\UserSession;
use App\Services\AuditService;
use App\Services\UserAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private AuditService $audit,
        private UserAccountService $accounts,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $search = trim((string) $request->query('q', ''));

        $users = User::query()
            ->with(['activeRoles.role', 'activeRoles.prodi', 'mahasiswa', 'dosen'])
            ->when($search !== '', fn ($query) => $query->where(
                fn ($q) => $q->where('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
            ))
            ->orderBy('username')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'search'));
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.users.form', [
            'user' => new User,
            'roles' => Role::orderBy('nama_role')->get(),
            'prodi' => ProgramStudi::orderBy('nama_prodi')->get(),
            'statusAkun' => StatusAkun::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $data = $request->validate([
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'string', Password::min(8)],
            'status_akun' => ['required', Rule::enum(StatusAkun::class)],
            'role_id' => ['nullable', 'integer', 'exists:roles,id_role'],
            'id_prodi' => ['nullable', 'integer', 'exists:program_studi,id_prodi'],
        ]);

        $actor = $request->user();

        $user = User::create([
            'email' => $data['email'],
            'username' => $data['username'],
            'password_hash' => $data['password'],
            'status_akun' => StatusAkun::from($data['status_akun']),
        ]);

        if (! empty($data['role_id'])) {
            $role = Role::findOrFail($data['role_id']);
            $this->accounts->aturPeran($actor, $user, $role, $data['id_prodi'] ?? null);
        }

        $this->audit->log('user_dibuat', $user, ['username' => $user->username, 'email' => $user->email], $actor);

        return redirect()->route('admin.users.show', $user)->with('status', 'Pengguna berhasil dibuat.');
    }

    public function show(User $user): View
    {
        Gate::authorize('view', $user);

        $user->load(['activeRoles.role', 'activeRoles.prodi', 'mahasiswa.prodi', 'dosen.prodi', 'anak.prodi']);

        return view('admin.users.show', [
            'user' => $user,
            'roles' => Role::orderBy('nama_role')->get(),
            'prodi' => ProgramStudi::orderBy('nama_prodi')->get(),
            'temporaryPassword' => session('temporary_password'),
            'mahasiswaList' => Mahasiswa::query()->with('prodi')->orderBy('nim')->get(),
        ]);
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('admin.users.form', [
            'user' => $user,
            'roles' => Role::orderBy('nama_role')->get(),
            'prodi' => ProgramStudi::orderBy('nama_prodi')->get(),
            'statusAkun' => StatusAkun::cases(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $data = $request->validate([
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id_user, 'id_user')],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id_user, 'id_user')],
            'status_akun' => ['required', Rule::enum(StatusAkun::class)],
        ]);

        $statusBaru = StatusAkun::from($data['status_akun']);

        if ($statusBaru === StatusAkun::Lulus && ! $user->isMahasiswa()) {
            return back()->withInput()->withErrors(['status_akun' => 'Status lulus hanya untuk akun mahasiswa.']);
        }

        $statusLama = $user->status_akun;

        $user->update([
            'email' => $data['email'],
            'username' => $data['username'],
            'status_akun' => $statusBaru,
        ]);

        if ($statusBaru !== StatusAkun::Aktif) {
            UserSession::query()->where('id_user', $user->id_user)->where('is_active', true)->update(['is_active' => false]);
        }

        $this->audit->log('user_diperbarui', $user, [
            'status_lama' => $statusLama->value,
            'status_baru' => $statusBaru->value,
        ], $request->user());

        return redirect()->route('admin.users.show', $user)->with('status', 'Pengguna berhasil diperbarui.');
    }
}
