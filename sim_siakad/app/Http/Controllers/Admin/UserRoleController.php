<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Services\UserAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UserRoleController extends Controller
{
    public function __construct(private UserAccountService $accounts) {}

    public function store(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $data = $request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,id_role'],
            'id_prodi' => ['nullable', 'integer', 'exists:program_studi,id_prodi'],
        ]);

        $role = Role::findOrFail($data['role_id']);
        $this->accounts->aturPeran($request->user(), $user, $role, isset($data['id_prodi']) ? (int) $data['id_prodi'] : null);

        return back()->with('status', 'Role berhasil ditambahkan.');
    }

    public function destroy(Request $request, User $user, UserRole $userRole): RedirectResponse
    {
        Gate::authorize('update', $user);

        abort_unless((int) $userRole->id_user === (int) $user->id_user, 404);

        $this->accounts->cabutPeran($request->user(), $userRole);

        return back()->with('status', 'Role berhasil dicabut.');
    }
}
