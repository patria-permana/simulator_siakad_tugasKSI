<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UserPasswordController extends Controller
{
    public function __construct(private UserAccountService $accounts) {}

    public function store(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('resetPassword', $user);

        $sementara = $this->accounts->resetPasswordByAdmin($user, $request->user());

        return back()
            ->with('status', 'Password pengguna berhasil direset. Semua sesi aktif pengguna telah diputus.')
            ->with('temporary_password', $sementara);
    }
}
