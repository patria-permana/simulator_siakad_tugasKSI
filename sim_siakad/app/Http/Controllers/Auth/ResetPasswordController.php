<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PasswordReset;
use App\Models\User;
use App\Models\UserSession;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ResetPasswordController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function edit(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:100'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::query()->where('email', $data['email'])->first();

        $reset = $user
            ? PasswordReset::query()
                ->where('id_user', $user->id_user)
                ->where('token', hash('sha256', $data['token']))
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->first()
            : null;

        if (! $user || ! $reset) {
            throw ValidationException::withMessages([
                'email' => 'Token reset password tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        $user->update(['password_hash' => $data['password']]);
        $reset->update(['used_at' => now()]);

        PasswordReset::query()
            ->where('id_user', $user->id_user)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        UserSession::query()
            ->where('id_user', $user->id_user)
            ->where('is_active', true)
            ->update(['is_active' => false]);

        $this->audit->log('password_reset_berhasil', $user, [], $user);

        return redirect()->route('login')->with('status', 'Password berhasil diubah. Silakan login dengan password baru.');
    }
}
